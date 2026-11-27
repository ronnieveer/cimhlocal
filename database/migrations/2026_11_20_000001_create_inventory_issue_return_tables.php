<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('inv_issue_header', function (Blueprint $table) {
            $table->id('invIssueID');
            $table->date('issueDate')->nullable();
            $table->unsignedBigInteger('fromCenterID');
            $table->unsignedBigInteger('toCenterID');
            $table->string('issueNo', 30)->default('');
            $table->text('remarks')->nullable();
            $table->tinyInteger('status')->default(1);
            $table->unsignedInteger('version')->default(1);
            $table->unsignedBigInteger('createdUser')->nullable();
            $table->dateTime('createdDateTime')->nullable();
            $table->unsignedBigInteger('modifiedUser')->nullable();
            $table->dateTime('modifiedDateTime')->nullable();

            $table->index('fromCenterID');
            $table->index('toCenterID');
        });

        Schema::create('inv_issue_detail', function (Blueprint $table) {
            $table->id('invIssueDetailID');
            $table->unsignedBigInteger('invIssueID');
            $table->unsignedBigInteger('medicineID');
            $table->string('batchNo', 20)->default('');
            $table->date('expiryDate')->nullable();
            $table->unsignedInteger('quantity')->default(0);
            $table->tinyInteger('status')->default(1);
            $table->unsignedInteger('version')->default(1);
            $table->unsignedBigInteger('createdUser')->nullable();
            $table->dateTime('createdDateTime')->nullable();
            $table->unsignedBigInteger('modifiedUser')->nullable();
            $table->dateTime('modifiedDateTime')->nullable();

            $table->index('invIssueID');
            $table->index('medicineID');
        });

        Schema::create('inv_return_header', function (Blueprint $table) {
            $table->id('invReturnID');
            $table->date('returnDate')->nullable();
            $table->unsignedBigInteger('centerID');
            $table->string('returnNo', 30)->default('');
            $table->string('returnReason', 100)->default('');
            $table->text('remarks')->nullable();
            $table->tinyInteger('status')->default(1);
            $table->unsignedInteger('version')->default(1);
            $table->unsignedBigInteger('createdUser')->nullable();
            $table->dateTime('createdDateTime')->nullable();
            $table->unsignedBigInteger('modifiedUser')->nullable();
            $table->dateTime('modifiedDateTime')->nullable();

            $table->index('centerID');
        });

        Schema::create('inv_return_detail', function (Blueprint $table) {
            $table->id('invReturnDetailID');
            $table->unsignedBigInteger('invReturnID');
            $table->unsignedBigInteger('medicineID');
            $table->string('batchNo', 20)->default('');
            $table->date('expiryDate')->nullable();
            $table->unsignedInteger('quantity')->default(0);
            $table->tinyInteger('status')->default(1);
            $table->unsignedInteger('version')->default(1);
            $table->unsignedBigInteger('createdUser')->nullable();
            $table->dateTime('createdDateTime')->nullable();
            $table->unsignedBigInteger('modifiedUser')->nullable();
            $table->dateTime('modifiedDateTime')->nullable();

            $table->index('invReturnID');
            $table->index('medicineID');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('inv_return_detail');
        Schema::dropIfExists('inv_return_header');
        Schema::dropIfExists('inv_issue_detail');
        Schema::dropIfExists('inv_issue_header');
    }
};
