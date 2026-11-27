<?php

namespace App\Traits;

use App\Models\User;
use App\Support\AuditAdminUser;
use Illuminate\Database\Eloquent\Model;

/**
 * Audit-field defaults for master records.
 *
 * createdUser / modifiedUser / createdDateTime / modifiedDateTime are stamped
 * automatically so callers never have to supply them:
 *   - under an authenticated request the real actor is recorded;
 *   - when no user is logged in (tinker, importers, jobs, direct model usage)
 *     the columns fall back to the administrator user (the default-role user,
 *     lowest id first) and to the current time.
 *
 * Only the missing fields are filled on create; created fields are never
 * rewritten. Writes that intentionally bypass Eloquent events (for example
 * OptimisticRecordUpdater's conditional DB::table() UPDATE) stamp the actor
 * themselves, so they do not need this trait.
 */
trait Auditable
{
    /**
     * The actor to stamp: the authenticated user when present, otherwise the
     * fallback administrator user.
     */
    public function auditUserId(): int
    {
        $user = auth()->user();

        if ($user !== null) {
            return (int) $user->id;
        }

        return AuditAdminUser::id();
    }

    protected static function bootAuditable(): void
    {
        static::creating(function (Model $model) {
            if ($model->createdUser === null) {
                $model->createdUser = $model->auditUserId();
            }
            if ($model->createdDateTime === null) {
                $model->createdDateTime = now();
            }
            if ($model->modifiedUser === null) {
                $model->modifiedUser = $model->auditUserId();
            }
            if ($model->modifiedDateTime === null) {
                $model->modifiedDateTime = now();
            }
        });

        static::updating(function (Model $model) {
            $model->modifiedUser = $model->auditUserId();
            $model->modifiedDateTime = now();
        });
    }

    private function auditableAdminUserId(): int
    {
        return AuditAdminUser::id();
    }

    /**
     * Reset the cached fallback admin user id. Used between test classes when
     * running multiple test files in a single PHPUnit process.
     */
    public static function resetAuditCache(): void
    {
        AuditAdminUser::reset();
    }
}
