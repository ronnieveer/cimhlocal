<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Menu navigation rule provision:
 *   - a CHILD menu (has parentMenuID) must have a route / action (hrefAction)
 *   - a TOP-LEVEL menu (parentMenuID IS NULL) must not have one
 *
 * Enforced by BEFORE INSERT / BEFORE UPDATE triggers because MySQL forbids
 * CHECK constraints on columns that participate in a foreign key
 * (parentMenuID -> menu_master.menuID).
 *
 * Existing top-level rows that carried an hrefAction are cleaned first.
 */
return new class extends Migration
{
    public function up(): void
    {
        // 1. The column is NOT NULL with a default '' today - allow real NULLs
        //    so "no route" for parents can be expressed unambiguously.
        Schema::table('menu_master', function (Blueprint $table) {
            $table->string('hrefAction', 255)->default('')->nullable()->change();
        });

        // 2. Repair legacy rows: top-level menus never navigate
        DB::table('menu_master')
            ->whereNull('parentMenuID')
            ->where(function ($query) {
                $query->whereNotNull('hrefAction')->orWhere('hrefAction', '!=', '');
            })
            ->update(['hrefAction' => null]);

        // 3. Enforce the rule at the database level from now on
        DB::unprepared($this->triggerSql('trg_menu_parent_href_insert', 'INSERT'));
        DB::unprepared($this->triggerSql('trg_menu_parent_href_update', 'UPDATE'));
    }

    public function down(): void
    {
        DB::unprepared('DROP TRIGGER IF EXISTS trg_menu_parent_href_insert');
        DB::unprepared('DROP TRIGGER IF EXISTS trg_menu_parent_href_update');

        Schema::table('menu_master', function (Blueprint $table) {
            $table->string('hrefAction', 255)->default('')->change();
        });
    }

    private function triggerSql(string $name, string $event): string
    {
        return <<<SQL
        CREATE TRIGGER {$name} BEFORE {$event} ON menu_master
        FOR EACH ROW
        BEGIN
            IF NEW.parentMenuID IS NULL AND NEW.hrefAction IS NOT NULL AND TRIM(NEW.hrefAction) <> '' THEN
                SIGNAL SQLSTATE '45000'
                    SET MESSAGE_TEXT = 'A top-level (parent) menu cannot have a route / action';
            END IF;
            IF NEW.parentMenuID IS NOT NULL AND (NEW.hrefAction IS NULL OR TRIM(NEW.hrefAction) = '') THEN
                SIGNAL SQLSTATE '45000'
                    SET MESSAGE_TEXT = 'A child menu requires a route / action';
            END IF;
        END
SQL;
    }
};
