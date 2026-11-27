<?php

namespace App\Services\AI;

use App\Models\AiDocument;
use App\Models\User;
use App\Services\PermissionService;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\UploadedFile;

/**
 * Orchestrates document management (upload, delete, re-index) with
 * authorization. This is the service the controller should call —
 * never DocumentProcessor directly.
 */
class AiDocumentService
{
    public function __construct(
        private readonly DocumentProcessor $processor,
        private readonly PermissionService $permissions,
    ) {}

    public function index(User $user): Collection
    {
        return AiDocument::query()
            ->with('uploader:id,name')
            ->orderByDesc('updated_at')
            ->get();
    }

    public function store(UploadedFile $file, User $uploader, array $meta = []): AiDocument
    {
        $this->ensureCanIndex($uploader);

        return $this->processor->processUploadedFile($file, $uploader, [
            'title' => $meta['title'] ?? $file->getClientOriginalName(),
            'visibility' => $meta['visibility'] ?? 'public',
            'roles' => $meta['roles'] ?? null,
        ]);
    }

    public function destroy(AiDocument $document, User $user): bool
    {
        $this->ensureCanManage($document, $user);

        $this->processor->deleteDocument($document);

        return true;
    }

    public function reindex(AiDocument $document, User $user): AiDocument
    {
        $this->ensureCanManage($document, $user);

        $this->processor->reindexDocument($document);

        return $document->refresh();
    }

    private function ensureCanIndex(User $user): void
    {
        // Only administrators maintain the shared knowledge base.
        if (! $this->permissions->isAdmin($user)) {
            abort(403, 'Unauthorized to upload documents.');
        }
    }

    private function ensureCanManage(AiDocument $document, User $user): void
    {
        if ($this->permissions->isAdmin($user)) {
            return;
        }

        abort(403, 'You can only manage your own documents.');
    }
}
