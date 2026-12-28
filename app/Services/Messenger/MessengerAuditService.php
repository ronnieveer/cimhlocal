<?php

namespace App\Services\Messenger;

use App\Models\MessengerAuditLog;
use App\Models\User;

class MessengerAuditService
{
    /**
     * @param  array<string, mixed>|null  $context
     */
    public function log(
        ?User $actor,
        string $action,
        string $result = 'success',
        ?string $subjectType = null,
        string|int|null $subjectId = null,
        ?string $errorCode = null,
        ?array $context = null,
    ): MessengerAuditLog {
        return MessengerAuditLog::create([
            'actor_user_id' => $actor?->id,
            'action' => $action,
            'subject_type' => $subjectType,
            'subject_id' => $subjectId !== null ? (string) $subjectId : null,
            'result' => $result,
            'error_code' => $errorCode,
            'context' => $context,
            'createdDateTime' => now(),
        ]);
    }
}
