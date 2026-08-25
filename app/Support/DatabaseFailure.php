<?php

namespace App\Support;

use PDOException;
use Throwable;

/**
 * Detects database connection failures (connection refused, host unreachable,
 * unknown database, access denied) by walking the exception chain. The app
 * then always renders the friendly error page instead of leaking the
 * exception message / SQL / stack trace - even while APP_DEBUG is on.
 */
class DatabaseFailure
{
    public static function isConnectionFailure(Throwable $e): bool
    {
        for ($current = $e; $current !== null; $current = $current->getPrevious()) {
            if (! $current instanceof PDOException) {
                continue;
            }

            $message = $current->getMessage();

            if (str_contains($message, 'SQLSTATE[HY000]')
                && (str_contains($message, '2002') || str_contains($message, '2003'))) {
                return true;
            }

            if (str_contains($message, 'No connection could be made')
                || str_contains($message, 'Connection refused')
                || str_contains($message, 'connect to MySQL server')
                || str_contains($message, 'Unknown database')
                || str_contains($message, 'Access denied for user')) {
                return true;
            }
        }

        return false;
    }
}
