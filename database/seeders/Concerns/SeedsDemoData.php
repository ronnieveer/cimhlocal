<?php

namespace Database\Seeders\Concerns;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

trait SeedsDemoData
{
    /**
     * @param  array<int, array<string, mixed>>  $rows
     */
    protected function upsertRows(string $table, string $key, array $rows, mixed $now = null): int
    {
        if (! Schema::hasTable($table)) {
            return 0;
        }

        $now ??= now();
        $columns = Schema::getColumnListing($table);
        $affected = 0;

        foreach ($rows as $row) {
            $payload = [];
            foreach ($row as $column => $value) {
                if (in_array($column, $columns, true)) {
                    $payload[$column] = $value;
                }
            }

            if (! isset($payload[$key])) {
                continue;
            }

            if (in_array('createdDateTime', $columns, true) && ! isset($payload['createdDateTime'])) {
                $payload['createdDateTime'] = $now;
            }
            if (in_array('modifiedDateTime', $columns, true) && ! isset($payload['modifiedDateTime'])) {
                $payload['modifiedDateTime'] = $now;
            }
            if (in_array('created_at', $columns, true) && ! isset($payload['created_at'])) {
                $payload['created_at'] = $now;
            }
            if (in_array('updated_at', $columns, true) && ! isset($payload['updated_at'])) {
                $payload['updated_at'] = $now;
            }
            if (in_array('createdUser', $columns, true) && ! isset($payload['createdUser'])) {
                $payload['createdUser'] = 1;
            }

            $identifier = [$key => $payload[$key]];
            $values = $payload;
            unset($values[$key]);

            if ($values === []) {
                DB::table($table)->insertOrIgnore($payload);
            } else {
                DB::table($table)->updateOrInsert($identifier, $values);
            }

            $affected++;
        }

        return $affected;
    }
}
