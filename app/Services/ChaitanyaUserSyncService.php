<?php

namespace App\Services;

use App\Models\Role;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class ChaitanyaUserSyncService
{
    /**
     * Copy legacy login passwords onto matching application user IDs.
     *
     * @param  iterable<array<string, mixed>|object>  $legacyUsers
     * @return array{created: int, updated: int, skipped: int}
     */
    public function sync(iterable $legacyUsers): array
    {
        $counts = ['created' => 0, 'updated' => 0, 'skipped' => 0];

        DB::transaction(function () use ($legacyUsers, &$counts): void {
            foreach ($legacyUsers as $legacyUser) {
                $id = (int) $this->value($legacyUser, 'user_id');
                $userName = trim((string) $this->value($legacyUser, 'user_name'));
                $plainPassword = (string) $this->value($legacyUser, 'password');

                if ($id <= 0 || $userName === '' || $plainPassword === '') {
                    $counts['skipped']++;

                    continue;
                }

                $roleId = $this->resolveRoleId($this->value($legacyUser, 'userRoleID'));
                $centerId = $this->resolveCenterId($this->value($legacyUser, 'centerID'));
                $existingUser = User::query()->find($id);

                if ($existingUser !== null) {
                    $existingUser->password = Hash::make($plainPassword);

                    if ($centerId !== null && $existingUser->main_center_id === null) {
                        $existingUser->main_center_id = $centerId;
                    }

                    if ($roleId !== null && $existingUser->role_id === null) {
                        $existingUser->role_id = $roleId;
                    }

                    $existingUser->save();

                    $counts['updated']++;

                    continue;
                }

                DB::table('users')->insert([
                    'id' => $id,
                    'name' => $userName,
                    'user_name' => $userName,
                    'email' => $this->emailFor($userName, $id),
                    'password' => Hash::make($plainPassword),
                    'status' => (int) $this->value($legacyUser, 'status') === 1 ? 1 : 0,
                    'role_id' => $roleId,
                    'main_center_id' => $centerId,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);

                $counts['created']++;
            }
        });

        return $counts;
    }

    /**
     * @param  array<string, mixed>|object  $row
     */
    private function value(array|object $row, string $key): mixed
    {
        if (is_array($row)) {
            return $row[$key] ?? null;
        }

        return $row->{$key} ?? null;
    }

    private function emailFor(string $userName, int $id): string
    {
        $localPart = preg_replace('/[^a-z0-9]/', '', Str::lower($userName)) ?: 'user'.$id;
        $email = $localPart.'@cimh.local';
        $suffix = 0;

        while (User::query()->where('email', $email)->exists()) {
            $suffix++;
            $email = $localPart.$id.'-'.$suffix.'@cimh.local';
        }

        return $email;
    }

    private function resolveRoleId(mixed $roleId): ?int
    {
        if ($roleId === null || $roleId === '') {
            return null;
        }

        $id = (int) $roleId;

        if ($id <= 0) {
            return null;
        }

        return Role::query()->whereKey($id)->exists() ? $id : null;
    }

    private function resolveCenterId(mixed $centerId): ?int
    {
        if ($centerId === null || $centerId === '') {
            return null;
        }

        $id = (int) $centerId;

        if ($id <= 0) {
            return null;
        }

        return DB::table('center_master')->where('centerID', $id)->exists() ? $id : null;
    }
}
