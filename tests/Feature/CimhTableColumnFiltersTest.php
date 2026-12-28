<?php

namespace Tests\Feature;

use App\Models\EmpMaster;
use App\Models\EmpWorkDetail;
use App\Models\ItemCategoryMaster;
use App\Models\ItemMaster;
use App\Models\LeaveTypeMaster;
use App\Models\MonthwiseHolidayMaster;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

/**
 * Column-dependent filters are declared per master but executed through the
 * single CimhTableFilterFactory. These tests prove the shared behaviour is
 * actually applied (not just that existing endpoints still respond).
 */
class CimhTableColumnFiltersTest extends TestCase
{
    use RefreshDatabase;

    private function loginAsAdmin(): User
    {
        $role = Role::create([
            'userRoleName' => 'Filter Admin',
            'ISDefault' => 'Y',
            'status' => 1,
            'createdUser' => 1,
            'createdDateTime' => now(),
            'modifiedUser' => null,
            'modifiedDateTime' => null,
        ]);

        $admin = User::factory()->create([
            'name' => 'Filter Administrator',
            'email' => 'columnfilters@demo.com',
            'user_name' => 'columnfilters',
            'password' => Hash::make('admin@123'),
            'status' => 1,
            'role_id' => $role->userRoleID,
        ]);

        $this->postJson('/api/auth/login', [
            'login' => $admin->email,
            'password' => 'admin@123',
        ])->assertOk();

        return $admin;
    }

    private function names(array $response, string $key): array
    {
        return collect($response['data'])->pluck($key)->sort()->values()->all();
    }

    public function test_text_column_filters_support_the_excel_like_operators(): void
    {
        $this->loginAsAdmin();

        LeaveTypeMaster::create(['leaveTypeName' => 'Casual Leave']);
        LeaveTypeMaster::create(['leaveTypeName' => 'Sick Leave']);
        LeaveTypeMaster::create(['leaveTypeName' => 'Earned Leave']);

        $this->assertSame(
            ['Casual Leave', 'Earned Leave', 'Sick Leave'],
            $this->names($this->getJson('/api/leavetypes?leaveTypeName=Leave&leaveTypeNameOp=endsWith')->assertOk()->json(), 'leaveTypeName'),
        );

        $this->assertSame(
            ['Casual Leave'],
            $this->names($this->getJson('/api/leavetypes?leaveTypeName=Casual&leaveTypeNameOp=startsWith')->assertOk()->json(), 'leaveTypeName'),
        );

        $this->assertSame(
            ['Sick Leave'],
            $this->names($this->getJson('/api/leavetypes?leaveTypeName=Sick%20Leave&leaveTypeNameOp=equals')->assertOk()->json(), 'leaveTypeName'),
        );

        $this->assertSame(
            ['Casual Leave', 'Earned Leave'],
            $this->names($this->getJson('/api/leavetypes?leaveTypeName=Sick&leaveTypeNameOp=notContains')->assertOk()->json(), 'leaveTypeName'),
        );
    }

    public function test_numeric_column_filter_supports_between_and_one_sided_ranges(): void
    {
        $this->loginAsAdmin();

        $category = ItemCategoryMaster::create(['itemCategoryName' => 'Consumables']);

        ItemMaster::create(['itemName' => 'Pen', 'itemCategoryID' => $category->itemCategoryID, 'quantity' => 5, 'rate' => 10.50]);
        ItemMaster::create(['itemName' => 'Book', 'itemCategoryID' => $category->itemCategoryID, 'quantity' => 20, 'rate' => 99.75]);
        ItemMaster::create(['itemName' => 'Desk', 'itemCategoryID' => $category->itemCategoryID, 'quantity' => 100, 'rate' => 150]);

        $between = $this->getJson('/api/items?quantity=10&quantityOp=between&quantityTo=50')->assertOk()->json();
        $this->assertSame(['Book'], $this->names($between, 'itemName'));

        $above = $this->getJson('/api/items?quantity=50&quantityOp=greaterThan')->assertOk()->json();
        $this->assertSame(['Desk'], $this->names($above, 'itemName'));

        // Decimal rates must not be truncated to integers by the shared factory.
        $rate = $this->getJson('/api/items?rate=99.75&rateOp=equals')->assertOk()->json();
        $this->assertSame(['Book'], $this->names($rate, 'itemName'));
    }

    public function test_exact_and_multi_select_filters_can_be_combined(): void
    {
        $admin = $this->loginAsAdmin();

        $categoryA = ItemCategoryMaster::create(['itemCategoryName' => 'Category A']);
        $categoryB = ItemCategoryMaster::create(['itemCategoryName' => 'Category B']);

        ItemMaster::create(['itemName' => 'Alpha', 'itemCategoryID' => $categoryA->itemCategoryID, 'quantity' => 1, 'modifiedUser' => $admin->id]);
        ItemMaster::create(['itemName' => 'Beta', 'itemCategoryID' => $categoryB->itemCategoryID, 'quantity' => 2, 'modifiedUser' => $admin->id]);

        $response = $this->getJson(sprintf(
            '/api/items?itemCategoryID=%d&modifiedUser[]=%d',
            $categoryA->itemCategoryID,
            $admin->id,
        ))->assertOk()->json();

        $this->assertSame(['Alpha'], $this->names($response, 'itemName'));
    }

    public function test_date_range_filter_uses_the_configured_from_and_to_params(): void
    {
        $this->loginAsAdmin();

        MonthwiseHolidayMaster::create(['occationName' => 'New Year', 'date' => '2026-01-01']);
        MonthwiseHolidayMaster::create(['occationName' => 'Republic Day', 'date' => '2026-01-26']);
        MonthwiseHolidayMaster::create(['occationName' => 'Independence Day', 'date' => '2026-08-15']);

        $response = $this->getJson('/api/holidays?dateFrom=2026-01-01&dateTo=2026-01-31')->assertOk()->json();

        $this->assertSame(
            ['New Year', 'Republic Day'],
            $this->names($response, 'occationName'),
        );
    }

    public function test_employee_column_filters_support_name_work_details_and_multiple_conditions(): void
    {
        $this->loginAsAdmin();

        $rahul = EmpMaster::create([
            'empCode' => 'E1001',
            'empFirstName' => 'Rahul',
            'empLastName' => 'Sharma',
            'empFatherName' => 'Sunil',
            'gender' => 1,
            'marritalStatus' => 1,
            'dateOfBirth' => '1990-01-01',
            'bloodGroup' => 1,
            'residentType' => 1,
            'agencyemp' => 0,
            'status' => 1,
            'createdUser' => 1,
            'createdDateTime' => now(),
            'modifiedUser' => 1,
            'modifiedDateTime' => now(),
        ]);

        $priya = EmpMaster::create([
            'empCode' => 'E1002',
            'empFirstName' => 'Priya',
            'empLastName' => 'Nair',
            'empFatherName' => 'Rajan',
            'gender' => 2,
            'marritalStatus' => 1,
            'dateOfBirth' => '1992-05-10',
            'bloodGroup' => 1,
            'residentType' => 1,
            'agencyemp' => 0,
            'status' => 1,
            'createdUser' => 1,
            'createdDateTime' => now(),
            'modifiedUser' => 1,
            'modifiedDateTime' => now(),
        ]);

        EmpWorkDetail::create(['empID' => $rahul->empID, 'centerID' => 10, 'joiningDate' => '2024-01-15', 'status' => 1]);
        EmpWorkDetail::create(['empID' => $priya->empID, 'centerID' => 11, 'joiningDate' => '2025-06-01', 'status' => 1]);

        $byFirstName = $this->getJson('/api/salary-emp-details?employee=Rahul&employeeOp=contains')->assertOk()->json();
        $this->assertSame([$rahul->empID], collect($byFirstName['data'])->pluck('empID')->all());

        $byLastName = $this->getJson('/api/salary-emp-details?employee=Nair&employeeOp=contains')->assertOk()->json();
        $this->assertSame([$priya->empID], collect($byLastName['data'])->pluck('empID')->all());

        $byCode = $this->getJson('/api/salary-emp-details?employee=E1001&employeeOp=equals')->assertOk()->json();
        $this->assertSame([$rahul->empID], collect($byCode['data'])->pluck('empID')->all());

        $twoEmployeeFilters = $this->getJson('/api/salary-emp-details?employee[]=a&employeeOp[]=contains&employee[]=i&employeeOp[]=contains')->assertOk()->json();
        $this->assertSame([$priya->empID], collect($twoEmployeeFilters['data'])->pluck('empID')->all());

        $byCenter = $this->getJson('/api/salary-emp-details?centerID[]=10')->assertOk()->json();
        $this->assertSame([$rahul->empID], collect($byCenter['data'])->pluck('empID')->all());

        $byJoiningDate = $this->getJson('/api/salary-emp-details?joiningDateFrom=2025-01-01&joiningDateTo=2025-12-31')->assertOk()->json();
        $this->assertSame([$priya->empID], collect($byJoiningDate['data'])->pluck('empID')->all());
    }
}
