<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // The extra-work list is now filtered by month, year and centre. The table
        // only ever had indexes on empid and centerid, so every one of those
        // filters was a full scan. Year leads each composite because it is by far
        // the most selective of the three and is the filter applied first.
        Schema::table('emp_extra_work_details', function (Blueprint $table) {
            $table->index(['year', 'month'], 'emp_extra_work_year_month_index');
            $table->index(['centerid', 'year', 'month'], 'emp_extra_work_center_year_month_index');
        });
    }

    public function down(): void
    {
        Schema::table('emp_extra_work_details', function (Blueprint $table) {
            $table->dropIndex('emp_extra_work_year_month_index');
            $table->dropIndex('emp_extra_work_center_year_month_index');
        });
    }
};
