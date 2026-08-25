<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Authorization foundation - mirrors chaitanyadb business tables
 * (menu_master, form_master, form_button_master, form_button_allocation,
 * user_role_master, user_role_details, center_master,
 * user_center_access_details) with proper PKs, FKs, unique constraints and
 * indexes. Column names keep the chaitanya domain naming.
 */
return new class extends Migration
{
    public function up(): void
    {
        // 1. user_role_master
        Schema::create('user_role_master', function (Blueprint $table) {
            $table->id('userRoleID');
            $table->string('userRoleName', 25);
            $table->char('ISDefault', 1)->default('Y');
            $table->tinyInteger('status')->default(1);
            $table->unsignedBigInteger('createdUser')->nullable();
            $table->dateTime('createdDateTime')->nullable();
            $table->unsignedBigInteger('modifiedUser')->nullable();
            $table->timestamp('modifiedDateTime')->nullable();
            $table->index('status');
        });

        // 2. menu_master
        Schema::create('menu_master', function (Blueprint $table) {
            $table->id('menuID');
            $table->string('menuName', 60);
            $table->unsignedBigInteger('parentMenuID')->nullable();
            $table->string('iconClass', 60)->nullable();
            $table->string('hrefAction', 100)->default('');
            $table->integer('indexNo')->nullable();
            $table->tinyInteger('status')->default(1);
            $table->unsignedBigInteger('createdUser')->nullable();
            $table->dateTime('createdDateTime')->nullable();
            $table->unsignedBigInteger('modifiedUser')->nullable();
            $table->timestamp('modifiedDateTime')->nullable();

            $table->foreign('parentMenuID')->references('menuID')->on('menu_master')->nullOnDelete();
            $table->index(['parentMenuID', 'status']);
        });

        // 3. form_master
        Schema::create('form_master', function (Blueprint $table) {
            $table->id('formID');
            $table->string('formName', 60);
            $table->unsignedBigInteger('menuID');
            $table->tinyInteger('status')->default(1);
            $table->unsignedBigInteger('createdUser')->nullable();
            $table->dateTime('createdDateTime')->nullable();
            $table->unsignedBigInteger('modifiedUser')->nullable();
            $table->timestamp('modifiedDateTime')->nullable();

            $table->unique('formName');
            $table->foreign('menuID')->references('menuID')->on('menu_master')->cascadeOnDelete();
            $table->index('status');
        });

        // 4. form_button_master
        Schema::create('form_button_master', function (Blueprint $table) {
            $table->id('formButtonID');
            $table->string('formButtonName', 30);
            $table->string('buttonIDName', 20)->nullable();
            $table->tinyInteger('status')->default(1);
            $table->unsignedBigInteger('createdUser')->nullable();
            $table->dateTime('createdDateTime')->nullable();
            $table->unsignedBigInteger('modifiedUser')->nullable();
            $table->timestamp('modifiedDateTime')->nullable();
            $table->index('status');
        });

        // 5. form_button_allocation
        Schema::create('form_button_allocation', function (Blueprint $table) {
            $table->id('formButtonAllocationID');
            $table->unsignedBigInteger('formID');
            $table->unsignedBigInteger('formButtonID');
            $table->tinyInteger('status')->default(1);
            $table->unsignedBigInteger('createdUser')->nullable();
            $table->dateTime('createdDateTime')->nullable();
            $table->unsignedBigInteger('modifiedUser')->nullable();
            $table->timestamp('modifiedDateTime')->nullable();

            $table->unique(['formID', 'formButtonID']);
            $table->foreign('formID')->references('formID')->on('form_master')->cascadeOnDelete();
            $table->foreign('formButtonID')->references('formButtonID')->on('form_button_master')->cascadeOnDelete();
        });

        // 6. user_role_details
        Schema::create('user_role_details', function (Blueprint $table) {
            $table->id('userRoleDetailID');
            $table->unsignedBigInteger('userRoleID');
            $table->unsignedBigInteger('formButtonAllocationID');
            $table->tinyInteger('status')->default(1);
            $table->unsignedBigInteger('createdUser')->nullable();
            $table->dateTime('createdDateTime')->nullable();
            $table->unsignedBigInteger('modifiedUser')->nullable();
            $table->timestamp('modifiedDateTime')->nullable();

            $table->unique(['userRoleID', 'formButtonAllocationID']);
            $table->foreign('userRoleID')->references('userRoleID')->on('user_role_master')->cascadeOnDelete();
            $table->foreign('formButtonAllocationID')->references('formButtonAllocationID')->on('form_button_allocation')->cascadeOnDelete();
        });

        // 7. center_master (minimal mirror of chaitanya center_master)
        Schema::create('center_master', function (Blueprint $table) {
            $table->id('centerID');
            $table->string('centerName', 60);
            $table->unsignedBigInteger('locationID')->nullable();
            $table->unsignedBigInteger('companyMasterID')->nullable();
            $table->integer('maxCapacity')->nullable();
            $table->text('centerAddr')->nullable();
            $table->integer('centerPincode')->nullable();
            $table->tinyInteger('status')->default(1);
            $table->unsignedBigInteger('createdUser')->nullable();
            $table->dateTime('createdDateTime')->nullable();
            $table->unsignedBigInteger('modifiedUser')->nullable();
            $table->timestamp('modifiedDateTime')->nullable();
            $table->index('status');
        });

        // 8. user_center_access_details
        Schema::create('user_center_access_details', function (Blueprint $table) {
            $table->id('CenterAccessID');
            $table->unsignedBigInteger('userID');
            $table->unsignedBigInteger('centerID');
            $table->tinyInteger('status')->default(1);
            $table->unsignedBigInteger('createdUser')->nullable();
            $table->dateTime('createdDateTime')->nullable();
            $table->unsignedBigInteger('modifiedUser')->nullable();
            $table->timestamp('modifiedDateTime')->nullable();

            $table->unique(['userID', 'centerID']);
            $table->foreign('userID')->references('id')->on('users')->cascadeOnDelete();
            $table->foreign('centerID')->references('centerID')->on('center_master')->cascadeOnDelete();
        });

        // 9. Deferred FK from Phase 1: users.role_id -> user_role_master
        Schema::table('users', function (Blueprint $table) {
            $table->foreign('role_id')->references('userRoleID')->on('user_role_master')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropForeign(['role_id']);
        });

        Schema::dropIfExists('user_center_access_details');
        Schema::dropIfExists('center_master');
        Schema::dropIfExists('user_role_details');
        Schema::dropIfExists('form_button_allocation');
        Schema::dropIfExists('form_button_master');
        Schema::dropIfExists('form_master');
        Schema::dropIfExists('menu_master');
        Schema::dropIfExists('user_role_master');
    }
};
