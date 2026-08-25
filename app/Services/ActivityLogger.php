<?php

namespace App\Services;

use App\Models\ActivityLog;
use Illuminate\Support\Str;

/**
 * Records BUSINESS and SECURITY actions into the dedicated activity_logs
 * table. This is intentionally separate from Laravel's technical logging.
 *
 * NEVER pass passwords, hashes, tokens, session ids or secrets to this
 * service - they must never appear in audit rows.
 */
class ActivityLogger
{
    public static function record(
        string $action,
        string $module,
        ?int $userId = null,
        ?string $entityType = null,
        ?int $entityId = null,
        ?string $description = null,
        ?array $oldValues = null,
        ?array $newValues = null,
    ): ActivityLog {
        return ActivityLog::create([
            'user_id' => $userId,
            'action' => $action,
            'module' => $module,
            'entity_type' => $entityType,
            'entity_id' => $entityId,
            'description' => $description,
            'old_values' => $oldValues,
            'new_values' => $newValues,
            'ip_address' => request()->ip(),
            'user_agent' => substr((string) request()->userAgent(), 0, 500),
            'request_id' => request()->header('X-Request-ID') ?: (string) Str::uuid(),
        ]);
    }
}
