<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Widen emp_master.empCode from varchar(8) to varchar(20).
 *
 * Employee codes are no longer typed in by hand: they are generated on insert
 * from the Application Settings "Emp Initial Code" prefix plus the empID,
 * zero-padded (e.g. prefix "CIMH" + id 3 => "CIMH0000003"). That is 4 + 7 = 11
 * characters for the default prefix and up to 17 for the longest prefix the
 * settings screen accepts, so varchar(8) can no longer hold them. Existing
 * short legacy codes (e.g. "DM0004") are unaffected - the column only grows.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('emp_master', function (Blueprint $table) {
            $table->string('empCode', 20)->change();
        });
    }

    public function down(): void
    {
        // Only safe while every generated code is still within 8 characters;
        // deliberately not truncating, a rollback would silently corrupt codes.
        throw new RuntimeException('Reverting empCode to varchar(8) would truncate generated employee codes.');
    }
};
