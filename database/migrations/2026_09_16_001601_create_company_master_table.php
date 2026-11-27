<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('company_master', function (Blueprint $table) {
            $table->id('companyID');
            $table->text('companyFullName');
            $table->text('companyShortName');
            $table->text('companyAddress');
            $table->text('city');
            $table->string('companyPhone1', 15);
            $table->string('companyPhone2', 15);
            $table->string('companyEmail1', 50);
            $table->string('companyEmail2', 50);
            $table->string('comRegNo', 20);
            $table->string('coacname', 100);
            $table->string('coacno', 100);
            $table->string('cobank', 100);
            $table->string('cobranch', 100);
            $table->string('coifsc', 30);
            $table->string('codirector', 50);
            $table->string('codesig', 50);
            $table->text('note');
            $table->text('image');
            $table->string('qrbank', 45);
            $table->integer('status')->default(1);
            $table->unsignedInteger('version')->default(1);
            $table->unsignedBigInteger('createdUser')->nullable();
            $table->dateTime('createdDateTime')->nullable();
            $table->unsignedBigInteger('modifiedUser')->nullable();
            $table->dateTime('modifiedDateTime')->nullable();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('company_master');
    }
};
