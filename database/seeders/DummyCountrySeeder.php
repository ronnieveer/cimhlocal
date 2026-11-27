<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * DEVELOPMENT-ONLY seed data.
 *
 * Inserts test rows into country_master (prefix "CIMH_TST_") so local tables
 * exceed the server-mode threshold (see config/cimh.php) and the bounded
 * in-memory window of the CIMH table architecture (plan/CIMHHighPerform.pdf
 * §52/§53) can be exercised in the browser.
 *
 * Idempotent: only tops the table up to the target count. All test rows can be
 * removed later with:  DELETE FROM country_master WHERE countryName LIKE 'CIMH_TST_%';
 */
class DummyCountrySeeder extends Seeder
{
    protected int $target = 90000;

    public function run(): void
    {
        $existing = DB::table('country_master')
            ->where('countryName', 'like', 'CIMH_TST_%')
            ->count();

        if ($existing >= $this->target) {
            return;
        }

        $needed = $this->target - $existing;
        $now = now()->format('Y-m-d H:i:s');
        $batchSize = 1000;

        foreach (array_chunk(range(0, $needed - 1), $batchSize) as $batch) {
            $rows = [];

            foreach ($batch as $offset) {
                $rows[] = [
                    'countryName' => 'CIMH_TST_'.str_pad((string) ($existing + $offset), 6, '0', STR_PAD_LEFT),
                    'status' => 1,
                    'createdUser' => 1,
                    'createdDateTime' => $now,
                    'modifiedUser' => null,
                    'modifiedDateTime' => null,
                ];
            }

            DB::table('country_master')->insert($rows);
        }

        $this->command?->info("Inserted {$needed} test country row(s) into country_master.");
    }
}
