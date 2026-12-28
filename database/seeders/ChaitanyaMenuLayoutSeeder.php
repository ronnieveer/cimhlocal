<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Corrects the legacy menu tree for the Vue sidebar.
 *
 * The legacy data puts Agency Master below "Payroll Master Files" and leaves
 * template demo roots (Pages, UI Elements, Charts, ...) active alongside the
 * real hospital modules. Those records are presentation data, not permissions:
 * form grants and role allocations are untouched by this seeder.
 */
class ChaitanyaMenuLayoutSeeder extends Seeder
{
    use WithoutModelEvents;

    private const MASTERS_MENU_ID = 2;

    private const AGENCY_MENU_ID = 93;

    private const ROOT_INDEX = [
        1 => 1,   // Dashboard
        2 => 2,   // Masters
        227 => 3, // Patient Management
        74 => 4,  // Office
        4 => 5,   // Salary
        65 => 6,  // Inventory Management
        101 => 7, // Payroll
        99 => 8,  // Advances
        59 => 9,  // Salary Reports
        100 => 10, // Patient Management Reports
        84 => 11, // Backup Master
    ];

    private const DISABLED_MENU_IDS = [
        3,   // Legacy Patient Management root (superseded by menu 227)
        145, // Pages
        155, // UI Elements
        184, // Forms & Tables
        209, // Charts
        212, // Duplicate template Office root
        217, // Duplicate Center Master without a form grant
        218, // Others
        252, // Messenger demo page
    ];

    public function run(): void
    {
        if (! Schema::hasTable('menu_master')) {
            return;
        }

        DB::transaction(function (): void {
            $mastersId = DB::table('menu_master')
                ->where(function ($query): void {
                    $query->whereNull('parentMenuID')
                        ->orWhere('parentMenuID', 0);
                })
                ->where('menuName', 'Masters')
                ->value('menuID');

            if ($mastersId !== null && DB::table('menu_master')->where('menuID', self::AGENCY_MENU_ID)->exists()) {
                DB::table('menu_master')
                    ->where('menuID', self::AGENCY_MENU_ID)
                    ->update([
                        'parentMenuID' => (int) $mastersId,
                        'indexNo' => 31,
                        'modifiedDateTime' => now(),
                    ]);
            }

            foreach (self::ROOT_INDEX as $menuId => $indexNo) {
                DB::table('menu_master')
                    ->where('menuID', $menuId)
                    ->update([
                        'indexNo' => $indexNo,
                        'modifiedDateTime' => now(),
                    ]);
            }

            DB::table('menu_master')
                ->whereIn('menuID', self::DISABLED_MENU_IDS)
                ->update([
                    'status' => 0,
                    'modifiedDateTime' => now(),
                ]);
        });
    }
}
