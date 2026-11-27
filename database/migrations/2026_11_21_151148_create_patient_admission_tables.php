<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('ward_master')) {
            Schema::create('ward_master', function (Blueprint $table) {
                $table->unsignedBigInteger('wardID')->autoIncrement()->primary();
                $table->string('wardName', 60);
                $table->tinyInteger('status')->default(1);
                $table->unsignedInteger('version')->default(1);
                $table->unsignedBigInteger('createdUser')->default(1);
                $table->dateTime('createdDateTime');
                $table->unsignedBigInteger('modifiedUser')->default(1);
                $table->dateTime('modifiedDateTime')->nullable();
            });
        }

        if (! Schema::hasTable('patient_accomodationtype_master')) {
            Schema::create('patient_accomodationtype_master', function (Blueprint $table) {
                $table->unsignedBigInteger('accomodationTypeID')->autoIncrement()->primary();
                $table->string('accomodationTypeName', 60);
                $table->tinyInteger('status')->default(1);
                $table->unsignedInteger('version')->default(1);
                $table->unsignedBigInteger('createdUser')->default(1);
                $table->dateTime('createdDateTime');
                $table->unsignedBigInteger('modifiedUser')->default(1);
                $table->dateTime('modifiedDateTime')->nullable();
            });
        }

        if (! Schema::hasTable('patient_admission')) {
            Schema::create('patient_admission', function (Blueprint $table) {
                $table->unsignedBigInteger('admissionID')->autoIncrement()->primary();
                $table->unsignedBigInteger('patientID');
                $table->unsignedBigInteger('centerID');
                $table->unsignedBigInteger('empID')->nullable();
                $table->unsignedBigInteger('referedBy')->nullable();
                $table->unsignedBigInteger('doctorID')->nullable();
                $table->decimal('referenceCharges', 10, 2)->default(0);
                $table->date('dateForDischarge')->nullable();
                $table->date('admissionDate');
                $table->date('dischargeDate')->nullable();
                $table->tinyInteger('admissionStatus')->default(1);
                $table->tinyInteger('status')->default(1);
                $table->unsignedInteger('version')->default(1);
                $table->unsignedBigInteger('createdUser')->default(1);
                $table->dateTime('createdDateTime');
                $table->unsignedBigInteger('modifiedUser')->default(1);
                $table->dateTime('modifiedDateTime')->nullable();
            });
        }

        if (! Schema::hasTable('patient_admission_movement')) {
            Schema::create('patient_admission_movement', function (Blueprint $table) {
                $table->unsignedBigInteger('movementID')->autoIncrement()->primary();
                $table->unsignedBigInteger('admissionID');
                $table->unsignedBigInteger('centerID');
                $table->unsignedBigInteger('wardID')->nullable();
                $table->unsignedBigInteger('accomodationTypeID')->nullable();
                $table->date('admissionMoveDate')->nullable();
                $table->decimal('monthlyFees', 10, 2)->default(0);
                $table->decimal('refundableDeposit', 10, 2)->default(0);
                $table->decimal('nursingCharges', 10, 2)->default(0);
                $table->decimal('admissionFees', 10, 2)->default(0);
                $table->decimal('discMonthlyFees', 10, 2)->default(0);
                $table->decimal('discRefundableDeposit', 10, 2)->default(0);
                $table->decimal('discNursingCharges', 10, 2)->default(0);
                $table->decimal('totalDiscount', 10, 2)->default(0);
                $table->decimal('totalFees', 10, 2)->default(0);
                $table->text('remarks')->nullable();
                $table->tinyInteger('status')->default(1);
                $table->unsignedInteger('version')->default(1);
                $table->unsignedBigInteger('createdUser')->default(1);
                $table->dateTime('createdDateTime');
                $table->unsignedBigInteger('modifiedUser')->default(1);
                $table->dateTime('modifiedDateTime')->nullable();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('patient_admission_movement');
        Schema::dropIfExists('patient_admission');
        Schema::dropIfExists('patient_accomodationtype_master');
        Schema::dropIfExists('ward_master');
    }
};
