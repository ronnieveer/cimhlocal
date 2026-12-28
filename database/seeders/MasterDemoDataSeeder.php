<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Demo/reference master data for local/demo environments.
 * Idempotent: uses updateOrInsert and skips missing tables/columns.
 * Does NOT run automatically; call via DemoDataSeeder.
 */
class MasterDemoDataSeeder extends Seeder
{
    use WithoutModelEvents;

    public function run(): void
    {
        $this->seedAll();
    }

    /** @return array<string,int> */
    public function seedAll(?array $onlyTables = null): array
    {
        $now = now();
        $results = [];
        foreach ($this->tableRows() as $table => $config) {
            if ($onlyTables !== null && ! in_array($table, $onlyTables, true)) {
                continue;
            }
            $results[$table] = $this->upsert($table, $config['key'], $config['rows'], $now);
        }

        return $results;
    }

    /** @return array<string,string> */
    public function tableHandlers(): array
    {
        $handlers = [];
        foreach (array_keys($this->tableRows()) as $table) {
            $handlers[$table] = $table;
        }

        return $handlers;
    }

    /** @return array<string, array{key:string, rows:array<int,array<string,mixed>>}> */
    public function tableRows(): array
    {
        $today = now()->toDateString();

        return [
            'state_master' => ['key' => 'stateID', 'rows' => [
                ['stateID' => 1, 'stateName' => 'Maharashtra', 'status' => 1, 'version' => 1],
                ['stateID' => 2, 'stateName' => 'Goa', 'status' => 1, 'version' => 1],
                ['stateID' => 3, 'stateName' => 'Kerala', 'status' => 1, 'version' => 1],
            ]],
            'city_master' => ['key' => 'cityID', 'rows' => [
                ['cityID' => 1, 'cityName' => 'Pune', 'status' => 1, 'version' => 1],
                ['cityID' => 2, 'cityName' => 'Thivim', 'status' => 1, 'version' => 1],
                ['cityID' => 3, 'cityName' => 'Kochi', 'status' => 1, 'version' => 1],
            ]],
            'location_master' => ['key' => 'locationID', 'rows' => [
                ['locationID' => 1, 'locationName' => 'Kondhwa', 'stateID' => 1, 'status' => 1, 'version' => 1],
                ['locationID' => 2, 'locationName' => 'Katraj', 'stateID' => 1, 'status' => 1, 'version' => 1],
                ['locationID' => 3, 'locationName' => 'Warje', 'stateID' => 1, 'status' => 1, 'version' => 1],
            ]],
            'department_master' => ['key' => 'departmentID', 'rows' => [
                ['departmentID' => 1, 'departmentName' => 'Administration', 'status' => 1, 'version' => 1],
                ['departmentID' => 2, 'departmentName' => 'Nursing', 'status' => 1, 'version' => 1],
                ['departmentID' => 3, 'departmentName' => 'Housekeeping', 'status' => 1, 'version' => 1],
                ['departmentID' => 4, 'departmentName' => 'Accounts', 'status' => 1, 'version' => 1],
                ['departmentID' => 5, 'departmentName' => 'Medical', 'status' => 1, 'version' => 1],
            ]],
            'designation_master' => ['key' => 'designationID', 'rows' => [
                ['designationID' => 1, 'designationName' => 'Manager', 'departmentID' => 1, 'status' => 1, 'version' => 1],
                ['designationID' => 2, 'designationName' => 'Staff Nurse', 'departmentID' => 2, 'status' => 1, 'version' => 1],
                ['designationID' => 3, 'designationName' => 'Accountant', 'departmentID' => 4, 'status' => 1, 'version' => 1],
                ['designationID' => 4, 'designationName' => 'Attendant', 'departmentID' => 3, 'status' => 1, 'version' => 1],
                ['designationID' => 9, 'designationName' => 'Doctor', 'departmentID' => 5, 'status' => 1, 'version' => 1],
            ]],
            'relation_master' => ['key' => 'relationID', 'rows' => [
                ['relationID' => 1, 'relationName' => 'Father', 'status' => 1, 'version' => 1],
                ['relationID' => 2, 'relationName' => 'Mother', 'status' => 1, 'version' => 1],
                ['relationID' => 3, 'relationName' => 'Spouse', 'status' => 1, 'version' => 1],
                ['relationID' => 4, 'relationName' => 'Son', 'status' => 1, 'version' => 1],
                ['relationID' => 5, 'relationName' => 'Daughter', 'status' => 1, 'version' => 1],
                ['relationID' => 20, 'relationName' => 'Guardian', 'status' => 1, 'version' => 1],
                ['relationID' => 34, 'relationName' => 'Sibling', 'status' => 1, 'version' => 1],
            ]],
            'educationtype_master' => ['key' => 'educationTypeID', 'rows' => [
                ['educationTypeID' => 1, 'educationTypeName' => 'Primary', 'status' => 1],
                ['educationTypeID' => 2, 'educationTypeName' => 'Secondary', 'status' => 1],
                ['educationTypeID' => 3, 'educationTypeName' => 'Graduate', 'status' => 1],
                ['educationTypeID' => 4, 'educationTypeName' => 'Post Graduate', 'status' => 1],
                ['educationTypeID' => 5, 'educationTypeName' => 'Professional', 'status' => 1],
            ]],
            'doctype_master' => ['key' => 'docTypeID', 'rows' => [
                ['docTypeID' => 1, 'docTypeName' => 'Aadhaar Card', 'status' => 1],
                ['docTypeID' => 2, 'docTypeName' => 'PAN Card', 'status' => 1],
                ['docTypeID' => 3, 'docTypeName' => 'Photo', 'status' => 1],
                ['docTypeID' => 4, 'docTypeName' => 'Address Proof', 'status' => 1],
            ]],
            'bloodgroup_master' => ['key' => 'bloodGroupID', 'rows' => [
                ['bloodGroupID' => 1, 'bloodGroupName' => 'A+', 'status' => 1], ['bloodGroupID' => 2, 'bloodGroupName' => 'A-', 'status' => 1],
                ['bloodGroupID' => 3, 'bloodGroupName' => 'B+', 'status' => 1], ['bloodGroupID' => 4, 'bloodGroupName' => 'B-', 'status' => 1],
                ['bloodGroupID' => 5, 'bloodGroupName' => 'AB+', 'status' => 1], ['bloodGroupID' => 6, 'bloodGroupName' => 'AB-', 'status' => 1],
                ['bloodGroupID' => 7, 'bloodGroupName' => 'O+', 'status' => 1], ['bloodGroupID' => 8, 'bloodGroupName' => 'O-', 'status' => 1],
            ]],
            'titleprefix_master' => ['key' => 'titleID', 'rows' => [
                ['titleID' => 1, 'titleName' => 'Mr.', 'status' => 1], ['titleID' => 2, 'titleName' => 'Mrs.', 'status' => 1], ['titleID' => 3, 'titleName' => 'Ms.', 'status' => 1], ['titleID' => 4, 'titleName' => 'Dr.', 'status' => 1],
            ]],
            'bank_master' => ['key' => 'bankID', 'rows' => [
                ['bankID' => 1, 'bankName' => 'HDFC Bank', 'status' => 1, 'version' => 1], ['bankID' => 2, 'bankName' => 'State Bank of India', 'status' => 1, 'version' => 1],
                ['bankID' => 3, 'bankName' => 'ICICI Bank', 'status' => 1, 'version' => 1], ['bankID' => 4, 'bankName' => 'Union Bank of India', 'status' => 1, 'version' => 1],
            ]],
            'doctor_master' => ['key' => 'doctorID', 'rows' => [
                ['doctorID' => 1, 'doctorName' => 'Dr. Demo Physician', 'status' => 1, 'version' => 1], ['doctorID' => 2, 'doctorName' => 'Dr. Demo Psychiatrist', 'status' => 1, 'version' => 1],
            ]],
            'itemcategory_master' => ['key' => 'itemCategoryID', 'rows' => [
                ['itemCategoryID' => 1, 'itemCategoryName' => 'General', 'status' => 1, 'version' => 1], ['itemCategoryID' => 2, 'itemCategoryName' => 'Medical Supplies', 'status' => 1, 'version' => 1],
            ]],
            'vehicle_master' => ['key' => 'vehicleID', 'rows' => [
                ['vehicleID' => 1, 'centerID' => 1, 'vehicleNumber' => 'MH12-DEMO-0001', 'status' => 1, 'version' => 1],
            ]],
            'medicinetype_master' => ['key' => 'medicineTypeID', 'rows' => [
                ['medicineTypeID' => 1, 'medicineTypeName' => 'Tablet', 'status' => 1, 'version' => 1], ['medicineTypeID' => 2, 'medicineTypeName' => 'Syrup', 'status' => 1, 'version' => 1], ['medicineTypeID' => 3, 'medicineTypeName' => 'Injection', 'status' => 1, 'version' => 1],
            ]],
            'referenceby_master' => ['key' => 'referenceByID', 'rows' => [
                ['referenceByID' => 1, 'referenceByName' => 'Self', 'status' => 1, 'version' => 1], ['referenceByID' => 2, 'referenceByName' => 'Doctor Referral', 'status' => 1, 'version' => 1],
            ]],
            'company_master' => ['key' => 'companyID', 'rows' => [
                ['companyID' => 1, 'companyFullName' => 'Chaitanya Institute for Mental Health', 'companyShortName' => 'CIMH', 'companyAddress' => 'Pune, Maharashtra', 'city' => 'Pune', 'status' => 1, 'version' => 1],
            ]],
            'grade_master' => ['key' => 'gradeID', 'rows' => [
                ['gradeID' => 1, 'gradeName' => 'Grade A', 'status' => 1, 'version' => 1], ['gradeID' => 2, 'gradeName' => 'Grade B', 'status' => 1, 'version' => 1], ['gradeID' => 3, 'gradeName' => 'Grade C', 'status' => 1, 'version' => 1],
            ]],
            'leavetype_master' => ['key' => 'leaveTypeID', 'rows' => [
                ['leaveTypeID' => 1, 'leaveTypeName' => 'Casual Leave', 'status' => 1, 'version' => 1], ['leaveTypeID' => 2, 'leaveTypeName' => 'Sick Leave', 'status' => 1, 'version' => 1],
            ]],
            'item_master' => ['key' => 'itemID', 'rows' => [
                ['itemID' => 1, 'itemCategoryID' => 1, 'itemName' => 'Demo Item', 'quantity' => 10, 'rate' => 100.00, 'status' => 1, 'version' => 1],
            ]],
            'supplier_master' => ['key' => 'SupplierID', 'rows' => [
                ['SupplierID' => 1, 'SupplierName' => 'Demo Supplier', 'SupplierAddress' => 'Pune', 'City' => 'Pune', 'ContactPersonName' => 'Supplier Contact', 'status' => 1, 'version' => 1],
            ]],
            'voucher_particular_master' => ['key' => 'voucherParticularID', 'rows' => [
                ['voucherParticularID' => 1, 'voucherParticularName' => 'General Expense', 'status' => 1, 'version' => 1], ['voucherParticularID' => 2, 'voucherParticularName' => 'Salary Advance', 'status' => 1, 'version' => 1],
            ]],
            'medicine_category_master' => ['key' => 'medicineCategoryID', 'rows' => [
                ['medicineCategoryID' => 1, 'medicineCategoryName' => 'General Medicine', 'status' => 1, 'version' => 1],
            ]],
            'contacttype_master' => ['key' => 'contactTypeID', 'rows' => [
                ['contactTypeID' => 1, 'contactType' => 'Mobile', 'status' => 1, 'version' => 1], ['contactTypeID' => 2, 'contactType' => 'Phone', 'status' => 1, 'version' => 1],
            ]],
            'agency_master' => ['key' => 'agencyID', 'rows' => [
                ['agencyID' => 1, 'agencyName' => 'Demo Agency', 'agencyAddress' => 'Pune', 'city' => 'Pune', 'pincode' => 411001, 'contactPersonName' => 'Agency Contact', 'contactPersonPhone1' => '9999999999', 'status' => 1, 'version' => 1],
            ]],
            'monthwise_holiday_master' => ['key' => 'holidayID', 'rows' => [
                ['holidayID' => 1, 'occationName' => 'Republic Day', 'date' => date('Y').'-01-26', 'remark' => 'National holiday', 'status' => 1, 'version' => 1],
            ]],
            'dct_reference_list' => ['key' => 'dctReferenceListID', 'rows' => [
                ['dctReferenceListID' => 1, 'doctorID' => 1, 'srno' => 1, 'amount' => 0, 'status' => 1, 'version' => 1],
            ]],
            'medicine_master' => ['key' => 'medicineMasterID', 'rows' => [
                ['medicineMasterID' => 1, 'medicineCategoryID' => 1, 'medicineTypeID' => 1, 'medicineName' => 'Demo Tablet', 'medicineVolume' => '500mg', 'medicinePackage' => 'Strip', 'medicineQty' => 10, 'medicineRate' => 10.00, 'status' => 1, 'version' => 1],
            ]],
            'patient_expenses_master' => ['key' => 'patientExpensesID', 'rows' => [
                ['patientExpensesID' => 1, 'expensesName' => 'Miscellaneous', 'status' => 1, 'version' => 1],
            ]],
            'ward_master' => ['key' => 'wardID', 'rows' => [
                ['wardID' => 1, 'wardName' => 'General Ward', 'status' => 1, 'version' => 1],
            ]],
            'patient_accomodationtype_master' => ['key' => 'accomodationTypeID', 'rows' => [
                ['accomodationTypeID' => 1, 'accomodationTypeName' => 'General', 'status' => 1, 'version' => 1],
            ]],
            'patient_receipt_type_master' => ['key' => 'receiptTypeID', 'rows' => [
                ['receiptTypeID' => 1, 'receiptTypeName' => 'Admission Fee', 'status' => 1, 'version' => 1],
            ]],
            'receipt_payment_mode_master' => ['key' => 'paymentModeID', 'rows' => [
                ['paymentModeID' => 1, 'paymentModeName' => 'Cash', 'status' => 1, 'version' => 1], ['paymentModeID' => 2, 'paymentModeName' => 'UPI', 'status' => 1, 'version' => 1], ['paymentModeID' => 3, 'paymentModeName' => 'Bank Transfer', 'status' => 1, 'version' => 1],
            ]],
            'jvtype_master' => ['key' => 'jvTypeID', 'rows' => [
                ['jvTypeID' => 1, 'jvTypeName' => 'General', 'status' => 1, 'version' => 1],
            ]],
            'voucher_type_master' => ['key' => 'voucherTypeID', 'rows' => [
                ['voucherTypeID' => 1, 'voucherTypeName' => 'Payment', 'status' => 1, 'version' => 1], ['voucherTypeID' => 2, 'voucherTypeName' => 'Receipt', 'status' => 1, 'version' => 1],
            ]],
            'account_master' => ['key' => 'accountMasterID', 'rows' => [
                ['accountMasterID' => 1, 'AccountCenterID' => 1, 'masterID' => 1, 'masterGrp' => 'GENERAL', 'status' => 1],
            ]],
            'salary_master' => ['key' => 'salaryMasterID', 'rows' => [
                ['salaryMasterID' => 1, 'gradeID' => 1, 'basicSalAmt' => 15000, 'DA' => 2000, 'CONV' => 1000, 'PF' => 1800, 'PT' => 200, 'totalSalAmt' => 16000, 'status' => 1, 'version' => 1],
                ['salaryMasterID' => 2, 'gradeID' => 2, 'basicSalAmt' => 12000, 'DA' => 1500, 'CONV' => 800, 'PF' => 1440, 'PT' => 200, 'totalSalAmt' => 12660, 'status' => 1, 'version' => 1],
                ['salaryMasterID' => 3, 'gradeID' => 3, 'basicSalAmt' => 20000, 'DA' => 3000, 'CONV' => 1500, 'PF' => 2400, 'PT' => 200, 'totalSalAmt' => 21900, 'status' => 1, 'version' => 1],
            ]],
        ];
    }

    /**
     * @param  array<int, array<string, mixed>>  $rows
     */
    private function upsert(string $table, string $key, array $rows, mixed $now): int
    {
        if (! Schema::hasTable($table)) {
            return 0;
        }
        $columns = Schema::getColumnListing($table);
        $affected = 0;
        foreach ($rows as $row) {
            $payload = [];
            foreach ($row as $column => $value) {
                if (in_array($column, $columns, true)) {
                    $payload[$column] = $value;
                }
            }
            if (! isset($payload[$key])) {
                continue;
            }
            if (in_array('createdDateTime', $columns, true) && ! isset($payload['createdDateTime'])) {
                $payload['createdDateTime'] = $now;
            }
            if (in_array('modifiedDateTime', $columns, true) && ! isset($payload['modifiedDateTime'])) {
                $payload['modifiedDateTime'] = $now;
            }
            if (in_array('created_at', $columns, true) && ! isset($payload['created_at'])) {
                $payload['created_at'] = $now;
            }
            if (in_array('updated_at', $columns, true) && ! isset($payload['updated_at'])) {
                $payload['updated_at'] = $now;
            }
            $identifier = [$key => $payload[$key]];
            $values = $payload;
            unset($values[$key]);
            if ($values === []) {
                DB::table($table)->insertOrIgnore($payload);
            } else {
                DB::table($table)->updateOrInsert($identifier, $values);
            }
            $affected++;
        }

        return $affected;
    }
}
