<?php

namespace App\Services;

use App\Models\AiAuditLog;

/**
 * Records AI assistant activity in the dedicated ai_audit_logs table.
 *
 * Deliberately stores a short, sanitized text summary - never full user
 * content, tokens, passwords or any sensitive payload.
 */
class AIAuditLogger
{
    public static function record(
        $user,
        ?int $conversationId = null,
        ?string $permission = null,
        ?string $tool = null,
        ?string $summary = null,
        bool $success = true,
    ): AiAuditLog {
        return AiAuditLog::create([
            'user_id' => $user->id,
            'conversation_id' => $conversationId,
            'permission_checked' => $permission,
            'tool_name' => $tool,
            'request_summary' => mb_substr((string) $summary, 0, 500),
            'success' => $success,
        ]);
    }

    /**
     * Sanitize a free-text line for audit storage (strip secrets-shaped tokens).
     */
    public static function sanitizeSummary(string $text): string
    {
        $clean = preg_replace('/\s+/u', ' ', trim($text));
        $clean = (string) preg_replace('/(password|passwd|secret|token|apikey|api_key|private_key)\s*[:=]\s*[^\s]+/i', '$1: [REDACTED]', (string) $clean);

        return mb_substr($clean, 0, 500);
    }
}
