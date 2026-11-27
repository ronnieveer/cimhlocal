<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Supplier master - shared soft-delete lifecycle (status 0/1/2) as the other
 * master tables. Holds supplier contact and bank details.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('supplier_master', function (Blueprint $table) {
            $table->id('SupplierID');
            $table->string('SupplierName', 100);
            $table->string('SupplierAddress', 200);
            $table->string('City', 50);
            $table->integer('Pincode')->nullable();
            $table->string('ContactPersonName', 100)->nullable();
            $table->string('ContactPersonDesignation', 100)->nullable();
            $table->string('ContactPersonPhone1', 15)->nullable();
            $table->string('ContactPersonPhone2', 15)->nullable();
            $table->string('ContactPersonEmail', 100)->nullable();
            $table->string('bankName', 100)->nullable();
            $table->string('branchname', 50)->nullable();
            $table->string('accno', 50)->nullable();
            $table->string('ifsccode', 25)->nullable();
            $table->string('panno', 25)->nullable();
            $table->string('adharno', 20)->nullable();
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
        Schema::dropIfExists('supplier_master');
    }
};
