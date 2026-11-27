<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Restores the shared account ledger that the legacy employee module wrote to.
 *
 * The structure and the one-off data copy come straight from chaitanyadb, which
 * is on the same MySQL server as this application. Only the lookup index is new:
 * the legacy table had just the primary key, and every employee save looks rows
 * up by (masterGrp, masterID).
 *
 * Some legacy rows carry MySQL's zero datetime; the import temporarily drops the
 * two zero-date modes for this session so those values survive unchanged.
 */
return new class extends Migration
{
    private const LEGACY_SCHEMA = 'chaitanyadb';

    public function up(): void
    {
        if (! Schema::hasTable('account_master')) {
            Schema::create('account_master', function (Blueprint $table) {
                $table->integer('accountMasterID')->autoIncrement();
                $table->integer('AccountCenterID');
                $table->integer('masterID');
                $table->string('masterGrp', 1);
                $table->integer('status');
                $table->integer('createdUser');
                $table->dateTime('createdDateTime', 6);
                $table->integer('modifiedUser')->nullable();
                $table->timestamp('modifiedDateTime')->nullable()->useCurrent();
                $table->primary('accountMasterID');
                $table->index(['masterGrp', 'masterID'], 'account_master_master_group_id_index');
            });
        }

        $this->importLegacyRows();
    }

    private function importLegacyRows(): void
    {
        // Test databases are rebuilt from migrations on every run; dragging the
        // whole historical ledger into each one would make the suite needlessly
        // slow. The table itself still exists so runtime behaviour is covered.
        if (app()->environment('testing')) {
            return;
        }

        $legacyTableExists = DB::table('information_schema.TABLES')
            ->where('TABLE_SCHEMA', self::LEGACY_SCHEMA)
            ->where('TABLE_NAME', 'account_master')
            ->exists();

        if (! $legacyTableExists) {
            return;
        }

        $legacyQuery = DB::table(self::LEGACY_SCHEMA.'.account_master');
        $legacyCount = (clone $legacyQuery)->count();

        if ($legacyCount === 0 || DB::table('account_master')->count() >= $legacyCount) {
            return;
        }

        $sqlMode = DB::selectOne('SELECT @@SESSION.sql_mode AS sql_mode')?->sql_mode;

        if ($sqlMode === null) {
            return;
        }

        $relaxedSqlMode = implode(',', array_filter(
            explode(',', $sqlMode),
            fn (string $mode): bool => ! in_array($mode, ['NO_ZERO_DATE', 'NO_ZERO_IN_DATE'], true)
        ));

        DB::statement('SET SESSION sql_mode = ?', [$relaxedSqlMode]);

        try {
            $lastImportedID = 0;

            $legacyQuery->orderBy('accountMasterID')
                ->chunkById(500, function ($rows) use (&$lastImportedID) {
                    $records = $rows->map(fn ($row): array => (array) $row)->all();

                    // insertOrIgnore keeps a re-run safe if an earlier attempt
                    // stopped part-way through the ledger.
                    DB::table('account_master')->insertOrIgnore($records);

                    $lastImportedID = max($lastImportedID, ...array_column($records, 'accountMasterID'));
                }, 'accountMasterID');

            if ($lastImportedID > 0) {
                DB::statement('ALTER TABLE `account_master` AUTO_INCREMENT = '.((int) $lastImportedID + 1));
            }
        } finally {
            DB::statement('SET SESSION sql_mode = ?', [$sqlMode]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('account_master');
    }
};
