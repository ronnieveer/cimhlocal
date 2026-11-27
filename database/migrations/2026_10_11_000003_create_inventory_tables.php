<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Inventory transactions, replicated from chaitanyadb.
 *
 * The legacy tables used PascalCase (PurchaseID, SupplierBillNo), int money stored
 * as float, and NOT NULL audit columns. They are brought across in this project's
 * shape instead - camelCase keys, decimal money, nullable audit columns and the
 * `version` column every other table here carries for optimistic locking - matching
 * how emp_seperation_master and supplier_master were already migrated.
 *
 * Legacy structure preserved: purchase -> request -> issue is a three-step flow,
 * and inv_transaction_master is the resulting per-medicine stock ledger joining a
 * purchase line to an issue line.
 */
return new class extends Migration
{
    public function up(): void
    {
        // item_master lost two dropdown-ordering flags when it was rebuilt; they
        // decide which items appear first in lists and which are preselected.
        Schema::table('item_master', function (Blueprint $table) {
            $table->boolean('showFirstInList')->default(false)->after('itemName');
            $table->boolean('showByDefault')->default(false)->after('showFirstInList');
        });

        Schema::create('inv_purchase_header', function (Blueprint $table) {
            $table->id('invPurchaseID');
            $table->date('purchaseDate')->nullable();
            $table->unsignedBigInteger('supplierID');
            $table->string('supplierBillNo', 20);
            $table->date('supplierBillDate')->nullable();
            $table->unsignedInteger('noOfItems')->default(0);
            $table->decimal('supplierGrossAmount', 12, 2)->default(0);
            $table->decimal('supplierLessAmount', 12, 2)->default(0);
            $table->decimal('supplierAddAmount', 12, 2)->default(0);
            $table->decimal('supplierNetAmount', 12, 2)->default(0);
            $table->unsignedBigInteger('departmentID');
            $table->unsignedBigInteger('centerID');
            $table->tinyInteger('status')->default(1);
            $table->unsignedInteger('version')->default(1);
            $table->unsignedBigInteger('createdUser')->nullable();
            $table->dateTime('createdDateTime')->nullable();
            $table->unsignedBigInteger('modifiedUser')->nullable();
            $table->dateTime('modifiedDateTime')->nullable();

            $table->index('supplierID');
            $table->index('centerID');
            $table->index('departmentID');
        });

        Schema::create('inv_purchase_detail', function (Blueprint $table) {
            $table->id('invPurchaseDetailID');
            $table->unsignedBigInteger('invPurchaseID');
            $table->unsignedBigInteger('medicineID');
            $table->string('pack', 20)->default('');
            $table->unsignedInteger('quantity')->default(0);
            $table->string('batchNo', 20)->default('');
            $table->date('expiryDate')->nullable();
            $table->decimal('mrp', 12, 2)->default(0);
            $table->decimal('rate', 10, 2)->default(0);
            $table->decimal('amount', 15, 2)->default(0);
            $table->decimal('taxPercent', 5, 2)->default(0);
            $table->unsignedInteger('issuedQty')->default(0);
            $table->unsignedInteger('inStockQty')->default(0);
            $table->tinyInteger('status')->default(1);
            $table->unsignedInteger('version')->default(1);
            $table->unsignedBigInteger('createdUser')->nullable();
            $table->dateTime('createdDateTime')->nullable();
            $table->unsignedBigInteger('modifiedUser')->nullable();
            $table->dateTime('modifiedDateTime')->nullable();

            $table->index('invPurchaseID');
            $table->index('medicineID');
            $table->index('batchNo');
        });

        Schema::create('inv_requestfromcenter_header', function (Blueprint $table) {
            $table->id('invRequestID');
            $table->date('requestDate')->nullable();
            $table->unsignedBigInteger('centerID');
            $table->tinyInteger('status')->default(1);
            $table->unsignedInteger('version')->default(1);
            $table->unsignedBigInteger('createdUser')->nullable();
            $table->dateTime('createdDateTime')->nullable();
            $table->unsignedBigInteger('modifiedUser')->nullable();
            $table->dateTime('modifiedDateTime')->nullable();

            $table->index('centerID');
        });

        Schema::create('inv_requestfromcenter_detail', function (Blueprint $table) {
            $table->id('invRequestDetailID');
            $table->unsignedBigInteger('invRequestID');
            $table->unsignedBigInteger('medicineID');
            $table->unsignedInteger('quantity')->default(0);
            $table->unsignedInteger('issuedQty')->default(0);
            $table->unsignedInteger('pendingQty')->default(0);
            $table->tinyInteger('status')->default(1);
            $table->unsignedInteger('version')->default(1);
            $table->unsignedBigInteger('createdUser')->nullable();
            $table->dateTime('createdDateTime')->nullable();
            $table->unsignedBigInteger('modifiedUser')->nullable();
            $table->dateTime('modifiedDateTime')->nullable();

            $table->index('invRequestID');
            $table->index('medicineID');
        });

        Schema::create('inv_issuetocenter_header', function (Blueprint $table) {
            $table->id('invIssueID');
            $table->date('issueDate')->nullable();
            $table->unsignedBigInteger('invRequestID');
            $table->unsignedBigInteger('centerID');
            $table->tinyInteger('status')->default(1);
            $table->unsignedInteger('version')->default(1);
            $table->unsignedBigInteger('createdUser')->nullable();
            $table->dateTime('createdDateTime')->nullable();
            $table->unsignedBigInteger('modifiedUser')->nullable();
            $table->dateTime('modifiedDateTime')->nullable();

            // Legacy carried UNIQUE KEY on the request, so one request can only ever
            // be issued once.
            $table->unique('invRequestID', 'inv_issue_request_unique');
            $table->index('centerID');
        });

        Schema::create('inv_issuetocenter_detail', function (Blueprint $table) {
            $table->id('invIssueDetailID');
            $table->unsignedBigInteger('invIssueID');
            $table->unsignedBigInteger('medicineID');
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

        Schema::create('inv_transaction_master', function (Blueprint $table) {
            $table->id('invTransactionID');
            $table->date('transactionDate')->nullable();
            $table->unsignedBigInteger('medicineID');
            $table->unsignedBigInteger('invPurchaseID')->default(0);
            $table->unsignedBigInteger('invIssueID')->default(0);
            $table->unsignedBigInteger('centerID');
            // 1 = issue out to a center, 0 = return back (the legacy issueReturnFlag).
            $table->tinyInteger('issueReturnFlag')->default(1);
            $table->integer('quantity')->default(0);
            $table->tinyInteger('status')->default(1);
            $table->unsignedInteger('version')->default(1);
            $table->unsignedBigInteger('createdUser')->nullable();
            $table->dateTime('createdDateTime')->nullable();
            $table->unsignedBigInteger('modifiedUser')->nullable();
            $table->dateTime('modifiedDateTime')->nullable();

            $table->index(['medicineID', 'centerID']);
            $table->index('invPurchaseID');
            $table->index('invIssueID');
            $table->index('transactionDate');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('inv_transaction_master');
        Schema::dropIfExists('inv_issuetocenter_detail');
        Schema::dropIfExists('inv_issuetocenter_header');
        Schema::dropIfExists('inv_requestfromcenter_detail');
        Schema::dropIfExists('inv_requestfromcenter_header');
        Schema::dropIfExists('inv_purchase_detail');
        Schema::dropIfExists('inv_purchase_header');

        Schema::table('item_master', function (Blueprint $table) {
            $table->dropColumn(['showFirstInList', 'showByDefault']);
        });
    }
};
