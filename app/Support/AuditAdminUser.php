<?php

namespace App\Support;

use App\Models\User;

/**
 * Shared cache for the fallback admin user id used by the Auditable trait.
 *
 * The cache lives here (not as a trait static) so that every model using
 * Auditable reads the same value, and tests can reset it with one call when
 * running multiple test classes in a single PHPUnit process.
 */
class AuditAdminUser
{
    private static ?int $id = null;

    public static function id(): int
    {
        if (static::$id === null) {
            $adminId = User::query()
                ->whereHas('role', fn ($q) => $q->where('ISDefault', 'Y'))
                ->orderBy('id')
                ->value('id');

            static::$id = $adminId !== null ? (int) $adminId : 1;
        }

        return static::$id;
    }

    public static function reset(): void
    {
        static::$id = null;
    }
}
