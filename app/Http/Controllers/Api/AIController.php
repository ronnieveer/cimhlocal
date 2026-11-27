<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\AiAttachment;
use App\Models\AiConversation;
use App\Models\AiDocument;
use App\Models\AiMessage;
use App\Models\User;
use App\Services\AI\AiDocumentService;
use App\Services\AI\AiDownloadService;
use App\Services\AI\AiExportService;
use App\Services\AI\AIService;
use App\Services\AI\AIToolRunner;
use App\Services\AI\BackupService;
use App\Services\PermissionService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class AIController extends Controller
{
    public function __construct(
        private readonly AIService $service,
        private readonly PermissionService $permissions,
        private readonly AIToolRunner $tools,
        private readonly AiExportService $exports,
        private readonly BackupService $backups,
        private readonly AiDownloadService $downloads,
        private readonly AiDocumentService $documents,
    ) {}

    public function config(Request $request): JsonResponse
    {
        if (! config('ai.enabled')) {
            return response()->json(['enabled' => false]);
        }

        $user = $request->user();
        $assistant = (string) config('ai.permissions.assistant');

        return response()->json([
            'enabled' => true,
            'can_view' => $this->permissions->can($user, 'read', $assistant),
            'can_send' => $this->permissions->can($user, 'create', $assistant),
            'can_export' => $this->permissions->can($user, 'create', (string) config('ai.permissions.export')),
            'can_backup' => $this->permissions->can($user, 'create', (string) config('ai.permissions.backup')),
            // Backend capability flags the existing UI can use without redesign:
            // RAG is on, the optional Python worker is on, and whether the user
            // may manage the shared knowledge-document library.
            'provider' => config('ai.provider'),
            'rag_enabled' => (bool) config('ai.rag.enabled', false),
            'python_enabled' => (bool) config('ai.python.enabled', false),
            'can_manage_documents' => $this->permissions->isAdmin($user),
        ]);
    }

    public function index(Request $request): JsonResponse
    {
        $this->enforceEnabled();

        return response()->json([
            'conversations' => $this->service->conversations($request->user()),
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $this->enforceEnabled();

        $conversation = $request->user()->aiConversations()->create([
            'title' => $request->string('title')->default('New Chat')->limit(60)->toString(),
        ]);

        return response()->json(['conversation' => $conversation], 201);
    }

    public function show(Request $request, AiConversation $conversation): JsonResponse
    {
        $this->enforceEnabled();

        return response()->json([
            'conversation' => $conversation,
            'messages' => $this->service->messages($request->user(), $conversation),
        ]);
    }

    public function update(Request $request, AiConversation $conversation): JsonResponse
    {
        $this->enforceEnabled();

        $validated = $request->validate([
            'title' => ['required', 'string', 'max:255'],
        ]);

        return response()->json([
            'conversation' => $this->service->rename($request->user(), $conversation, $validated['title']),
        ]);
    }

    public function pin(Request $request, AiConversation $conversation): JsonResponse
    {
        $this->enforceEnabled();

        return response()->json([
            'conversation' => $this->service->togglePin($request->user(), $conversation),
        ]);
    }

    public function archive(Request $request, AiConversation $conversation): JsonResponse
    {
        $this->enforceEnabled();

        return response()->json([
            'conversation' => $this->service->archive($request->user(), $conversation),
        ]);
    }

    public function editMessage(Request $request, AiMessage $message): JsonResponse
    {
        $this->enforceEnabled();

        $validated = $request->validate([
            'message' => ['required', 'string', 'max:'.(int) config('ai.max_message_length', 10000)],
        ]);

        return response()->json([
            'messages' => $this->service->editMessage($request->user(), $message, $validated['message']),
        ]);
    }

    public function destroy(Request $request, AiConversation $conversation): JsonResponse
    {
        $this->enforceEnabled();

        $this->service->destroy($request->user(), $conversation);

        return response()->json(['message' => 'Conversation deleted.']);
    }

    public function chat(Request $request): JsonResponse
    {
        $this->enforceEnabled();
        $this->stretchExecutionTime();

        $validated = $request->validate([
            'conversation_id' => ['nullable', 'integer'],
            'message' => ['required', 'string', 'max:'.(int) config('ai.max_message_length', 10000)],
            'attachment_tokens' => ['nullable', 'array', 'max:'.(int) config('ai.attachments.max_per_message', 3)],
            'attachment_tokens.*' => ['required', 'string', 'max:64'],
            'page' => ['nullable', 'array'],
            'page.route' => ['nullable', 'string', 'max:190'],
            'page.page' => ['nullable', 'string', 'max:190'],
            'page.module' => ['nullable', 'string', 'max:190'],
        ]);

        $result = $this->service->chat($request->user(), $validated);

        return response()->json([
            'conversation' => $result['conversation'],
            'user_message' => $result['userMessage'],
            'assistant_message' => $result['assistantMessage'],
        ]);
    }

    /**
     * POST /api/ai/attachments - validated file upload. The file is stored on a
     * private disk; only a token is returned and it is claimed when the chat
     * message is sent (or expired while still pending).
     */
    public function uploadAttachment(Request $request): JsonResponse
    {
        $this->enforceEnabled();

        $validated = $request->validate([
            'attachment' => [
                'required',
                'file',
                'max:'.(int) config('ai.attachments.max_size_kb', 10240),
                'mimes:txt,csv,xlsx,xls,png,jpeg,jpg,pdf,docx',
            ],
        ]);

        return response()->json([
            'attachment' => $this->service->storeAttachment($request->user(), $validated['attachment']),
        ], 201);
    }

    /**
     * GET /api/ai/attachments/{token} - ownership is re-checked before the file
     * is streamed, so a token cannot be used to read another user's upload.
     */
    public function attachmentDownload(Request $request, string $token)
    {
        $this->enforceEnabled();

        $attachment = AiAttachment::query()->where('token', $token)->firstOrFail();

        abort_if((int) $attachment->user_id !== (int) $request->user()->id, 403, 'You cannot access this file.');

        $path = Storage::disk($attachment->disk)->path($attachment->path);

        abort_if(! is_file($path), 404, 'The file no longer exists.');

        return response()->download(
            $path,
            Str::ascii($attachment->original_name) ?: 'attachment',
            [
                'Content-Type' => $attachment->mime,
                'X-Content-Type-Options' => 'nosniff',
            ],
        );
    }

    /**
     * POST /api/ai/export - direct, authorized export for a module keyword.
     */
    public function export(Request $request): JsonResponse
    {
        $this->enforceEnabled();
        $this->permissions->can($request->user(), 'create', (string) config('ai.permissions.export')) || abort(403, 'You do not have permission to export.');

        $validated = $request->validate([
            'keyword' => ['required', 'string', 'max:100'],
            'format' => ['required', Rule::in(AiExportService::FORMATS)],
        ]);

        $module = $this->tools->module($validated['keyword']) ?? abort(422, 'Unknown module.');

        $data = $this->tools->summarize($request->user(), $module, limit: (int) config('ai.exports.max_export_rows', 5000));

        if (! $data['permitted']) {
            abort(403, 'You do not have permission to read that data.');
        }

        $download = $this->exports->generate(
            $request->user(),
            $validated['format'],
            $data['rows'],
            array_keys($data['columns']),
            $data['columns'],
            $data['label'].' export',
        );

        return response()->json([
            'download' => [
                'token' => $download->token,
                'filename' => $download->filename,
                'url' => url('/api/ai/downloads/'.$download->token),
            ],
        ]);
    }

    /**
     * POST /api/ai/backup - the ONLY way the assistant can create a backup.
     */
    public function backup(Request $request): JsonResponse
    {
        $this->enforceEnabled();

        if (! $this->permissions->can($request->user(), 'create', (string) config('ai.permissions.backup'))) {
            abort(403, 'You do not have permission to generate backups.');
        }

        $download = $this->backups->create($request->user());

        return response()->json([
            'download' => [
                'token' => $download->token,
                'filename' => $download->filename,
                'url' => url('/api/ai/downloads/'.$download->token),
            ],
        ]);
    }

    /**
     * GET /api/ai/downloads/{token} - authorization re-checked at download time.
     */
    public function download(Request $request, string $token)
    {
        $download = $this->downloads->findByToken($token) ?? abort(404, 'Download link not found.');

        abort_if((int) $download->user_id !== (int) $request->user()->id, 403, 'You cannot access this download.');
        abort_if($this->downloads->isExpired($download), 410, 'This download link has expired.');

        if (! $this->permissions->can($request->user(), 'create', $download->permission_required)) {
            abort(403, 'Your permission to access this file has been revoked.');
        }

        return $this->downloads->stream($download);
    }

    /**
     * GET /api/ai/documents - list knowledge documents. Only administrators
     * maintain the shared knowledge base (mirrors AiDocumentService::index).
     */
    public function documents(Request $request): JsonResponse
    {
        $this->enforceEnabled();
        $this->enforceDocumentAdmin($request->user());

        return response()->json([
            'documents' => $this->documents->index($request->user()),
        ]);
    }

    /**
     * POST /api/ai/documents - upload a file into the shared knowledge base.
     * The file is validated, stored privately and indexed into Qdrant via
     * DocumentProcessor (never user-controlled SQL or shell).
     */
    public function storeDocument(Request $request): JsonResponse
    {
        $this->enforceEnabled();
        $this->enforceDocumentAdmin($request->user());
        $this->stretchExecutionTime();

        $validated = $request->validate([
            'document' => [
                'required',
                'file',
                'max:'.(int) config('ai.documents.max_size_kb', 20480),
                'mimes:'.implode(',', (array) config('ai.documents.allowed_extensions', ['txt', 'csv', 'xlsx', 'xls', 'pdf', 'docx'])),
            ],
            'title' => ['nullable', 'string', 'max:255'],
            'visibility' => ['nullable', Rule::in(['public', 'user'])],
            'roles' => ['nullable', 'array', 'max:50'],
            'roles.*' => ['required', 'string', 'max:100'],
        ]);

        $document = $this->documents->store(
            $validated['document'],
            $request->user(),
            [
                'title' => $validated['title'] ?? null,
                'visibility' => $validated['visibility'] ?? 'public',
                'roles' => $validated['roles'] ?? null,
            ],
        );

        // A failed upload exposes only the sanitized error_message (the model
        // hides it by default) so the screen can explain why indexing failed.
        return response()->json(['document' => $document->makeVisible('error_message')], 201);
    }

    /**
     * POST /api/ai/documents/{document}/reindex - rebuild the vector index from
     * the stored file (creates a fresh version; the old chunks are removed first).
     */
    public function reindexDocument(Request $request, AiDocument $document): JsonResponse
    {
        $this->enforceEnabled();
        $this->enforceDocumentAdmin($request->user());
        $this->stretchExecutionTime();

        return response()->json([
            'document' => $this->documents->reindex($document, $request->user())->makeVisible('error_message'),
        ]);
    }

    /**
     * DELETE /api/ai/documents/{document} - remove the document, its versions
     * and its Qdrant chunks from the knowledge base.
     */
    public function destroyDocument(Request $request, AiDocument $document): JsonResponse
    {
        $this->enforceEnabled();
        $this->enforceDocumentAdmin($request->user());

        $this->documents->destroy($document, $request->user());

        return response()->json(['message' => 'Document deleted.']);
    }

    private function enforceDocumentAdmin(User $user): void
    {
        if (! $this->permissions->isAdmin($user)) {
            abort(403, 'Only administrators can manage knowledge documents.');
        }
    }

    private function enforceEnabled(): void
    {
        if (! config('ai.enabled')) {
            abort(503, 'The AI assistant is disabled.');
        }
    }

    public function feedback(Request $request, AiMessage $message): JsonResponse
    {
        $this->enforceEnabled();

        if ($message->role !== 'assistant') {
            abort(422, 'Feedback can only be given on assistant messages.');
        }

        $validated = $request->validate([
            'rating' => ['nullable', 'string', Rule::in(['up', 'down'])],
            'note' => ['nullable', 'string', 'max:2000'],
        ]);

        $message->update([
            'feedback_rating' => $validated['rating'] ?? null,
            'feedback_note' => $validated['note'] ?? null,
        ]);

        return response()->json(['feedback_rating' => $message->fresh()->feedback_rating]);
    }

    /**
     * Local CPU inference can outlive the default PHP web execution cap (30s on
     * Herd). The HTTP client's own timeouts still bound each slow call, so we
     * lift the hard cap for these long-running, user-facing AI operations.
     */
    private function stretchExecutionTime(): void
    {
        if (function_exists('set_time_limit') && is_callable('set_time_limit')) {
            set_time_limit(0);
        }
    }
}
