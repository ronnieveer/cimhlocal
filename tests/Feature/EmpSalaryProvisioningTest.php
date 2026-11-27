<?php

namespace Tests\Feature;

use App\Models\BloodGroupMaster;
use App\Models\Center;
use App\Models\CompanyMaster;
use App\Models\DepartmentMaster;
use App\Models\DesignationMaster;
use App\Models\EmpMaster;
use App\Models\EmpSalary;
use App\Models\EmpWorkDetail;
use App\Models\GradeMaster;
use App\Models\Role;
use App\Models\SalaryMaster;
use App\Models\User;
use App\Services\EmpSalaryProvisioner;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class EmpSalaryProvisioningTest extends TestCase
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
            'name' => 'Provision Admin',
            'email' => 'provisionadmin@demo.com',
            'user_name' => 'provisionadmin',
            'password' => Hash::make('admin@123'),
            'status' => 1,
            'role_id' => $role->userRoleID,
        ]);
    }

    private function login(User $user): void
    {
        $this->postJson('/api/auth/login', [
            'login' => $user->email,
            'password' => 'admin@123',
        ])->assertOk();
    }

    private function bloodGroup(): BloodGroupMaster
    {
        return BloodGroupMaster::create([
            'bloodGroupName' => 'B+',
            'status' => 1,
            'createdUser' => 1,
            'createdDateTime' => now(),
            'modifiedUser' => null,
            'modifiedDateTime' => null,
        ]);
    }

    private function grade(string $name): GradeMaster
    {
        return GradeMaster::create([
            'gradeName' => $name,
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

    private function department(): DepartmentMaster
    {
        return DepartmentMaster::create([
            'departmentName' => 'Operations',
            'status' => 1,
            'createdUser' => 1,
            'createdDateTime' => now(),
            'modifiedUser' => 1,
            'modifiedDateTime' => now(),
        ]);
    }

    private function designation(): DesignationMaster
    {
        return DesignationMaster::create([
            'designationName' => 'Officer',
            'departmentID' => $this->department()->departmentID,
            'status' => 1,
            'createdUser' => 1,
            'modifiedUser' => 1,
        ]);
    }

    private function company(): CompanyMaster
    {
        return CompanyMaster::create([
            'companyFullName' => 'CIMH Private Limited',
            'companyShortName' => 'CIMH',
            'companyAddress' => 'Main Street',
            'city' => 'Pune',
            'companyPhone1' => '02212345678',
            'companyPhone2' => '02212345679',
            'companyEmail1' => 'cimh@example.com',
            'companyEmail2' => '',
            'comRegNo' => 'REG001',
            'coacname' => '',
            'coacno' => '',
            'cobank' => 'HDFC Bank',
            'cobranch' => 'Mumbai Main',
            'coifsc' => 'HDFC0000001',
            'codirector' => 'Director',
            'codesig' => 'Signature',
            'note' => '',
            'image' => '',
            'qrbank' => '',
            'status' => 1,
            'createdUser' => 1,
            'modifiedUser' => 1,
        ]);
    }

    /** Mirrors chaitanyadb.salary_master: one active template per grade. */
    private function template(GradeMaster $grade, float $basic, float $da, int $pf, int $pt, float $total): SalaryMaster
    {
        return SalaryMaster::create([
            'gradeID' => $grade->gradeID,
            'basicSalAmt' => $basic,
            'DA' => $da,
            'CONV' => 0,
            'PF' => $pf,
            'PT' => $pt,
            'totalSalAmt' => $total,
            'status' => SalaryMaster::STATUS_ACTIVE,
            'createdUser' => 1,
            'createdDateTime' => now(),
            'modifiedUser' => 1,
            'modifiedDateTime' => now(),
        ]);
    }

    private function payload(GradeMaster $grade, array $overrides = []): array
    {
        return array_merge([
            'empFirstName' => 'New',
            'empLastName' => 'Hire',
            'empFatherName' => 'Father',
            'gender' => 1,
            'marritalStatus' => 1,
            'dateOfBirth' => '1990-01-01',
            'bloodGroup' => (string) $this->bloodGroup()->bloodGroupID,
            'residentType' => 1,
            'status' => 1,
            'contact' => null,
            'bank' => null,
            'work' => [
                'centerID' => $this->center()->centerID,
                'companyMasterID' => $this->company()->companyID,
                'gradeID' => $grade->gradeID,
                'departmentID' => $this->department()->departmentID,
                'designationID' => $this->designation()->designationID,
                'joiningDate' => '2026-01-01',
                'addCLflag' => 0,
            ],
            'pf' => null,
            'contracts' => [],
            'education' => [],
            'docs' => [],
            'family' => [],
        ], $overrides);
    }

    private function createEmployee(GradeMaster $grade, array $overrides = []): EmpMaster
    {
        $response = $this->postJson('/api/salary-emp-details', $this->payload($grade, $overrides))
            ->assertCreated()
            ->json('employee');

        return EmpMaster::findOrFail($response['empID']);
    }

    public function test_adding_an_employee_creates_a_salary_from_the_grade_template(): void
    {
        $this->login($this->adminUser());
        $grade3 = $this->grade('Grade 3');
        $this->template($grade3, 14500, 2000, 0, 1, 16500);

        $employee = $this->createEmployee($grade3);

        $salary = EmpSalary::where('empID', $employee->empID)->sole();

        $this->assertSame($grade3->gradeID, (int) $salary->gradeID);
        $this->assertSame(14500.0, (float) $salary->basicSalAmt);
        $this->assertSame(2000.0, (float) $salary->DA);
        $this->assertSame(1, (int) $salary->PT);
        $this->assertSame(16500.0, (float) $salary->totalSalAmt);
        $this->assertSame(EmpSalary::STATUS_ACTIVE, (int) $salary->status);
    }

    public function test_each_grade_gets_its_own_template_figures(): void
    {
        $this->login($this->adminUser());
        $grade1 = $this->grade('Grade 1');
        $grade2 = $this->grade('Grade 2');
        $this->template($grade1, 6000, 2000, 0, 0, 8000);
        $this->template($grade2, 8600, 2400, 1, 1, 11000);

        $one = $this->createEmployee($grade1);
        $two = $this->createEmployee($grade2);

        $this->assertSame(8000.0, (float) EmpSalary::where('empID', $one->empID)->value('totalSalAmt'));
        $this->assertSame(11000.0, (float) EmpSalary::where('empID', $two->empID)->value('totalSalAmt'));
        $this->assertSame(1, (int) EmpSalary::where('empID', $two->empID)->value('PF'));
    }

    public function test_an_inactive_template_is_not_used(): void
    {
        $this->login($this->adminUser());
        $grade = $this->grade('Retired Grade');

        SalaryMaster::create([
            'gradeID' => $grade->gradeID,
            'basicSalAmt' => 9999,
            'DA' => 9999,
            'CONV' => 0,
            'PF' => 1,
            'PT' => 1,
            'totalSalAmt' => 19998,
            'status' => SalaryMaster::STATUS_INACTIVE,
            'createdUser' => 1,
            'createdDateTime' => now(),
            'modifiedUser' => 1,
            'modifiedDateTime' => now(),
        ]);

        $employee = $this->createEmployee($grade);

        // No active template, so a zeroed row is created rather than the stale
        // figures being seeded in.
        $salary = EmpSalary::where('empID', $employee->empID)->sole();

        $this->assertSame(0.0, (float) $salary->basicSalAmt);
        $this->assertSame(0.0, (float) $salary->totalSalAmt);
        $this->assertSame(0, (int) $salary->PF);
    }

    public function test_an_employee_with_no_grade_gets_no_salary_row(): void
    {
        $this->login($this->adminUser());

        $response = $this->postJson('/api/salary-emp-details', [
            'empFirstName' => 'No',
            'empLastName' => 'Grade',
            'empFatherName' => 'F',
            'gender' => 1,
            'marritalStatus' => 1,
            'dateOfBirth' => '1990-01-01',
            'bloodGroup' => (string) $this->bloodGroup()->bloodGroupID,
            'residentType' => 1,
            'status' => 1,
            'work' => null,
            'contracts' => [],
            'education' => [],
            'docs' => [],
            'family' => [],
        ])->assertCreated()->json('employee');

        $this->assertSame(0, EmpSalary::where('empID', $response['empID'])->count());
    }

    public function test_saving_again_never_duplicates_the_salary_row(): void
    {
        $this->login($this->adminUser());
        $grade = $this->grade('Grade 3');
        $this->template($grade, 14500, 2000, 0, 1, 16500);

        $employee = $this->createEmployee($grade);

        $current = $this->getJson('/api/salary-emp-details/'.$employee->empID)->json('employee');

        $payload = $this->payload($grade);
        $payload['version'] = $current['version'];
        $payload['empLastName'] = 'Changed';

        $this->putJson('/api/salary-emp-details/'.$employee->empID, $payload)->assertOk();

        $this->assertSame(1, EmpSalary::where('empID', $employee->empID)->count());
    }

    public function test_marking_an_employee_inactive_also_deactivates_the_salary(): void
    {
        $this->login($this->adminUser());
        $grade = $this->grade('Grade 3');
        $this->template($grade, 14500, 2000, 0, 1, 16500);

        $employee = $this->createEmployee($grade);
        $this->assertSame(EmpSalary::STATUS_ACTIVE, (int) EmpSalary::where('empID', $employee->empID)->value('status'));

        $current = $this->getJson('/api/salary-emp-details/'.$employee->empID)->json('employee');
        $payload = $this->payload($grade, ['status' => 0]);
        $payload['version'] = $current['version'];

        $this->putJson('/api/salary-emp-details/'.$employee->empID, $payload)->assertOk();

        $this->assertSame(EmpSalary::STATUS_INACTIVE, (int) EmpSalary::where('empID', $employee->empID)->value('status'));
    }

    public function test_reactivating_an_employee_reactivates_the_salary(): void
    {
        $this->login($this->adminUser());
        $grade = $this->grade('Grade 3');
        $this->template($grade, 14500, 2000, 0, 1, 16500);

        $employee = $this->createEmployee($grade, ['status' => 0]);
        $this->assertSame(EmpSalary::STATUS_INACTIVE, (int) EmpSalary::where('empID', $employee->empID)->value('status'));

        $current = $this->getJson('/api/salary-emp-details/'.$employee->empID)->json('employee');
        $payload = $this->payload($grade, ['status' => 1]);
        $payload['version'] = $current['version'];

        $this->putJson('/api/salary-emp-details/'.$employee->empID, $payload)->assertOk();

        $this->assertSame(EmpSalary::STATUS_ACTIVE, (int) EmpSalary::where('empID', $employee->empID)->value('status'));
    }

    public function test_deleting_an_employee_deactivates_the_salary(): void
    {
        $this->login($this->adminUser());
        $grade = $this->grade('Grade 3');
        $this->template($grade, 14500, 2000, 0, 1, 16500);

        $employee = $this->createEmployee($grade);

        $this->deleteJson('/api/salary-emp-details/'.$employee->empID)->assertOk();

        $this->assertSame(EmpSalary::STATUS_INACTIVE, (int) EmpSalary::where('empID', $employee->empID)->value('status'));
    }

    public function test_changing_grade_reseeds_an_untouched_salary(): void
    {
        $this->login($this->adminUser());
        $grade2 = $this->grade('Grade 2');
        $grade3 = $this->grade('Grade 3');
        $this->template($grade3, 14500, 2000, 0, 1, 16500);
        $this->template($grade2, 8600, 2400, 1, 1, 11000);

        $employee = $this->createEmployee($grade3);
        $this->assertSame(16500.0, (float) EmpSalary::where('empID', $employee->empID)->value('totalSalAmt'));

        $current = $this->getJson('/api/salary-emp-details/'.$employee->empID)->json('employee');
        $payload = $this->payload($grade2);
        $payload['version'] = $current['version'];

        $this->putJson('/api/salary-emp-details/'.$employee->empID, $payload)->assertOk();

        $salary = EmpSalary::where('empID', $employee->empID)->sole();

        $this->assertSame($grade2->gradeID, (int) $salary->gradeID);
        $this->assertSame(8600.0, (float) $salary->basicSalAmt);
        $this->assertSame(11000.0, (float) $salary->totalSalAmt);
    }

    public function test_changing_grade_never_overwrites_a_hand_negotiated_salary(): void
    {
        $this->login($this->adminUser());
        $grade2 = $this->grade('Grade 2');
        $grade3 = $this->grade('Grade 3');
        $this->template($grade3, 14500, 2000, 0, 1, 16500);
        $this->template($grade2, 8600, 2400, 1, 1, 11000);

        $employee = $this->createEmployee($grade3);

        // Someone negotiates a salary on the Salary Master page.
        EmpSalary::where('empID', $employee->empID)->update([
            'basicSalAmt' => 52888,
            'DA' => 35260,
            'totalSalAmt' => 88148,
        ]);

        $current = $this->getJson('/api/salary-emp-details/'.$employee->empID)->json('employee');
        $payload = $this->payload($grade2);
        $payload['version'] = $current['version'];

        $this->putJson('/api/salary-emp-details/'.$employee->empID, $payload)->assertOk();

        $salary = EmpSalary::where('empID', $employee->empID)->sole();

        // Grade moves...
        $this->assertSame($grade2->gradeID, (int) $salary->gradeID);

        // ...but the negotiated figures survive intact.
        $this->assertSame(52888.0, (float) $salary->basicSalAmt);
        $this->assertSame(88148.0, (float) $salary->totalSalAmt);
    }

    public function test_a_new_salary_takes_its_effective_from_from_the_joining_date(): void
    {
        $this->login($this->adminUser());
        $grade = $this->grade('Grade 3');
        $this->template($grade, 14500, 2000, 0, 1, 16500);

        // joiningDate lives inside the work block, not at the top level. PHP's +
        // keeps the LEFT operand's duplicate keys, so the key is assigned directly
        // rather than merged - otherwise the override is silently ignored.
        $work = $this->payload($grade)['work'];
        $work['joiningDate'] = '2018-07-01';

        $employee = $this->createEmployee($grade, ['work' => $work]);

        // A salary starts applying when the employee joins, so the first row
        // carries the joining date rather than the day it was created.
        $this->assertSame(
            '2018-07-01',
            substr((string) EmpSalary::where('empID', $employee->empID)->value('effectiveFrom'), 0, 10)
        );
    }

    public function test_the_provisioner_leaves_effective_from_null_when_there_is_no_joining_date(): void
    {
        $this->login($this->adminUser());
        $grade = $this->grade('Grade 3');
        $this->template($grade, 14500, 2000, 0, 1, 16500);

        // joiningDate is required by the API, so the no-date case is reached by
        // clearing it on the work posting directly - which is what proves the
        // provisioner guards it rather than inventing a date.
        $employee = $this->createEmployee($grade);
        EmpWorkDetail::where('empID', $employee->empID)->update(['joiningDate' => null]);
        EmpSalary::where('empID', $employee->empID)->delete();

        app(EmpSalaryProvisioner::class)->provision(
            EmpMaster::findOrFail($employee->empID)
        );

        $this->assertNull(EmpSalary::where('empID', $employee->empID)->value('effectiveFrom'));
    }

    public function test_provisioning_never_overwrites_an_existing_salary(): void
    {
        $this->login($this->adminUser());
        $grade = $this->grade('Grade 3');
        $this->template($grade, 14500, 2000, 0, 1, 16500);

        $employee = $this->createEmployee($grade);

        EmpSalary::where('empID', $employee->empID)->update(['basicSalAmt' => 20000]);

        app(EmpSalaryProvisioner::class)->provision($employee->fresh());

        $this->assertSame(20000.0, (float) EmpSalary::where('empID', $employee->empID)->value('basicSalAmt'));
    }
}
