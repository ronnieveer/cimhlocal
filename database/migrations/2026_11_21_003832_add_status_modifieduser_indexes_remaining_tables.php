<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Add missing single-column indexes on `status` and `modifiedUser`
     * (or `modified_user`) for every table that has those columns but no
     * index on them yet. Done dynamically so the list never drifts.
     */
    public function up(): void
    {
        $tables = DB::select("
            SELECT TABLE_NAME, COLUMN_NAME
            FROM information_schema.COLUMNS
            WHERE TABLE_SCHEMA = DATABASE()
              AND COLUMN_NAME IN ('status','modifiedUser','modified_user')
        ");

        // Group columns by table
        $byTable = [];
        foreach ($tables as $row) {
            $byTable[$row->TABLE_NAME][] = $row->COLUMN_NAME;
        }

        foreach ($byTable as $table => $columns) {
            foreach ($columns as $column) {
                $indexName = $table.'_'.$column.'_index';

                // Skip if an index already exists on this single column
                $existing = DB::select('
                    SELECT 1 FROM information_schema.STATISTICS
                    WHERE TABLE_SCHEMA = DATABASE()
                      AND TABLE_NAME = ?
                      AND COLUMN_NAME = ?
                      AND SEQ_IN_INDEX = 1
                    LIMIT 1
                ', [$table, $column]);

                if (! empty($existing)) {
                    continue;
                }

                // CREATE INDEX IF NOT EXISTS is supported on MySQL 8.0.19+
                DB::statement("ALTER TABLE `{$table}` ADD INDEX `{$indexName}` (`{$column}`)");
            }
        }
    }

    public function down(): void
    {
        // Best-effort rollback; indexes added by this migration only.
        $tables = DB::select("
            SELECT TABLE_NAME, COLUMN_NAME
            FROM information_schema.COLUMNS
            WHERE TABLE_SCHEMA = DATABASE()
              AND COLUMN_NAME IN ('status','modifiedUser','modified_user')
        ");

        $byTable = [];
        foreach ($tables as $row) {
            $byTable[$row->TABLE_NAME][] = $row->COLUMN_NAME;
        }

        foreach ($byTable as $table => $columns) {
            foreach ($columns as $column) {
                $indexName = $table.'_'.$column.'_index';
                try {
                    DB::statement("ALTER TABLE `{$table}` DROP INDEX `{$indexName}`");
                } catch (Throwable $e) {
                    // Index may not exist; ignore.
                }
            }
        }
    }
};
