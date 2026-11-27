<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Item master - shared soft-delete lifecycle (status 0/1/2) as the other
 * master tables. Holds the item category reference plus item name, quantity
 * and rate.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('item_master', function (Blueprint $table) {
            $table->id('itemID');
            $table->unsignedBigInteger('itemCategoryID')->nullable();
            $table->string('itemName', 100);
            $table->unsignedInteger('quantity')->default(0);
            $table->decimal('rate', 10, 2)->default(0);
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
        Schema::dropIfExists('item_master');
    }
};
