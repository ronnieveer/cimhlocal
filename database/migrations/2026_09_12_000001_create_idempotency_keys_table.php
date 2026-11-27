<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Idempotency keys - replay protection for mutating API requests.
 *
 * Every mutating request that carries an Idempotency-Key header claims a row
 * here atomically (unique user+key+route). A duplicate claim means the request
 * was already processed or is still in flight, so the middleware replays the
 * stored response instead of executing the controller again. Rows expire after
 * a configurable window and are purged by a daily schedule.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('idempotency_keys', function (Blueprint $table) {
            $table->id();
            $table->string('key', 64);
            $table->unsignedBigInteger('user_id');
            $table->string('route_hash', 40);
            $table->enum('status', ['pending', 'complete'])->default('pending');
            $table->unsignedSmallInteger('response_status')->nullable();
            $table->longText('response_body')->nullable();
            $table->string('entity_type')->nullable();
            $table->unsignedBigInteger('entity_id')->nullable();
            $table->dateTime('created_at');
            $table->dateTime('expires_at');

            $table->foreign('user_id')->references('id')->on('users')->cascadeOnDelete();
            $table->unique(['user_id', 'key', 'route_hash']);
            $table->index('expires_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('idempotency_keys');
    }
};
