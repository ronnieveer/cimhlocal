<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('emp_doc_details', function (Blueprint $table) {
            $table->string('docKey', 36)->nullable()->after('docName');
            $table->index('docKey');
        });

        // syncMany() deletes every emp_doc_details row for an employee and
        // re-inserts the posted set, so empDocDetailsID is a new number on every
        // save and cannot identify a document across saves. docKey is that stable
        // identifier. Existing rows are backfilled here rather than generated
        // during sync, because a row that was given a fresh key on each save would
        // orphan the files attached to it the first time the employee was saved.
        DB::table('emp_doc_details')
            ->whereNull('docKey')
            ->orWhere('docKey', '')
            ->orderBy('empDocDetailsID')
            ->each(function ($row) {
                DB::table('emp_doc_details')
                    ->where('empDocDetailsID', $row->empDocDetailsID)
                    ->update(['docKey' => (string) Str::uuid()]);
            });

        Schema::create('emp_doc_files', function (Blueprint $table) {
            $table->id('empDocFileID');
            $table->unsignedBigInteger('empID');
            $table->string('docKey', 36);
            $table->string('originalName', 190);
            $table->string('disk', 30)->default('local');
            $table->string('path', 500);
            $table->string('mimeType', 120)->default('application/octet-stream');
            $table->string('extension', 20)->default('');
            $table->unsignedBigInteger('sizeBytes')->default(0);
            $table->tinyInteger('status')->default(1);
            $table->unsignedInteger('version')->default(1);
            $table->unsignedBigInteger('createdUser')->nullable();
            $table->dateTime('createdDateTime')->nullable();
            $table->unsignedBigInteger('modifiedUser')->nullable();
            $table->dateTime('modifiedDateTime')->nullable();

            $table->index(['empID', 'docKey']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('emp_doc_files');

        Schema::table('emp_doc_details', function (Blueprint $table) {
            $table->dropIndex(['docKey']);
            $table->dropColumn('docKey');
        });
    }
};
