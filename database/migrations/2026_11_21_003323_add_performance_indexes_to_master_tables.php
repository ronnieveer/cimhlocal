<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Master tables that are heavily filtered/searched by the CimhDataTable.
     * Each entry: table name => searchable name column (or null).
     */
    private array $tables = [
        'agency_master' => 'agencyName',
        'bank_master' => 'bankName',
        'bloodgroup_master' => 'bloodGroupName',
        'center_master' => 'centerName',
        'city_master' => 'cityName',
        'company_master' => null,
        'contacttype_master' => 'contactType',
        'country_master' => 'countryName',
        'department_master' => 'departmentName',
        'designation_master' => 'designationName',
        'doctor_master' => 'doctorName',
        'doctype_master' => 'docTypeName',
        'educationtype_master' => 'educationTypeName',
        'grade_master' => 'gradeName',
        'item_master' => 'itemName',
        'itemcategory_master' => 'itemCategoryName',
        'leavetype_master' => 'leaveTypeName',
        'location_master' => 'locationName',
        'medicine_master' => 'medicineName',
        'medicinetype_master' => 'medicineTypeName',
        'medicine_category_master' => 'medicineCategoryName',
        'referenceby_master' => 'referenceByName',
        'relation_master' => 'relationName',
        'salary_master' => null,
        'state_master' => 'stateName',
        'supplier_master' => 'SupplierName',
        'titleprefix_master' => 'titleName',
        'vehicle_master' => 'vehicleNumber',
        'voucher_particular_master' => 'voucherParticularName',
        'voucher_type_master' => 'voucherTypeName',
        'patientexpenses_master' => 'expensesName',
    ];

    public function up(): void
    {
        foreach ($this->tables as $table => $nameColumn) {
            if (! Schema::hasTable($table)) {
                continue;
            }

            Schema::table($table, function (Blueprint $t) use ($table, $nameColumn) {
                if (Schema::hasColumn($table, 'status') && ! $this->hasIndex($table, 'status')) {
                    $t->index('status');
                }

                if (Schema::hasColumn($table, 'modifiedUser') && ! $this->hasIndex($table, 'modifiedUser')) {
                    $t->index('modifiedUser');
                }

                if ($nameColumn && Schema::hasColumn($table, $nameColumn) && ! $this->hasIndex($table, $nameColumn)) {
                    $t->index($nameColumn);
                }
            });
        }
    }

    public function down(): void
    {
        foreach ($this->tables as $table => $nameColumn) {
            if (! Schema::hasTable($table)) {
                continue;
            }

            Schema::table($table, function (Blueprint $t) use ($table, $nameColumn) {
                if (Schema::hasColumn($table, 'status')) {
                    $t->dropIndex(['status']);
                }

                if (Schema::hasColumn($table, 'modifiedUser')) {
                    $t->dropIndex(['modifiedUser']);
                }

                if ($nameColumn && Schema::hasColumn($table, $nameColumn)) {
                    $t->dropIndex([$nameColumn]);
                }
            });
        }
    }

    private function hasIndex(string $table, string $column): bool
    {
        $indexes = Schema::getIndexes($table);

        foreach ($indexes as $index) {
            if (in_array($column, $index['columns'] ?? [], true) && count($index['columns'] ?? []) === 1) {
                return true;
            }
        }

        return false;
    }
};
