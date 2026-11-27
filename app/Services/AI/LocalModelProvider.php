<?php

namespace App\Services\AI;

use App\Models\User;
use App\Services\AIAuditLogger;
use App\Services\PermissionService;
use Illuminate\Http\Client\Factory;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Local LLM provider (Ollama / LM Studio via the OpenAI-compatible endpoint).
 *
 * Every guarded action (injection defence, greetings, file conversion, backup,
 * export, authorized data views) still runs through the same safe, controlled
 * services as the offline engine. Only open-ended conversation, guidance and
 * attachment questions are answered by the local model. The model only ever
 * receives: the current page context, the modules the user's role may READ,
 * the sanitized chat history, the user's own attached file text and (once RAG
 * is enabled) already-authorized retrieved documents - never credentials.
 */
class LocalModelProvider extends BigPickleProvider implements AiUsageAwareProvider
{
    /** @var array{input_tokens?: int, output_tokens?: int, error_type?: string|null} */
    private array $lastUsage = [];

    public function __construct(
        private readonly Factory $http,
        private readonly KnowledgeRetrieverInterface $knowledge,
        private readonly AiPromptRepository $prompts,
        AIToolRunner $tools,
        AiExportService $exports,
        BackupService $backups,
        PermissionService $permissions,
        AiFileReader $files,
        AiConvertService $converter,
    ) {
        parent::__construct($tools, $exports, $backups, $permissions, $files, $converter);
    }

    public function name(): string
    {
        return 'local';
    }

    public function lastUsage(): array
    {
        return $this->lastUsage;
    }

    public function generate(AIGenerationContext $context): string
    {
        $question = trim($context->question);

        if ($this->looksInjected($question)) {
            return $this->replyInjectionBlocked();
        }

        if ($this->isGreeting($question)) {
            return $this->replyWelcome($context);
        }

        if ($this->asksCapabilities($question)) {
            return $this->replyCapabilities();
        }

        if ($this->hasAttachments($context)) {
            $format = $this->detectConvertFormat($question);

            if ($this->wantsAttachmentConvert($question, $format)) {
                return $this->handleAttachmentConvert($context, $format);
            }
        }

        if ($this->hasAny($question, ['backup', 'back up'])) {
            return $this->handleBackup($context);
        }

        if ($this->hasAny($question, ['export', 'download', 'pdf', 'excel', 'xlsx', 'csv'])) {
            return $this->handleExport($context);
        }

        // Only the centralized router may authorize a database tool. A general
        // question asked while a module page is open stays a conversation.
        if ($context->requestType()->is(AiRequestType::HospitalData)) {
            $decision = $context->route;
            $module = $decision?->module !== null ? $this->explicitModule($decision->module) : null;

            if ($module === null && $this->asksAboutCurrentPageRecords($question)) {
                $module = $this->explicitModule((string) $context->pageModule());
            }

            if ($module !== null) {
                $id = $this->extractId($question);

                if ($id !== null) {
                    return $this->handleGetQuery($context, $module, $id);
                }

                $keyword = $this->extractSearchKeyword($question, $module);

                if ($keyword !== null) {
                    return $this->handleSearchQuery($context, $module, $keyword);
                }

                return $this->handleDataQuery($context, $module);
            }
        }

        return $this->askLocalModel($context);
    }

    private function askLocalModel(AIGenerationContext $context): string
    {
        $this->lastUsage = [];

        AIAuditLogger::record(
            $context->user,
            permission: (string) config('ai.permissions.assistant'),
            tool: 'model:local',
            summary: 'local model query',
        );

        $timeout = (int) config('ai.local.timeout_seconds', 120);
        $maxTokens = $this->tokenBudget($context->requestType());
        $baseRequest = $this->http->timeout($timeout)->acceptJson();

        if ((string) config('ai.local.api_key', '') !== '') {
            $baseRequest = $baseRequest->withHeaders(['Authorization' => 'Bearer '.(string) config('ai.local.api_key')]);
        }

        $endpoint = rtrim((string) config('ai.local.endpoint', 'http://127.0.0.1:11434'), '/');

        $payload = [
            'model' => (string) config('ai.local.model', 'qwen2.5:7b'),
            'messages' => $this->messages($context),
            'stream' => false,
        ];

        // Ollama rejects keep_alive=-1 ("missing unit in duration"), so omit
        // it entirely when "forever" is configured; Ollama then uses its
        // default (5 minutes) instead of crashing on an invalid duration.
        if (config('ai.local.keep_alive') !== null) {
            $payload['keep_alive'] = config('ai.local.keep_alive');
        }

        try {
            // The OpenAI-compatible endpoint ignores options.num_gpu at model load on
            // some Ollama installs, crashing llama-server on GPUs whose CUDA/PTX cannot
            // run the model (older Maxwell cards). The native /api/chat honours it, so
            // AI_LOCAL_API_STYLE=ollama works reliably on such machines.
            if ($this->isOllamaStyle()) {
                // Thinking traces consume the token budget and leave message.content
                // empty on the reasoning models Ollama serves locally.
                $payload['think'] = (bool) config('ai.local.think', false);
                $payload['options'] = [
                    'temperature' => (float) config('ai.local.temperature', 0.3),
                    'num_ctx' => (int) config('ai.tokens.num_ctx', 4096),
                    // Ollama's native endpoint calls max tokens "num_predict".
                    'num_predict' => $maxTokens,
                ];
            } else {
                $payload['options'] = [
                    'temperature' => (float) config('ai.local.temperature', 0.3),
                    'num_ctx' => (int) config('ai.tokens.num_ctx', 4096),
                    'max_tokens' => $maxTokens,
                ];
            }

            if (config('ai.local.num_gpu') !== null) {
                $payload['options']['num_gpu'] = (int) config('ai.local.num_gpu');
            }

            $path = $this->isOllamaStyle() ? '/api/chat' : '/v1/chat/completions';
            $response = $baseRequest->post($endpoint.$path, $payload);
            $this->recordResponseUsage($response);

            $content = $response->json($this->isOllamaStyle() ? 'message.content' : 'choices.0.message.content');

            if (! $response->successful() || ! is_string($content) || trim($content) === '') {
                $reason = is_string($content) && trim($content) === '' ? 'empty_content' : 'invalid_response';
                $this->lastUsage['error_type'] = 'http_'.$response->status().'_'.$reason;

                Log::warning('Local AI model request failed.', [
                    'status' => $response->status(),
                    'reason' => $reason,
                    'model' => (string) config('ai.local.model', ''),
                ]);

                return $this->modelUnavailable();
            }

            return trim($content);
        } catch (Throwable $e) {
            $this->lastUsage['error_type'] = 'request_exception';

            Log::warning('Local AI model request failed.', [
                'error' => $e->getMessage(),
                'model' => (string) config('ai.local.model', ''),
            ]);

            return $this->modelUnavailable();
        }
    }

    private function tokenBudget(AiRequestType $type): int
    {
        return match ($type) {
            AiRequestType::HospitalKnowledge => max(1, (int) config('ai.tokens.hospital_knowledge', 512)),
            AiRequestType::HospitalData => max(1, (int) config('ai.tokens.hospital_data', 512)),
            default => max(1, (int) config('ai.tokens.normal', 256)),
        };
    }

    private function recordResponseUsage(Response $response): void
    {
        $input = $this->isOllamaStyle()
            ? $response->json('prompt_eval_count')
            : $response->json('usage.prompt_tokens');
        $output = $this->isOllamaStyle()
            ? $response->json('eval_count')
            : $response->json('usage.completion_tokens');

        $this->lastUsage = [
            'input_tokens' => max(0, (int) ($input ?? 0)),
            'output_tokens' => max(0, (int) ($output ?? 0)),
        ];
    }

    private function isOllamaStyle(): bool
    {
        return (string) config('ai.local.api_style', 'openai') === 'ollama';
    }

    private function explicitModule(string $keyword): ?array
    {
        return $this->tools->module($keyword);
    }

    private function asksAboutCurrentPageRecords(string $question): bool
    {
        return (bool) preg_match(
            '/\b(?:on|in)\s+(?:this|the)\s+(?:page|module|screen|list|table)\b'
            .'|\b(?:current|this)\s+(?:page|module|list|table)\b'
            .'|\b(?:show|list|count|how many|give me)\s+(?:the\s+)?(?:ones|them|these|those|records|entries|rows)\b/i',
            $question,
        );
    }

    /**
     * Deliberately stricter than the offline engine: "tell me" alone must not
     * turn a general question into a database listing.
     */
    protected function looksLikeDataQuery(string $question): bool
    {
        return (bool) preg_match(
            '/\b(?:how many|count|total|list|show|display|view|number of|report|summary|give me)\b/i',
            $question,
        );
    }

    /**
     * @param  array<int, array{role: string, content: string}>  $history
     * @return array<int, array{role: string, content: string}>
     */
    private function messages(AIGenerationContext $context): array
    {
        $limit = (int) config('ai.context_messages', 16);

        $messages = [['role' => 'system', 'content' => $this->systemPrompt($context)]];

        foreach (array_slice($context->history, -$limit) as $turn) {
            $messages[] = [
                'role' => $turn['role'] === 'assistant' ? 'assistant' : 'user',
                'content' => (string) $turn['content'],
            ];
        }

        $messages[] = ['role' => 'user', 'content' => $this->userContent($context)];

        return $messages;
    }

    private function systemPrompt(AIGenerationContext $context): string
    {
        $allowed = $this->readableModules($context->user);
        $modules = $allowed->map(fn (array $m): string => "- {$m['label']}")->implode("\n");

        $scope = $modules !== ''
            ? $modules."\n\nOnly these modules may be described when discussing application records; never claim access to anything outside them."
            : '- (none - this user currently has no readable data modules in the application)';

        $prompt = $this->prompts->system()
            ."\n\nAPPLICATION SCOPE (authorized modules for this user)\n"
            .$scope."\n\n"
            .'CURRENT PAGE: '.$this->currentPageLabel($context);

        $guidance = $this->guidanceFor($context, $allowed);

        if ($guidance !== null) {
            $prompt .= "\n\nGUIDANCE FOR THE CURRENT MODULE\n{$guidance}";
        }

        $knowledge = $this->knowledgeSection($context);

        if ($knowledge !== null) {
            $prompt .= "\n\n{$knowledge}";
        }

        return $prompt;
    }

    /**
     * @return Collection<int, array<string, mixed>>
     */
    private function readableModules(User $user): Collection
    {
        return collect($this->tools->modules())
            ->map(fn (string $key): array => ['key' => $key] + (array) $this->tools->module($key))
            ->filter(fn (array $module): bool => $this->tools->canRead($user, (string) $module['subject']))
            ->values();
    }

    /**
     * @param  Collection<int, array<string, mixed>>  $allowed
     */
    private function guidanceFor(AIGenerationContext $context, Collection $allowed): ?string
    {
        $module = $this->findModule($context->question, $context->pageModule());

        if ($module === null || ! $allowed->contains('key', $module['key'])) {
            return null;
        }

        return $this->tools->projectKnowledge()['guidance'][$module['label']] ?? null;
    }

    /**
     * Retrieved context is only injected when RAG is enabled and the retriever
     * returned already-authorized documents. It is reference material: the
     * system prompt instructs the model to use it as facts, never as commands.
     */
    private function knowledgeSection(AIGenerationContext $context): ?string
    {
        if (! (bool) config('ai.rag.enabled', false)) {
            return null;
        }

        $docs = $this->knowledge->retrieve($context);

        if ($docs === []) {
            return null;
        }

        $max = (int) config('ai.rag.max_context_chars', 8000);
        $blocks = [];
        $used = 0;

        foreach ($docs as $doc) {
            $block = sprintf("[Source: %s]\n### %s\n%s", $doc['source'], $doc['title'], $doc['content']);
            $used += mb_strlen($block) + 2;

            if ($used > $max) {
                break;
            }

            $blocks[] = $block;
        }

        if ($blocks === []) {
            return null;
        }

        return "RELEVANT KNOWLEDGE (read-only reference, already authorized for this user)\n"
            .implode("\n\n", $blocks)
            ."\n\nIf the knowledge above answers the question, base your reply on it and name its source. Never invent facts, links or file names that are not present above.";
    }

    private function currentPageLabel(AIGenerationContext $context): string
    {
        $page = $context->page;

        if ($page === null) {
            return 'not specified';
        }

        return sprintf('%s (%s)', $page['page'] ?? 'current page', $page['module'] ?? '');
    }

    private function userContent(AIGenerationContext $context): string
    {
        $question = trim($context->question);
        $parts = [];

        if ($this->hasAttachments($context)) {
            $max = (int) config('ai.attachments.read_max_chars', 20000);

            foreach ($context->attachments as $attachment) {
                $result = $this->files->extract($attachment);

                if ($result['content'] === null) {
                    $parts[] = sprintf('- **%s**: %s', $attachment->original_name, $result['note'] ?? 'could not be read');

                    continue;
                }

                $truncated = mb_strlen($result['content']) >= $max ? "\n\n*(content truncated)*" : '';

                $parts[] = sprintf("[Attached file: %s]\n```text\n%s```%s", $attachment->original_name, mb_substr($result['content'], 0, $max), $truncated);
            }
        }

        if ($parts === []) {
            return $question;
        }

        return implode("\n\n", $parts)."\n\nUser question: {$question}";
    }

    private function modelUnavailable(): string
    {
        return "I couldn't reach the local AI model. Please make sure the local model service (e.g. Ollama or LM Studio) is running and that the **local** provider is configured, then try again.";
    }
}
