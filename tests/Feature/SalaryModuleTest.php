<?php

namespace Tests\Feature;

use App\Models\Center;
use App\Models\EmpAttendance;
use App\Models\EmpExtraWork;
use App\Models\EmpMaster;
use App\Models\EmpOtherDeduction;
use App\Models\EmpSalary;
use App\Models\EmpSalaryRemark;
use App\Models\EmpSeperation;
use App\Models\GradeMaster;
use App\Models\LeaveApplicationDetail;
use App\Models\LeaveTypeMaster;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class SalaryModuleTest extends TestCase
{
    use RefreshDatabase;

    private function adminUser(): User
    {
        $role = Role::create([
            'userRoleName' => 'Super Admin',
            'ISDefault' => 'Y',
            'status' => 1,
            'createdUser' => 1,
            'createdDateTime' => now(),
            'modifiedUser' => null,
            'modifiedDateTime' => null,
        ]);

        return User::factory()->create([
            'name' => 'Administrator',
            'email' => 'salarymoduleadmin@demo.com',
            'user_name' => 'salarymoduleadmin',
            'password' => Hash::make('admin@123'),
            'status' => 1,
            'role_id' => $role->userRoleID,
        ]);
    }

    private function restrictedUser(): User
    {
        return User::factory()->create([
            'name' => 'Restricted',
            'email' => 'salarymodulerestricted@demo.com',
            'user_name' => 'salarymodulerestricted',
            'password' => Hash::make('admin@123'),
            'status' => 1,
            'role_id' => null,
        ]);
    }

    private function login(User $user): void
    {
        $this->postJson('/api/auth/login', [
            'login' => $user->email,
            'password' => 'admin@123',
        ])->assertOk();
    }

    private function employee(): EmpMaster
    {
        return EmpMaster::create([
            'empCode' => 'E001',
            'empFirstName' => 'Rahul',
            'empLastName' => 'Sharma',
            'empFatherName' => 'Sunil',
            'gender' => 'M',
            'marritalStatus' => 0,
            'dateOfBirth' => '1990-01-01',
            'bloodGroup' => 'O+',
            'residentType' => 1,
            'agencyemp' => 0,
            'status' => 1,
            'createdUser' => 1,
            'createdDateTime' => now(),
            'modifiedUser' => 1,
            'modifiedDateTime' => now(),
        ]);
    }

    private function grade(): GradeMaster
    {
        return GradeMaster::create([
            'gradeName' => 'Grade A',
            'status' => 1,
            'createdUser' => 1,
            'createdDateTime' => now(),
            'modifiedUser' => 1,
            'modifiedDateTime' => now(),
        ]);
    }

    private function center(): Center
    {
        return Center::create([
            'centerName' => 'Main Center',
            'status' => 1,
            'createdUser' => 1,
            'createdDateTime' => now(),
            'modifiedUser' => 1,
            'modifiedDateTime' => now(),
        ]);
    }

    private function leaveType(): LeaveTypeMaster
    {
        return LeaveTypeMaster::create([
            'leaveTypeName' => 'Casual Leave',
            'status' => 1,
            'createdUser' => 1,
            'createdDateTime' => now(),
            'modifiedUser' => 1,
            'modifiedDateTime' => now(),
        ]);
    }

    public function test_salary_module_requires_authentication(): void
    {
        $this->getJson('/api/salary-extra-works')->assertStatus(401);
        $this->getJson('/api/salary-separations')->assertStatus(401);
        $this->getJson('/api/salary-leave-applications')->assertStatus(401);
        $this->getJson('/api/salary-emp-salaries')->assertStatus(401);
        $this->getJson('/api/salary-emp-attendances')->assertStatus(401);
        $this->getJson('/api/salary-other-deductions')->assertStatus(401);
        $this->getJson('/api/salary-salary-remarks')->assertStatus(401);
    }

    public function test_user_without_permission_is_rejected(): void
    {
        $restricted = $this->restrictedUser();
        $this->login($restricted);

        $this->getJson('/api/salary-extra-works')->assertStatus(403);
        $this->postJson('/api/salary-extra-works', ['empid' => 1])->assertStatus(403);
        $this->getJson('/api/salary-extra-works/dependencies')->assertStatus(403);
        $this->getJson('/api/salary-separations')->assertStatus(403);
        $this->getJson('/api/salary-leave-applications')->assertStatus(403);
        $this->getJson('/api/salary-emp-salaries')->assertStatus(403);
        $this->getJson('/api/salary-emp-attendances')->assertStatus(403);
        $this->getJson('/api/salary-other-deductions')->assertStatus(403);
        $this->getJson('/api/salary-salary-remarks')->assertStatus(403);
    }

    public function test_extra_work_dependencies_returns_employees_and_centers(): void
    {
        $admin = $this->adminUser();
        $employee = $this->employee();
        $center = $this->center();
        $this->login($admin);

        $payload = $this->getJson('/api/salary-extra-works/dependencies')->assertOk()->json();

        $this->assertTrue(collect($payload['employees'])->contains('empID', $employee->empID));

        $this->assertTrue(collect($payload['centers'])->contains('centerID', $center->centerID));
    }

    public function test_full_crud_lifecycle_for_extra_work(): void
    {
        $admin = $this->adminUser();
        $employee = $this->employee();
        $center = $this->center();
        $this->login($admin);

        $list = $this->getJson('/api/salary-extra-works')
            ->assertOk()
            ->assertJsonStructure(['data', 'meta' => ['mode', 'total', 'has_more', 'next_cursor', 'query_id']])
            ->json();

        $this->assertSame('local', $list['meta']['mode']);

        $created = $this->postJson('/api/salary-extra-works', [
            'empid' => $employee->empID,
            'centerid' => $center->centerID,
            'month' => 4,
            'year' => 2026,
            'grosssal' => 14500,
            'extraworkdays' => 2,
            'extraworkamount' => 800,
            'remarks' => 'Weekend duty',
            'status' => 1,
        ])->assertStatus(201)
            ->assertJsonPath('extraWork.empid', $employee->empID)
            ->assertJsonPath('extraWork.extraworkamount', '800.00')
            ->assertJsonPath('extraWork.createdUser', $admin->id)
            ->json('extraWork');

        $this->assertSame(1, $created['version']);

        $badMonth = $this->postJson('/api/salary-extra-works', [
            'empid' => $employee->empID,
            'centerid' => $center->centerID,
            'month' => 13,
            'year' => 2026,
        ])->assertStatus(422)->json();

        $this->assertArrayHasKey('month', $badMonth['errors']);

        $missingEmployee = $this->postJson('/api/salary-extra-works', [
            'centerid' => $center->centerID,
            'month' => 4,
            'year' => 2026,
        ])->assertStatus(422)->json();

        $this->assertArrayHasKey('empid', $missingEmployee['errors']);

        $this->getJson('/api/salary-extra-works/'.$created['empextraworkid'])->assertOk();

        $updated = $this->putJson('/api/salary-extra-works/'.$created['empextraworkid'], [
            'empid' => $employee->empID,
            'centerid' => $center->centerID,
            'month' => 4,
            'year' => 2026,
            'grosssal' => 14500,
            'extraworkdays' => 3,
            'extraworkamount' => 1200,
            'remarks' => 'Weekend duty',
            'status' => 1,
            'version' => $created['version'],
        ])->assertOk()
            ->assertJsonPath('extraWork.extraworkdays', '3.00')
            ->assertJsonPath('extraWork.version', 2)
            ->json('extraWork');

        $this->assertSame(2, $updated['version']);

        $stale = $this->putJson('/api/salary-extra-works/'.$created['empextraworkid'], [
            'empid' => $employee->empID,
            'centerid' => $center->centerID,
            'month' => 4,
            'year' => 2026,
            'grosssal' => 14500,
            'extraworkdays' => 9,
            'extraworkamount' => 3600,
            'status' => 1,
            'version' => $created['version'],
        ])->assertStatus(409)
            ->assertJsonPath('extraWork.extraworkdays', '3.00');

        $this->deleteJson('/api/salary-extra-works/'.$created['empextraworkid'])->assertOk();

        $this->assertDatabaseHas('emp_extra_work_details', [
            'empextraworkid' => $created['empextraworkid'],
            'status' => EmpExtraWork::STATUS_INACTIVE,
        ]);

        $this->assertDatabaseHas('activity_logs', [
            'module' => 'EMP_EXTRA_WORK',
            'action' => 'CREATE',
            'entity_id' => $created['empextraworkid'],
        ]);
        $this->assertDatabaseHas('activity_logs', [
            'module' => 'EMP_EXTRA_WORK',
            'action' => 'UPDATE',
            'entity_id' => $created['empextraworkid'],
        ]);
        $this->assertDatabaseHas('activity_logs', [
            'module' => 'EMP_EXTRA_WORK',
            'action' => 'DELETE',
            'entity_id' => $created['empextraworkid'],
        ]);
    }

    public function test_full_crud_lifecycle_for_emp_salary(): void
    {
        $admin = $this->adminUser();
        $employee = $this->employee();
        $grade = $this->grade();
        $this->login($admin);

        $payload = $this->getJson('/api/salary-emp-salaries/dependencies')->assertOk()->json();
        $this->assertTrue(collect($payload['employees'])->contains('empID', $employee->empID));
        $this->assertTrue(collect($payload['grades'])->contains('gradeID', $grade->gradeID));

        $created = $this->postJson('/api/salary-emp-salaries', [
            'empID' => $employee->empID,
            'gradeID' => $grade->gradeID,
            'basicSalAmt' => 6000,
            'DA' => 2000,
            'CONV' => 500,
            'PF' => 1,
            'PT' => 0,
            'ESI' => 0,
            'cut25' => 0,
            'LWF' => 0,
            'salaryMode' => 0,
            'status' => 1,
        ])->assertStatus(201)
            ->assertJsonPath('empSalary.empID', $employee->empID)
            ->assertJsonPath('empSalary.totalSalAmt', '8500.00')
            ->assertJsonPath('empSalary.createdUser', $admin->id)
            ->json('empSalary');

        $this->assertSame(1, $created['version']);

        $this->assertDatabaseHas('emp_salary_master', [
            'empSalMasterID' => $created['empSalMasterID'],
            'empID' => $employee->empID,
            'totalSalAmt' => '8500.00',
        ]);

        $badGrade = $this->postJson('/api/salary-emp-salaries', [
            'empID' => $employee->empID,
            'gradeID' => 99999,
            'basicSalAmt' => 6000,
        ])->assertStatus(422)->json();

        $this->assertArrayHasKey('gradeID', $badGrade['errors']);

        $updated = $this->putJson('/api/salary-emp-salaries/'.$created['empSalMasterID'], [
            'empID' => $employee->empID,
            'gradeID' => $grade->gradeID,
            'basicSalAmt' => 8600,
            'DA' => 2400,
            'CONV' => 0,
            'PF' => 0,
            'PT' => 1,
            'ESI' => 0,
            'cut25' => 0,
            'LWF' => 0,
            'salaryMode' => 0,
            'status' => 1,
            'version' => $created['version'],
        ])->assertOk()
            ->assertJsonPath('empSalary.totalSalAmt', '11000.00')
            ->assertJsonPath('empSalary.version', 2)
            ->json('empSalary');

        $this->assertSame(2, $updated['version']);

        $this->deleteJson('/api/salary-emp-salaries/'.$created['empSalMasterID'])->assertOk();

        $this->assertDatabaseHas('emp_salary_master', [
            'empSalMasterID' => $created['empSalMasterID'],
            'status' => EmpSalary::STATUS_INACTIVE,
        ]);
    }

    public function test_full_crud_lifecycle_for_separation(): void
    {
        $admin = $this->adminUser();
        $employee = $this->employee();
        $this->login($admin);

        $created = $this->postJson('/api/salary-separations', [
            'empID' => $employee->empID,
            'totalSalary' => 14500,
            'percentage' => 30,
            'amountCharged' => 4350,
            'isSettled' => 0,
            'remarks' => 'Resigned',
            'status' => 1,
        ])->assertStatus(201)
            ->assertJsonPath('separation.empID', $employee->empID)
            ->assertJsonPath('separation.amountCharged', '4350.00')
            ->json('separation');

        $this->assertSame(1, $created['version']);

        $badPercentage = $this->postJson('/api/salary-separations', [
            'empID' => $employee->empID,
            'totalSalary' => 14500,
            'percentage' => 150,
        ])->assertStatus(422)->json();

        $this->assertArrayHasKey('percentage', $badPercentage['errors']);

        $updated = $this->putJson('/api/salary-separations/'.$created['empSeperationID'], [
            'empID' => $employee->empID,
            'totalSalary' => 14500,
            'percentage' => 30,
            'amountCharged' => 4350,
            'isSettled' => 1,
            'remarks' => 'Resigned',
            'status' => 1,
            'version' => $created['version'],
        ])->assertOk()
            ->assertJsonPath('separation.isSettled', 1)
            ->assertJsonPath('separation.version', 2)
            ->json('separation');

        $this->assertSame(2, $updated['version']);

        $this->deleteJson('/api/salary-separations/'.$created['empSeperationID'])->assertOk();

        $this->assertDatabaseHas('emp_seperation_master', [
            'empSeperationID' => $created['empSeperationID'],
            'status' => EmpSeperation::STATUS_INACTIVE,
        ]);
    }

    public function test_full_crud_lifecycle_for_leave_details(): void
    {
        $admin = $this->adminUser();
        $employee = $this->employee();
        $leaveType = $this->leaveType();
        $this->login($admin);

        $payload = $this->getJson('/api/salary-leave-applications/dependencies')->assertOk()->json();
        $this->assertTrue(collect($payload['employees'])->contains('empID', $employee->empID));
        $this->assertTrue(collect($payload['leaveTypes'])->contains('leaveTypeID', $leaveType->leaveTypeID));

        $created = $this->postJson('/api/salary-leave-applications', [
            'empID' => $employee->empID,
            'leaveTypeID' => $leaveType->leaveTypeID,
            'fromDate' => '2026-04-01',
            'toDate' => '2026-04-03',
            'totalLeaves' => 3,
            'leaveDays' => 3,
            'pendingCL' => 9,
            'clGiven' => 3,
            'noOfDays' => 3,
            'remark' => 'Personal',
            'status' => 1,
        ])->assertStatus(201)
            ->assertJsonPath('leaveApplication.empID', $employee->empID)
            ->assertJsonPath('leaveApplication.leaveTypeID', $leaveType->leaveTypeID)
            ->json('leaveApplication');

        $this->assertSame(1, $created['version']);

        $invertedDates = $this->postJson('/api/salary-leave-applications', [
            'empID' => $employee->empID,
            'leaveTypeID' => $leaveType->leaveTypeID,
            'fromDate' => '2026-04-05',
            'toDate' => '2026-04-03',
        ])->assertStatus(422)->json();

        $this->assertArrayHasKey('toDate', $invertedDates['errors']);

        $updated = $this->putJson('/api/salary-leave-applications/'.$created['leaveAppID'], [
            'empID' => $employee->empID,
            'leaveTypeID' => $leaveType->leaveTypeID,
            'fromDate' => '2026-04-01',
            'toDate' => '2026-04-04',
            'totalLeaves' => 4,
            'leaveDays' => 4,
            'pendingCL' => 8,
            'clGiven' => 4,
            'noOfDays' => 4,
            'remark' => 'Personal',
            'status' => 1,
            'version' => $created['version'],
        ])->assertOk()
            ->assertJsonPath('leaveApplication.noOfDays', '4.0')
            ->assertJsonPath('leaveApplication.version', 2)
            ->json('leaveApplication');

        $this->assertSame(2, $updated['version']);

        $this->deleteJson('/api/salary-leave-applications/'.$created['leaveAppID'])->assertOk();

        $this->assertDatabaseHas('leave_application_details', [
            'leaveAppID' => $created['leaveAppID'],
            'status' => LeaveApplicationDetail::STATUS_INACTIVE,
        ]);
    }

    public function test_full_crud_lifecycle_for_attendance(): void
    {
        $admin = $this->adminUser();
        $employee = $this->employee();
        $this->login($admin);

        $created = $this->postJson('/api/salary-emp-attendances', [
            'empID' => $employee->empID,
            'fromDate' => '2026-04-15',
            'lateMarks' => 2,
            'remark' => 'Morning delay',
            'status' => 1,
        ])->assertStatus(201)
            ->assertJsonPath('attendance.empID', $employee->empID)
            ->assertJsonPath('attendance.lateMarks', 2)
            ->json('attendance');

        $this->assertSame(1, $created['version']);

        $missingDate = $this->postJson('/api/salary-emp-attendances', [
            'empID' => $employee->empID,
        ])->assertStatus(422)->json();

        $this->assertArrayHasKey('fromDate', $missingDate['errors']);

        $updated = $this->putJson('/api/salary-emp-attendances/'.$created['empAttendanceID'], [
            'empID' => $employee->empID,
            'fromDate' => '2026-04-15',
            'lateMarks' => 3,
            'remark' => 'Morning delay',
            'status' => 1,
            'version' => $created['version'],
        ])->assertOk()
            ->assertJsonPath('attendance.lateMarks', 3)
            ->assertJsonPath('attendance.version', 2)
            ->json('attendance');

        $this->assertSame(2, $updated['version']);

        $this->deleteJson('/api/salary-emp-attendances/'.$created['empAttendanceID'])->assertOk();

        $this->assertDatabaseHas('emp_attendance_master', [
            'empAttendanceID' => $created['empAttendanceID'],
            'status' => EmpAttendance::STATUS_INACTIVE,
        ]);
    }

    public function test_full_crud_lifecycle_for_other_deduction(): void
    {
        $admin = $this->adminUser();
        $employee = $this->employee();
        $this->login($admin);

        $created = $this->postJson('/api/salary-other-deductions', [
            'empID' => $employee->empID,
            'deductionDate' => '2026-04-10',
            'amount' => 500,
            'remark' => 'Loan recovery',
            'status' => 1,
        ])->assertStatus(201)
            ->assertJsonPath('deduction.empID', $employee->empID)
            ->assertJsonPath('deduction.amount', '500.00')
            ->json('deduction');

        $this->assertSame(1, $created['version']);

        $negative = $this->postJson('/api/salary-other-deductions', [
            'empID' => $employee->empID,
            'deductionDate' => '2026-04-10',
            'amount' => -5,
        ])->assertStatus(422)->json();

        $this->assertArrayHasKey('amount', $negative['errors']);

        $updated = $this->putJson('/api/salary-other-deductions/'.$created['otherDeductionID'], [
            'empID' => $employee->empID,
            'deductionDate' => '2026-04-10',
            'amount' => 750,
            'remark' => 'Loan recovery',
            'status' => 1,
            'version' => $created['version'],
        ])->assertOk()
            ->assertJsonPath('deduction.amount', '750.00')
            ->assertJsonPath('deduction.version', 2)
            ->json('deduction');

        $this->assertSame(2, $updated['version']);

        $this->deleteJson('/api/salary-other-deductions/'.$created['otherDeductionID'])->assertOk();

        $this->assertDatabaseHas('emp_other_deduction', [
            'otherDeductionID' => $created['otherDeductionID'],
            'status' => EmpOtherDeduction::STATUS_INACTIVE,
        ]);
    }

    public function test_full_crud_lifecycle_for_salary_remarks(): void
    {
        $admin = $this->adminUser();
        $employee = $this->employee();
        $this->login($admin);

        $created = $this->postJson('/api/salary-salary-remarks', [
            'empID' => $employee->empID,
            'date' => '2026-04-30',
            'month' => '04',
            'year' => '2026',
            'remarks' => 'Salary credited',
            'status' => 1,
        ])->assertStatus(201)
            ->assertJsonPath('salaryRemark.empID', $employee->empID)
            ->assertJsonPath('salaryRemark.month', '04')
            ->json('salaryRemark');

        $this->assertSame(1, $created['version']);

        $badYear = $this->postJson('/api/salary-salary-remarks', [
            'empID' => $employee->empID,
            'month' => '04',
            'year' => '26',
            'remarks' => 'Salary credited',
        ])->assertStatus(422)->json();

        $this->assertArrayHasKey('year', $badYear['errors']);

        $missingRemarks = $this->postJson('/api/salary-salary-remarks', [
            'empID' => $employee->empID,
            'month' => '04',
            'year' => '2026',
        ])->assertStatus(422)->json();

        $this->assertArrayHasKey('remarks', $missingRemarks['errors']);

        $updated = $this->putJson('/api/salary-salary-remarks/'.$created['empSalRemarksID'], [
            'empID' => $employee->empID,
            'date' => '2026-04-30',
            'month' => '04',
            'year' => '2026',
            'remarks' => 'Salary credited and adjusted',
            'status' => 1,
            'version' => $created['version'],
        ])->assertOk()
            ->assertJsonPath('salaryRemark.remarks', 'Salary credited and adjusted')
            ->assertJsonPath('salaryRemark.version', 2)
            ->json('salaryRemark');

        $this->assertSame(2, $updated['version']);

        $this->deleteJson('/api/salary-salary-remarks/'.$created['empSalRemarksID'])->assertOk();

        $this->assertDatabaseHas('emp_salary_remarks', [
            'empSalRemarksID' => $created['empSalRemarksID'],
            'status' => EmpSalaryRemark::STATUS_INACTIVE,
        ]);
    }
}
