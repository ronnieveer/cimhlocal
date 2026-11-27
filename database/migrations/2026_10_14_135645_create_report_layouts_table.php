<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('report_layouts', function (Blueprint $table) {
            $table->id('layoutID');
            $table->string('reportCode', 80)->default('salary-extra-work');
            $table->string('layoutTitle', 150)->nullable();
            $table->string('title', 150)->nullable();
            $table->string('companyName', 150)->nullable();
            $table->string('bankName', 100)->nullable();
            $table->string('branchName', 100)->nullable();
            $table->boolean('showTotals')->default(true);
            $table->json('columns')->nullable();
            $table->json('allowedFormats')->nullable();
            $table->integer('version')->default(1);
            $table->unsignedTinyInteger('status')->default(1);
            $table->unsignedBigInteger('createdUser')->nullable();
            $table->dateTime('createdDateTime')->nullable();
            $table->unsignedBigInteger('modifiedUser')->nullable();
            $table->dateTime('modifiedDateTime')->nullable();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('report_layouts');
    }
};
