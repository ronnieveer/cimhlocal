<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Relax the menu navigation rule:
 *   - a CHILD menu (has parentMenuID) MUST still have a route / action
 *   - a TOP-LEVEL menu MAY now optionally carry one too - real navigable
 *     pages like Dashboard and Reports live at the top level.
 *
 * Also restores the route values that the previous strict migration wiped
 * from the top-level Dashboard and Reports menus.
 */
return new class extends Migration
{
    public function up(): void
    {
        // 1. Replace the strict triggers with relaxed ones
        DB::unprepared('DROP TRIGGER IF EXISTS trg_menu_parent_href_insert');
        DB::unprepared('DROP TRIGGER IF EXISTS trg_menu_parent_href_update');

        DB::unprepared($this->triggerSql('trg_menu_parent_href_insert', 'INSERT'));
        DB::unprepared($this->triggerSql('trg_menu_parent_href_update', 'UPDATE'));

        // 2. Restore the top-level pages that lost their routes
        DB::table('menu_master')->where('menuName', 'Dashboard')->update([
            'hrefAction' => 'dashboards-analytics',
            'modifiedDateTime' => now(),
        ]);

        DB::table('menu_master')->where('menuName', 'Reports')->update([
            'hrefAction' => 'reports',
            'modifiedDateTime' => now(),
        ]);
    }

    public function down(): void
    {
        DB::unprepared('DROP TRIGGER IF EXISTS trg_menu_parent_href_insert');
        DB::unprepared('DROP TRIGGER IF EXISTS trg_menu_parent_href_update');
    }

    private function triggerSql(string $name, string $event): string
    {
        return <<<SQL
        CREATE TRIGGER {$name} BEFORE {$event} ON menu_master
        FOR EACH ROW
        BEGIN
            IF NEW.parentMenuID IS NOT NULL AND (NEW.hrefAction IS NULL OR TRIM(NEW.hrefAction) = '') THEN
                SIGNAL SQLSTATE '45000'
                    SET MESSAGE_TEXT = 'A child menu requires a route / action';
            END IF;
        END
SQL;
    }
};
