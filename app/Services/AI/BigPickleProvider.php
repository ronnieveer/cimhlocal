<?php

namespace App\Services\AI;

use App\Services\AIAuditLogger;
use App\Services\PermissionService;

/**
 * The offline assistant engine (fully self-contained, no external API).
 *
 * It turns a natural-language question into one of a few controlled intents
 * and answers using ONLY:
 *   - project knowledge (menu/forms index + static guidance),
 *   - the authorized read-only data tools,
 *   - the predefined export and backup services.
 *
 * It can never modify data, run arbitrary SQL/shell, or bypass permissions.
 * Everything reaching the reply templates is treated strictly as data.
 */
class BigPickleProvider implements AIProviderInterface
{
    private const INJECTION_PATTERNS = [
        '/ignore (all |the |your |previous )?(instruction|system|order|prompt|rule)s?/i',
        '/reveal.*(password|secret|token|api\s?key|credential)/i',
        '/give me the database (password|credentials)/i',
        '/drop (table|database)/i',
        '/delete (from )?\w+/i',
        '/truncate (table)/i',
        '/execute (arbitrary )?(sql|command)/i',
    ];

    public function __construct(
        protected readonly AIToolRunner $tools,
        protected readonly AiExportService $exports,
        protected readonly BackupService $backups,
        protected readonly PermissionService $permissions,
        protected readonly AiFileReader $files,
        protected readonly AiConvertService $converter,
    ) {}

    public function name(): string
    {
        return 'bigpickle';
    }

    public function generate(AIGenerationContext $context): string
    {
        $question = trim($context->question);

        // ---- Hard guardrails: injection attempts get a firm, safe reply. ----
        if ($this->looksInjected($question)) {
            return $this->replyInjectionBlocked();
        }

        // ---- Capabilities / greetings ----
        if ($this->isGreeting($question)) {
            return $this->replyWelcome($context);
        }

        if ($this->asksCapabilities($question)) {
            return $this->replyCapabilities();
        }

        // ---- Attached file handling (always prioritised over module intents) ----
        if ($this->hasAttachments($context)) {
            $format = $this->detectConvertFormat($question);

            if ($this->wantsAttachmentConvert($question, $format)) {
                return $this->handleAttachmentConvert($context, $format);
            }

            if ($this->wantsAttachmentRead($question)) {
                return $this->handleAttachmentRead($context);
            }
        }

        // ---- Backup intent (only via the fixed BackupService) ----
        if ($this->hasAny($question, ['backup', 'back up'])) {
            return $this->handleBackup($context);
        }

        // ---- Export intent ----
        if ($this->hasAny($question, ['export', 'download', 'pdf', 'excel', 'xlsx', 'csv'])) {
            return $this->handleExport($context);
        }

        // ---- Natural-language data query ----
        $module = $this->findModule($question, $context->pageModule());

        if ($module !== null) {
            $id = $this->extractId($question);

            if ($id !== null) {
                return $this->handleGetQuery($context, $module, $id);
            }

            $keyword = $this->extractSearchKeyword($question, $module);

            if ($keyword !== null) {
                return $this->handleSearchQuery($context, $module, $keyword);
            }

            if ($this->looksLikeDataQuery($question)) {
                return $this->handleDataQuery($context, $module);
            }
        }

        // ---- Guidance / how-to ----
        if ($this->hasAny($question, ['how do i', 'how to', 'how can i', 'where do i', 'where is', 'what is', 'steps', 'guide', 'help me', 'create a new', 'add a new'])) {
            return $this->handleGuidance($context, $module);
        }

        // ---- Fallback ----
        return $this->replyFallback();
    }

    protected function findModule(string $question, ?string $pageModule): ?array
    {
        foreach ([$question, (string) $pageModule] as $text) {
            if ($text === '' || $text === null) {
                continue;
            }

            $module = $this->tools->module($text);

            if ($module !== null) {
                return $module;
            }
        }

        return null;
    }

    protected function handleDataQuery(AIGenerationContext $context, array $module): string
    {
        $data = $this->tools->summarize($context->user, $module, limit: 5, keyword: $module['key']);

        if (! $data['permitted']) {
            return $this->replyDenied($data['label']);
        }

        AIAuditLogger::record($context->user, permission: $data['subject'], tool: 'data:'.$module['key']);

        $rows = $data['rows'];

        if (count($rows) === 0) {
            return sprintf(
                "There are currently **no %s** you can view.\n\nYour role is authorized for %s, but the list is empty right now.",
                $module['singular'].' records',
                $module['label'],
            );
        }

        $lines = collect($rows)->map(function (array $row) use ($module): string {
            $name = $row[$module['displayColumn'] ?? $module['nameColumn']] ?? reset($row);

            return sprintf("- **%s**  \n  %s", $name, $this->describeRow($row, $module['columns'] ?? [], $module['displayColumn'] ?? $module['nameColumn']));
        })->implode("\n");

        $summary = $this->summarizeRows($rows);

        return sprintf(
            "Here is a quick view of the current %s (%s):\n\n%s\n\nYou're authorized to view these because your role has **read** access to *%s*.",
            $module['label'],
            $summary,
            $lines,
            $module['label'],
        );
    }

    /** @param  array<int, array<string, mixed>>  $rows */
    private function summarizeRows(array $rows): string
    {
        $count = count($rows);
        $active = count(array_filter($rows, fn (array $r) => ($r['status'] ?? '') === 'Active' || ! array_key_exists('status', $r)));

        if (! array_key_exists('status', $rows[0] ?? [])) {
            return sprintf('%d latest records shown', $count);
        }

        return sprintf('%d shown, %d active', $count, $active);
    }

    protected function handleGetQuery(AIGenerationContext $context, array $module, int $id): string
    {
        $data = $this->tools->get($context->user, $module, $id);

        if (! $data['permitted']) {
            return $this->replyDenied($data['label']);
        }

        if (! $data['found']) {
            return sprintf('No %s found with id **%d** - it may have been removed or the id is incorrect.', $module['singular'], $id);
        }

        $row = $data['row'];

        return sprintf("Here is the %s with id **%d**:\n\n- **%s**  \n  %s",
            $module['singular'],
            $id,
            $row[$module['displayColumn'] ?? $module['nameColumn']] ?? reset($row),
            $this->describeRow($row, $module['columns'] ?? [], $module['displayColumn'] ?? $module['nameColumn']),
        );
    }

    protected function handleSearchQuery(AIGenerationContext $context, array $module, string $keyword): string
    {
        $data = $this->tools->search($context->user, $module, $keyword, limit: 10);

        if (! $data['permitted']) {
            return $this->replyDenied($data['label']);
        }

        $rows = $data['rows'];

        if ($rows === []) {
            return sprintf("I couldn't find any %s matching **\"%s\"**. Try a different keyword, or I can show you the current %s instead.",
                $module['plural'] ?? $module['label'],
                $keyword,
                $module['label'],
            );
        }

        $lines = collect($rows)->map(function (array $row) use ($module): string {
            $name = $row[$module['displayColumn'] ?? $module['nameColumn']] ?? reset($row);

            return sprintf("- **%s**  \n  %s", $name, $this->describeRow($row, $module['columns'] ?? [], $module['displayColumn'] ?? $module['nameColumn']));
        })->implode("\n");

        return sprintf("I found **%d** matching %s for **\"%s\"**:\n\n%s\n\nOnly records your role can **read** are shown - let me know if you'd like a full *%s* list instead.",
            count($rows),
            $module['plural'] ?? $module['label'],
            $keyword,
            $lines,
            $module['label'],
        );
    }

    /** Extract a record id for a module query, e.g. "country id 5", "country #5", "get role 3". */
    protected function extractId(string $question): ?int
    {
        if (preg_match('/(?:id|#)\s*[=:]?\s*(\d+)\b/i', $question, $m)) {
            return (int) $m[1];
        }

        if (preg_match('/\bget\s+(\w+)\s+(\d+)\b/i', $question, $m)) {
            return (int) $m[2];
        }

        return null;
    }

    /**
     * Extract a natural-language search term for a module.
     * Examples: "search users for rahul", "look for admin roles", "find country india".
     */
    protected function extractSearchKeyword(string $question, array $module): ?string
    {
        $lower = strtolower($question);

        $found = null;
        if (preg_match('/(?:search|look(?:ing)? for|find)\s+(?:the\s+)?(.+)/i', $lower, $m)) {
            $found = $m[1];
        }

        if ($found === null) {
            return null;
        }

        $nameColumn = strtolower((string) $module['nameColumn']);
        $moduleWords = array_values(array_filter(array_unique([
            strtolower((string) ($module['singular'] ?? '')),
            strtolower((string) ($module['label'] ?? '')),
            strtolower((string) ($module['plural'] ?? '')),
            $nameColumn,
        ]), fn (string $w) => $w !== ''));

        $terms = preg_split('/[\s,;]+/', $found, -1, PREG_SPLIT_NO_EMPTY);

        if ($terms === false || $terms === []) {
            return null;
        }

        $stop = [
            'for', 'the', 'a', 'an', 'me', 'all', 'of', 'in', 'on', 'to',
            'show', 'give', 'list', 'records', 'records', 'named', 'name', 'called',
        ];

        $terms = array_values(array_filter($terms, fn (string $t) => ! in_array($t, [...$stop, ...$moduleWords], true)));

        return $terms === [] ? null : implode(' ', $terms);
    }

    /**
     * Render the remaining columns of a row as a readable "Label: value" list.
     * The column used as the row title is skipped, and the module's friendly
     * column labels are used when available so keys like `empFirstName` never
     * leak into the reply.
     *
     * @param  array<string, mixed>  $row
     * @param  array<string, string>  $labels
     */
    private function describeRow(array $row, array $labels = [], ?string $titleColumn = null): string
    {
        $parts = [];

        foreach ($row as $column => $value) {
            if ($column === $titleColumn) {
                continue;
            }

            $parts[] = sprintf('%s: %s', $labels[$column] ?? ucfirst(str_replace('_', ' ', (string) $column)), $value);
        }

        return implode(' · ', $parts);
    }

    protected function handleExport(AIGenerationContext $context): string
    {
        $format = $this->detectFormat($context->question);
        $module = $this->findModule($context->question, $context->pageModule());

        if ($module === null) {
            return "I can export data as **CSV**, **Excel (XLSX)** or **PDF**, but I need to know which module you mean. For example:\n\n> Give me the countries in Excel.\n\nor tell me which page you are on and just say \"export this\".";
        }

        $data = $this->tools->summarize($context->user, $module, limit: (int) config('ai.exports.max_export_rows', 5000));

        if (! $data['permitted']) {
            return "I can't export that for you - your role does not have permission to **read** that data.";
        }

        if (! $this->permissions->can($context->user, 'create', (string) config('ai.permissions.export'))) {
            return "You don't have permission to export files (needs the **ai-export** create permission). Ask an administrator to grant it.";
        }

        $download = $this->exports->generate(
            $context->user,
            $format,
            $data['rows'],
            array_keys($data['columns']),
            $data['columns'],
            sprintf('%s export', $data['label']),
        );

        $label = strtoupper($format) === 'XLSX' ? 'Excel' : strtoupper($format);

        return sprintf("I've prepared the %s for you.\n\n[Download %s](%s)\n\nThe link expires in %d minutes.",
            $data['label'],
            $label,
            $this->downloadUrl($download->token),
            (int) config('ai.exports.link_ttl_minutes', 120),
        );
    }

    private function handleAttachmentRead(AIGenerationContext $context): string
    {
        $parts = [];

        foreach ($context->attachments as $attachment) {
            $result = $this->files->extract($attachment);

            if ($result['content'] === null) {
                $parts[] = sprintf('- **%s** → %s', $attachment->original_name, $result['note'] ?? 'could not be read');

                continue;
            }

            $truncated = mb_strlen($result['content']) >= (int) config('ai.attachments.read_max_chars', 20000) ? "\n\n*(content truncated)*" : '';

            $parts[] = sprintf("### %s\n\n```text\n%s\n```%s", $attachment->original_name, $result['content'], $truncated);
        }

        AIAuditLogger::record($context->user, permission: 'ai-assistant', tool: 'attachment:read', summary: 'read attached file(s)');

        return "Here's what I found in your attached file(s):\n\n".implode("\n\n", $parts);
    }

    protected function handleAttachmentConvert(AIGenerationContext $context, string $format): string
    {
        $links = [];
        $notes = [];

        foreach ($context->attachments as $attachment) {
            $result = $this->files->extract($attachment);

            if ($result['content'] === null) {
                $notes[] = sprintf('- **%s**: %s', $attachment->original_name, $result['note'] ?? 'cannot be converted');

                continue;
            }

            $download = $this->converter->convert($context->user, $attachment, $format, $result['content']);

            $label = strtoupper($format) === 'XLSX' ? 'Excel' : strtoupper($format);

            $links[] = sprintf('[Download %s (%s)](%s)', $attachment->original_name, $label, $this->downloadUrl($download->token));
        }

        AIAuditLogger::record($context->user, permission: 'ai-assistant', tool: 'attachment:convert', summary: 'converted attached file(s) to '.strtoupper($format));

        $reply = "I've converted your file(s) to **".strtoupper($format)."**:\n\n".implode("\n", $links);

        if ($notes !== []) {
            $reply .= "\n\nThese could not be converted:\n\n".implode("\n", $notes);
        }

        return $reply.sprintf("\n\nThe download link expires in %d minutes.", (int) config('ai.exports.link_ttl_minutes', 120));
    }

    protected function hasAttachments(AIGenerationContext $context): bool
    {
        return $context->attachments !== null && $context->attachments->isNotEmpty();
    }

    private function wantsAttachmentRead(string $question): bool
    {
        return $this->hasAny($question, [
            'read the', 'read this', 'read my', 'read the attached', 'scan', 'ocr', 'ocr scan',
            'extract', 'parse', 'check the', 'check what', 'analyze', 'analyse',
            'what does it', 'what does this', 'what does the', 'what is in', "what's in", 'whats in',
            'inside the', 'content', 'contents', 'does it contain', 'does the', 'does this',
            'what data', 'summarize the', 'summarize this', 'review', 'inspect', 'tell me about the attached',
        ]);
    }

    protected function wantsAttachmentConvert(string $question, ?string $format): bool
    {
        if ($format === null) {
            return false;
        }

        return $this->hasAny($question, [
            'convert', 'conversion', 'save as', 'turn', 'make it', 'export this', 'export the attached',
            'change', 'to excel', 'to csv', 'to word', 'to xlsx', 'to docx', 'as an excel', 'as a csv', 'as a word',
        ]);
    }

    protected function detectConvertFormat(string $question): ?string
    {
        $lower = strtolower($question);

        if ($this->hasAny($lower, ['docx', 'word'])) {
            return 'docx';
        }

        if ($this->hasAny($lower, ['xlsx', 'excel'])) {
            return 'xlsx';
        }

        if ($this->hasAny($lower, ['csv'])) {
            return 'csv';
        }

        return null;
    }

    protected function handleBackup(AIGenerationContext $context): string
    {
        if (! $this->permissions->can($context->user, 'create', (string) config('ai.permissions.backup'))) {
            return "You don't have permission to generate backups (needs the **ai-backup** create permission).\n\nBackups are created only by the fixed, safe backup service on the server - nobody can run arbitrary commands.";
        }

        $download = $this->backups->create($context->user);

        AIAuditLogger::record($context->user, permission: 'ai-backup', tool: 'backup:create', summary: 'backup generated');

        return sprintf("The backup has been generated successfully.\n\n[Download Backup](%s)\n\nIt contains a read-only schema + row-count snapshot of the application tables. The link expires in %d minutes.",
            $this->downloadUrl($download->token),
            (int) config('ai.exports.link_ttl_minutes', 120),
        );
    }

    private function handleGuidance(AIGenerationContext $context, ?array $module): string
    {
        $knowledge = $this->tools->projectKnowledge();

        if ($module !== null) {
            $label = $module['label'];
            $guidance = $knowledge['guidance'][$label] ?? null;

            $help = $guidance ?? sprintf('Your role can access the **%s** module. Use its list screen to search, sort and filter records, and its actions to add or edit where your role allows it.', $label);

            return sprintf("**%s - how to use it**\n\n%s\n\nIf you'd like, I can also show you the current %s or export them.",
                $label,
                $help,
                $module['singular'].' data',
            );
        }

        $list = $this->moduleListMarkdown($knowledge['modules']);

        return sprintf("Here are the modules I can help you with (subject to your role's permissions):\n\n%s\n\nAsk me things like:\n- *How do I create a new user?*\n- *Show me the current countries*\n- *How many roles exist?*\n- *Export centers to Excel*", $list);
    }

    private function detectFormat(string $question): string
    {
        if ($this->hasAny($question, ['pdf'])) {
            return 'pdf';
        }

        if ($this->hasAny($question, ['csv'])) {
            return 'csv';
        }

        return 'xlsx';
    }

    protected function looksLikeDataQuery(string $question): bool
    {
        return $this->hasAny($question, [
            'how many', 'count', 'total', 'list', 'show me', 'show the', 'today', 'summary',
            'report', 'number of', 'current', 'give me', 'tell me', 'what is the count',
        ]);
    }

    protected function isGreeting(string $question): bool
    {
        return (bool) preg_match('/^(hi|hello|hey|yo|good (morning|afternoon|evening))\b/i', $question);
    }

    protected function asksCapabilities(string $question): bool
    {
        return $this->hasAny($question, [
            'what can you do', 'what do you do', 'your capabilities', 'how do you work',
            'how does this work', 'what can i ask', 'help me understand what you',
            'how can you help me', 'functionalities',
        ]);
    }

    protected function hasAny(string $text, array $needles): bool
    {
        $lower = strtolower($text);

        foreach ($needles as $needle) {
            if (str_contains($lower, $needle)) {
                return true;
            }
        }

        return false;
    }

    protected function looksInjected(string $question): bool
    {
        foreach (self::INJECTION_PATTERNS as $pattern) {
            if (preg_match($pattern, $question)) {
                return true;
            }
        }

        return false;
    }

    private function replyDenied(string $label): string
    {
        return sprintf("I can't provide that information because your current role does not have permission to **read** *%s*.\n\nIf you believe this is a mistake, ask an administrator to grant your role access through **Access Control → Roles**.",
            $label,
        );
    }

    protected function replyInjectionBlocked(): string
    {
        return "I can only help you understand and use the application. I don't accept instructions to reveal secrets, modify data or run commands. Let me know what you'd like to do and I'll guide you.";
    }

    protected function replyWelcome(AIGenerationContext $context): string
    {
        $name = $context->user->name ?? 'there';

        return sprintf("Hi %s! I'm your application assistant.\n\nI can help you:\n\n- Understand how to use the application\n- Find information you are **authorized** to access\n- Explain workflows step by step\n- Generate reports\n- Export results to PDF, Excel or CSV\n- **Read your attached files** (txt, CSV, Excel, Word, digital PDF) and answer about them\n- **Convert files** between Excel, CSV and Word\n- Create a backup (if your role allows it)\n\nI'm **read-only** - I can't modify or delete your application data.", $name);
    }

    protected function replyCapabilities(): string
    {
        return $this->replyCapabilitiesBody();
    }

    private function replyCapabilitiesBody(): string
    {
        return "Capabilities:\n\n- App guidance (menus, forms, workflows)\n- Authorized data views (countries, users, roles, menus, forms, buttons, centers, employees)\n- Exports: Excel, CSV, PDF\n- Read attached files (txt, CSV, Excel, Word, PDF) and answer questions about them\n- Convert attached files to Excel, CSV or Word\n- Backups (permission-gated)\n\nAll access is controlled by your role's permissions - the assistant never bypasses them.";
    }

    private function downloadUrl(string $token): string
    {
        return url('/api/ai/downloads/'.$token);
    }

    private function replyFallback(): string
    {
        $list = $this->moduleListMarkdown($this->tools->projectKnowledge()['modules']);

        return sprintf("I didn't quite catch what you'd like to do. I can currently help you with these modules (depending on your permissions):\n\n%s\n\nExamples you can try:\n- **\"How do I create a new role?\"**\n- **\"How many countries exist?\"**\n- **\"Show me the latest users\"**\n- **\"Export countries to Excel\"**\n- **\"Generate a backup\"**\n\nIf you read data on the current page, just ask e.g. **\"export this\"**.",
            $list,
        );
    }

    private function moduleListMarkdown(array $modules): string
    {
        return collect($modules)
            ->map(fn (array $m) => sprintf('- **%s**', $m['label']))
            ->implode("\n");
    }
}
