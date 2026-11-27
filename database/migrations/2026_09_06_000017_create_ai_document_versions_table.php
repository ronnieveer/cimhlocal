<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ai_document_versions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('document_id')->constrained('ai_documents')->cascadeOnDelete();
            $table->unsignedSmallInteger('version')->unsigned();
            $table->string('stored_name', 120); // uuid.ext on private disk
            $table->unsignedBigInteger('size_bytes')->default(0);
            $table->string('checksum', 64)->default('');
            $table->string('status', 20)->default('pending'); // pending|processing|ready|failed
            $table->text('error_message')->nullable();
            $table->timestamp('processing_started_at')->nullable();
            $table->timestamp('processed_at')->nullable();
            $table->timestamps();

            $table->unique(['document_id', 'version'], 'ai_docver_ux');
            $table->index('status');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ai_document_versions');
    }
};
