<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('patient_receipt_type_master')) {
            Schema::rename('patient_receipt_type_master', 'patient_receipt_amount_bifurcation_type_master');
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('patient_receipt_amount_bifurcation_type_master')) {
            Schema::rename('patient_receipt_amount_bifurcation_type_master', 'patient_receipt_type_master');
        }
    }
};
