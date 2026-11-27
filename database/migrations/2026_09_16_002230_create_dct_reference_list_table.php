<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('dct_reference_list', function (Blueprint $table) {
            $table->id('dctReferenceListID');
            $table->unsignedBigInteger('doctorID');
            $table->string('srno', 20);
            $table->decimal('amount', 10, 2);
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
        Schema::dropIfExists('dct_reference_list');
    }
};
