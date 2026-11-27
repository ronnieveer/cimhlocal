<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Supplier master optional fields become nullable - the business rule keeps
 * only SupplierName, SupplierAddress and City mandatory.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('supplier_master', function (Blueprint $table) {
            $table->integer('Pincode')->nullable()->change();
            $table->string('ContactPersonName', 100)->nullable()->change();
            $table->string('ContactPersonDesignation', 100)->nullable()->change();
            $table->string('ContactPersonPhone1', 15)->nullable()->change();
            $table->string('ContactPersonPhone2', 15)->nullable()->change();
            $table->string('ContactPersonEmail', 100)->nullable()->change();
        });
    }

    public function down(): void
    {
        Schema::table('supplier_master', function (Blueprint $table) {
            $table->integer('Pincode')->nullable(false)->change();
            $table->string('ContactPersonName', 100)->nullable(false)->change();
            $table->string('ContactPersonDesignation', 100)->nullable(false)->change();
            $table->string('ContactPersonPhone1', 15)->nullable(false)->change();
            $table->string('ContactPersonPhone2', 15)->nullable(false)->change();
            $table->string('ContactPersonEmail', 100)->nullable(false)->change();
        });
    }
};
