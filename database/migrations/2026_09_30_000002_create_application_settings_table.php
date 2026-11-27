<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Application-level settings editable by administrators only.
 *
 * A single-row (singleton) table, read and written through App\Services\AppSettings.
 * Only two settings exist so far:
 *   - empInitialCode    : prefix used to build emp_master.empCode on insert.
 *   - backupFolderPath  : absolute server folder the backup service writes to.
 *                         NULL keeps the previous behaviour (the private
 *                         Laravel disk under storage/app).
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('application_settings')) {
            return;
        }

        Schema::create('application_settings', function (Blueprint $table) {
            $table->id('settingID');
            $table->string('empInitialCode', 10)->default('CIMH');
            $table->string('backupFolderPath', 255)->nullable();
            $table->tinyInteger('status')->default(1);
            $table->unsignedInteger('version')->default(1);
            $table->unsignedBigInteger('createdUser')->nullable();
            $table->dateTime('createdDateTime')->nullable();
            $table->unsignedBigInteger('modifiedUser')->nullable();
            $table->dateTime('modifiedDateTime')->nullable();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('application_settings');
    }
};
