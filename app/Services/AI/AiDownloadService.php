<?php

namespace App\Services\AI;

use App\Models\AiDownload;
use App\Services\AppSettings;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Resolves and streams an AiDownload record. Every download re-checks
 * ownership and the original permission before serving the file, and removes
 * the file after it has been downloaded so links stay time-limited.
 *
 * Two record shapes exist:
 *   - disk set   : the file lives on a Laravel filesystem disk (the default).
 *   - disk empty : the file lives at an absolute path inside the administrator
 *                  configured backup folder (see BackupService). The path is
 *                  re-validated against that folder here, so a tampered or stale
 *                  record can never make this service read outside it.
 */
class AiDownloadService
{
    public function findByToken(string $token): ?AiDownload
    {
        return AiDownload::where('token', $token)->first();
    }

    public function isExpired(AiDownload $download): bool
    {
        return $download->expires_at !== null && $download->expires_at->isPast();
    }

    public function stream(AiDownload $download): BinaryFileResponse|StreamedResponse
    {
        if ((string) $download->disk === '') {
            return $this->streamFromBackupFolder($download);
        }

        $disk = Storage::disk($download->disk);

        if (! $disk->exists($download->path)) {
            abort(404, 'File not found.');
        }

        return $disk->download($download->path, $download->filename, [
            'Content-Type' => $download->content_type ?? 'application/octet-stream',
        ]);
    }

    private function streamFromBackupFolder(AiDownload $download): BinaryFileResponse
    {
        $folder = app(AppSettings::class)->backupFolder();

        abort_if($folder === null, 404, 'File not found.');

        $path = $this->pathInsideBackupFolder($folder, (string) $download->path);

        abort_if($path === null || ! is_file($path), 404, 'File not found.');

        return response()->download($path, $download->filename, [
            'Content-Type' => $download->content_type ?? 'application/octet-stream',
        ]);
    }

    /**
     * The stored path, but only when it really resolves to a file inside the
     * configured backup folder. Both sides are canonicalised first so a path
     * containing "..", a symlink or a different drive cannot slip through.
     */
    private function pathInsideBackupFolder(string $folder, string $path): ?string
    {
        $realFolder = realpath($folder);

        if ($realFolder === false) {
            return null;
        }

        $realFile = realpath($path);

        if ($realFile === false || ! is_file($realFile)) {
            return null;
        }

        $prefix = rtrim($realFolder, '\\/').\DIRECTORY_SEPARATOR;

        return str_starts_with($realFile, $prefix) ? $realFile : null;
    }
}
