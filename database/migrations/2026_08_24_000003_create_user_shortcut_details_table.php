<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Personalized navbar shortcuts - up to six per user, freely ordered by the
 * user (drag & drop). routeTo stores the serialized Vue-router location JSON.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('user_shortcut_details', function (Blueprint $table) {
            $table->id('shortcutID');
            $table->unsignedBigInteger('userID');
            $table->string('title', 60);
            $table->string('subtitle', 100)->nullable();
            $table->string('iconClass', 60);
            $table->string('routeTo', 500);
            $table->tinyInteger('indexNo')->default(0);
            $table->unsignedBigInteger('createdUser')->nullable();
            $table->dateTime('createdDateTime')->nullable();
            $table->unsignedBigInteger('modifiedUser')->nullable();
            $table->timestamp('modifiedDateTime')->nullable();

            $table->unique(['userID', 'routeTo']);
            $table->foreign('userID')->references('id')->on('users')->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('user_shortcut_details');
    }
};
