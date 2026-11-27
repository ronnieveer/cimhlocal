<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ai_documents', function (Blueprint $table) {
            $table->id();
            $table->string('title', 500);
            $table->unsignedBigInteger('version_count')->default(0);
            $table->string('extension', 20)->default('');
            $table->string('mime_type', 100)->default('');
            $table->unsignedBigInteger('size_bytes')->default(0);
            $table->string('checksum', 64);
            $table->string('storage_disk', 30)->default('local');
            $table->string('storage_path', 500)->default('');
            $table->string('status', 20)->default('pending'); // pending|processing|ready|failed
            $table->string('visibility', 10)->default('public'); // public|role|user
            $table->json('roles')->nullable();
            $table->foreignId('uploaded_by')->constrained('users')->cascadeOnDelete();
            $table->text('error_message')->nullable();
            $table->timestamps();

            $table->unique(['uploaded_by', 'title', 'checksum'], 'ai_doc_dedupe_ux');
            $table->index('status');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ai_documents');
    }
};
