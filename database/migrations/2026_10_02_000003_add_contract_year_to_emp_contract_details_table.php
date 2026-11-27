<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Add emp_contract_details.contractYear (1 or 2) so a contract row states which
 * contract year it covers. Together with the start date it drives the end date,
 * increment date and renewal date on the Employee Master contract table.
 *
 * Defaults to 0 so existing contract rows are unchanged and report "not set".
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('emp_contract_details', function (Blueprint $table) {
            $table->tinyInteger('contractYear')->default(0)->after('contractStartDate');
        });
    }

    public function down(): void
    {
        Schema::table('emp_contract_details', function (Blueprint $table) {
            $table->dropColumn('contractYear');
        });
    }
};
