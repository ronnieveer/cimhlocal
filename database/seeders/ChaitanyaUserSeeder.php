<?php

namespace Database\Seeders;

use App\Services\ChaitanyaUserSyncService;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class ChaitanyaUserSeeder extends Seeder
{
    use WithoutModelEvents;

    private const LEGACY_SCHEMA = 'chaitanyadb';

    /** Default login password for legacy-synced users. */
    private const DEFAULT_PASSWORD = 'user123';

    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        if (app()->environment('testing') || ! $this->legacyTableExists()) {
            return;
        }

        $legacyUsers = DB::table(self::LEGACY_SCHEMA.'.user')
            ->select(['user_id', 'user_name', 'password', 'userRoleID', 'centerID', 'status'])
            ->where('user_id', '>', 0)
            ->orderBy('user_id')
            ->get();

        $result = app(ChaitanyaUserSyncService::class)->sync($legacyUsers);

        $defaultPassword = Hash::make(self::DEFAULT_PASSWORD);
        DB::table('users')
            ->where('id', '>', 0)
            ->update(['password' => $defaultPassword]);

        $this->command?->info(sprintf(
            'Chaitanya users synced: %d created, %d updated, %d skipped.',
            $result['created'],
            $result['updated'],
            $result['skipped'],
        ));
    }

    private function legacyTableExists(): bool
    {
        return DB::table('information_schema.TABLES')
            ->where('TABLE_SCHEMA', self::LEGACY_SCHEMA)
            ->where('TABLE_NAME', 'user')
            ->exists();
    }
}
