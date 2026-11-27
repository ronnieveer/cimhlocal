<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ai_document_chunks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('document_version_id')->constrained('ai_document_versions')->cascadeOnDelete();
            $table->unsignedSmallInteger('chunk_index');
            $table->longText('content');
            $table->unsignedInteger('char_count')->default(0);
            $table->string('qdrant_id', 40); // UUID string
            $table->timestamp('created_at')->nullable();

            $table->unique('qdrant_id', 'ai_chunk_qdrant_ux');
            $table->index(['document_version_id', 'chunk_index']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ai_document_chunks');
    }
};
