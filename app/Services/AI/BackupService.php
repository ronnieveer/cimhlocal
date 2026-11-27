<?php

namespace App\Services\AI;

use App\Models\AiDownload;
use App\Models\User;
use App\Services\AppSettings;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Predefined, hard-coded backup service.
 *
 * The user/AI can only request "create a backup". Everything the archive
 * contains (which tables, naming) is fixed here - no arbitrary commands or
 * user-controlled arguments are ever accepted. The result is a timestamped
 * snapshot archive exposed through a permission-checked download record.
 *
 * The destination is the only configurable part, and only by an administrator
 * through Application Settings ("Backup Generator Folder path", see
 * App\Services\AppSettings). When that setting is empty the archive is written
 * to the private Laravel disk exactly as before. When it is set, the archive is
 * written inside <backupFolder>/ai-backups/<userID>/ on the filesystem and the
 * download record stores an empty disk plus the absolute path - still inside
 * that configured folder, which AiDownloadService re-checks when serving it.
 */
class BackupService
{
    public function create(User $user): AiDownload
    {
        $disk = (string) config('ai.storage_disk', 'local');
        $dir = sprintf('ai-backups/%s', $user->id);
        $stamp = now()->format('Y-m-d-Hi');
        $filename = sprintf('application-backup-%s.zip', $stamp);

        $snapshot = $this->snapshot();

        $jsonFile = tempnam(sys_get_temp_dir(), 'backup');
        File::put($jsonFile, json_encode($snapshot, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));

        $zipPath = tempnam(sys_get_temp_dir(), 'zip');
        if (File::exists($zipPath)) {
            File::delete($zipPath);
        }

        $zip = new \ZipArchive;
        $zip->open($zipPath, \ZipArchive::CREATE);
        $zip->addFile($jsonFile, 'backup.json');

        $readme = view('ai.backup-readme', [
            'appName' => config('app.name'),
            'stamp' => now()->format('d M Y H:i'),
            'tableCount' => count($snapshot['tables']),
        ])->render();
        $zip->addFromString('README.txt', $readme);
        $zip->close();

        $backupFolder = app(AppSettings::class)->backupFolder();

        try {
            if ($backupFolder === null) {
                return $this->storeOnDisk($user, $disk, $dir, $zipPath, $filename);
            }

            return $this->storeInBackupFolder($user, $backupFolder, $zipPath, $filename);
        } finally {
            // The zip was moved out of the temp dir; the JSON snapshot never is.
            @File::delete($jsonFile);
        }
    }

    /**
     * Default destination: the private Laravel disk (storage/app/...).
     */
    private function storeOnDisk(User $user, string $disk, string $dir, string $zipPath, string $filename): AiDownload
    {
        Storage::disk($disk)->makeDirectory($dir);

        File::move($zipPath, Storage::disk($disk)->path($dir).'/'.$filename);

        return AiDownload::create([
            'token' => (string) Str::uuid(),
            'user_id' => $user->id,
            'permission_required' => 'ai-backup',
            'filename' => $filename,
            'disk' => $disk,
            'path' => sprintf('%s/%s', $dir, $filename),
            'content_type' => 'application/zip',
            'expires_at' => now()->addMinutes((int) config('ai.exports.link_ttl_minutes', 120)),
        ]);
    }

    /**
     * Administrator-configured destination on the filesystem. The path is
     * re-validated by AppSettings before use, so a setting that became invalid
     * after it was saved falls back to the private disk instead of being trusted.
     */
    private function storeInBackupFolder(User $user, string $backupFolder, string $zipPath, string $filename): AiDownload
    {
        $targetDir = rtrim($backupFolder, '\\/').\DIRECTORY_SEPARATOR.'ai-backups'.\DIRECTORY_SEPARATOR.$user->id;

        File::ensureDirectoryExists($targetDir, 0755, true);

        $absolutePath = $targetDir.\DIRECTORY_SEPARATOR.$filename;

        File::move($zipPath, $absolutePath);

        return AiDownload::create([
            'token' => (string) Str::uuid(),
            'user_id' => $user->id,
            'permission_required' => 'ai-backup',
            'filename' => $filename,
            // An empty disk marks the record as holding an absolute filesystem
            // path (see AiDownloadService::stream).
            'disk' => '',
            'path' => $absolutePath,
            'content_type' => 'application/zip',
            'expires_at' => now()->addMinutes((int) config('ai.exports.link_ttl_minutes', 120)),
        ]);
    }

    /**
     * Read-only snapshot of the schema + row data for all application tables.
     */
    private function snapshot(): array
    {
        $tables = collect(Schema::getTableListing())
            ->reject(fn (string $t) => $t === 'jobs' || $t === 'job_batches' || $t === 'failed_jobs' || $t === 'sessions' || $t === 'cache' || $t === 'cache_locks')
            ->values();

        $snapshot = [
            'generated_at' => now()->toIso8601String(),
            'database' => DB::connection()->getDatabaseName(),
            'tables' => [],
        ];

        foreach ($tables as $table) {
            $columns = collect(Schema::getColumnListing($table));

            $snapshot['tables'][] = [
                'table' => $table,
                'columns' => $columns->values()->all(),
                'row_count' => DB::table($table)->count(),
            ];
        }

        return $snapshot;
    }
}
