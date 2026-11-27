<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('emp_doc_details', function (Blueprint $table) {
            $table->id('empDocDetailsID');
            $table->unsignedBigInteger('empID');
            $table->unsignedBigInteger('docTypeID');
            $table->string('docName', 50)->nullable();
            $table->tinyInteger('status')->default(1);
            $table->unsignedInteger('version')->default(1);
            $table->unsignedBigInteger('createdUser')->nullable();
            $table->dateTime('createdDateTime')->nullable();
            $table->unsignedBigInteger('modifiedUser')->nullable();
            $table->dateTime('modifiedDateTime')->nullable();

            $table->index('empID');
            $table->index('docTypeID');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('emp_doc_details');
    }
};
