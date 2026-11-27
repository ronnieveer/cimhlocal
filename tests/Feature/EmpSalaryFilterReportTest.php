<?php

namespace Tests\Feature;

use App\Models\BloodGroupMaster;
use App\Models\Center;
use App\Models\EmpMaster;
use App\Models\EmpSalary;
use App\Models\EmpWorkDetail;
use App\Models\GradeMaster;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class EmpSalaryFilterReportTest extends TestCase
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
            'name' => 'Salary Admin',
            'email' => 'empsalaryadmin@demo.com',
            'user_name' => 'empsalaryadmin',
            'password' => Hash::make('admin@123'),
            'status' => 1,
            'role_id' => $role->userRoleID,
        ]);
    }

    private function restrictedUser(): User
    {
        $role = Role::create([
            'userRoleName' => 'Restricted',
            'ISDefault' => 'N',
            'status' => 1,
            'createdUser' => 1,
            'createdDateTime' => now(),
            'modifiedUser' => null,
            'modifiedDateTime' => null,
        ]);

        return User::factory()->create([
            'name' => 'Salary Restricted',
            'email' => 'empsalaryrestricted@demo.com',
            'user_name' => 'empsalaryrestricted',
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

    private function grade(): GradeMaster
    {
        return GradeMaster::create([
            'gradeName' => 'Staff',
            'status' => 1,
            'createdUser' => 1,
            'createdDateTime' => now(),
            'modifiedUser' => 1,
            'modifiedDateTime' => now(),
        ]);
    }

    private function center(string $name): Center
    {
        return Center::create([
            'centerName' => $name,
            'status' => 1,
            'createdUser' => 1,
            'createdDateTime' => now(),
            'modifiedUser' => 1,
            'modifiedDateTime' => now(),
        ]);
    }

    /** Employee posted to a centre, which is where the centre filter resolves from. */
    private function employeeAt(Center $center): EmpMaster
    {
        $employee = EmpMaster::create([
            'empCode' => 'E'.random_int(1000, 9999),
            'empFirstName' => 'Test',
            'empLastName' => 'Person',
            'empFatherName' => 'Father',
            'gender' => 1,
            'marritalStatus' => 1,
            'dateOfBirth' => '1990-01-01',
            'bloodGroup' => $this->bloodGroup()->bloodGroupID,
            'residentType' => 1,
            'agencyemp' => 0,
            'status' => 1,
            'createdUser' => 1,
            'createdDateTime' => now(),
            'modifiedUser' => null,
            'modifiedDateTime' => null,
        ]);

        EmpWorkDetail::create([
            'empID' => $employee->empID,
            'centerID' => $center->centerID,
            'joiningDate' => '2024-01-01',
            'status' => EmpWorkDetail::STATUS_ACTIVE,
        ]);

        return $employee;
    }

    private function salary(EmpMaster $employee, GradeMaster $grade, ?string $effectiveFrom): EmpSalary
    {
        return EmpSalary::create([
            'empID' => $employee->empID,
            'gradeID' => $grade->gradeID,
            'basicSalAmt' => 10000,
            'DA' => 500,
            'CONV' => 300,
            'PF' => 1,
            'PT' => 0,
            'ESI' => 0,
            'cut25' => 0,
            'LWF' => 0,
            'totalSalAmt' => 10800,
            'salaryMode' => 1,
            'effectiveFrom' => $effectiveFrom,
            'status' => EmpSalary::STATUS_ACTIVE,
        ]);
    }

    private function seedRows(): array
    {
        $pune = $this->center('Pune Center');
        $nashik = $this->center('Nashik Center');
        $grade = $this->grade();

        $a = $this->employeeAt($pune);
        $b = $this->employeeAt($nashik);
        $c = $this->employeeAt($pune);

        $this->salary($a, $grade, '2026-08-01');
        $this->salary($b, $grade, '2026-08-15');
        $this->salary($c, $grade, '2027-01-10');

        return ['pune' => $pune, 'nashik' => $nashik];
    }

    private function filtered(array $query): array
    {
        return $this->getJson('/api/salary-emp-salaries?'.http_build_query($query))
            ->assertOk()
            ->json('data');
    }

    public function test_a_null_effective_from_is_kept_and_reported_as_null(): void
    {
        $this->login($this->adminUser());
        $grade = $this->grade();
        $employee = $this->employeeAt($this->center('Nowhere Center'));

        $this->salary($employee, $grade, null);

        // effectiveFrom stays nullable and is still listed - it simply has no
        // period filter on the list any more.
        $rows = $this->filtered(['status' => 1]);

        $this->assertCount(1, $rows);
        $this->assertNull($rows[0]['effectiveFrom']);
    }

    public function test_multiple_centre_filter_resolves_through_the_employee_posting(): void
    {
        $this->login($this->adminUser());
        $centers = $this->seedRows();

        $all = $this->filtered(['status' => 1]);
        $this->assertCount(3, $all);

        $pune = $this->filtered(['centerid' => [$centers['pune']->centerID], 'status' => 1]);
        $this->assertCount(2, $pune);

        $both = $this->filtered([
            'centerid' => [$centers['pune']->centerID, $centers['nashik']->centerID],
            'status' => 1,
        ]);
        $this->assertCount(3, $both);
    }

    public function test_an_empty_centre_selection_filters_nothing(): void
    {
        $this->login($this->adminUser());
        $this->seedRows();

        // whereIn() with no values matches nothing, so an empty multi-select must
        // not be allowed to blank the table.
        $this->assertCount(3, $this->filtered(['centerid' => [], 'status' => 1]));
    }

    public function test_effective_from_round_trips_through_save_and_reload(): void
    {
        $this->login($this->adminUser());
        $centers = $this->seedRows();
        $grade = $this->grade();
        $employee = $this->employeeAt($centers['pune']);

        $payload = [
            'empID' => $employee->empID,
            'gradeID' => $grade->gradeID,
            'basicSalAmt' => 12000,
            'DA' => 1000,
            'CONV' => 500,
            'effectiveFrom' => '2026-11-01',
            'status' => 1,
        ];

        $created = $this->postJson('/api/salary-emp-salaries', $payload)->assertCreated()->json('empSalary');

        $this->assertStringStartsWith('2026-11-01', $created['effectiveFrom']);

        $reopened = $this->getJson('/api/salary-emp-salaries/'.$created['empSalMasterID'])
            ->assertOk()
            ->json('empSalary');

        $this->assertStringStartsWith('2026-11-01', $reopened['effectiveFrom']);
    }

    public function test_effective_from_rejects_a_nonsense_date(): void
    {
        $this->login($this->adminUser());
        $grade = $this->grade();
        $employee = $this->employeeAt($this->center('Some Center'));

        $this->postJson('/api/salary-emp-salaries', [
            'empID' => $employee->empID,
            'gradeID' => $grade->gradeID,
            'basicSalAmt' => 1000,
            'effectiveFrom' => 'not-a-date',
        ])->assertStatus(422)->assertJsonValidationErrors('effectiveFrom');
    }

    public function test_salary_mode_accepts_bank_and_cash_and_rejects_other_values(): void
    {
        $this->login($this->adminUser());
        $centers = $this->seedRows();

        $listed = $this->filtered(['status' => 1]);
        $employeeId = $listed[0]['empID'];
        $recordId = $listed[0]['empSalMasterID'];

        $current = $this->getJson('/api/salary-emp-salaries/'.$recordId)->assertOk()->json('empSalary');

        foreach ([1 => 'Bank', 2 => 'Cash'] as $value => $label) {
            $payload = [
                'empID' => $employeeId,
                'gradeID' => $current['gradeID'],
                'basicSalAmt' => 10000,
                'DA' => 1000,
                'CONV' => 500,
                'salaryMode' => $value,
                'status' => 1,
                'version' => $current['version'],
            ];

            $this->putJson('/api/salary-emp-salaries/'.$recordId, $payload)->assertOk();

            $this->assertSame(
                $value,
                (int) $this->getJson('/api/salary-emp-salaries/'.$recordId)->json('empSalary')['salaryMode'],
                $label.' should round-trip'
            );

            $current = $this->getJson('/api/salary-emp-salaries/'.$recordId)->json('empSalary');
        }

        $this->putJson('/api/salary-emp-salaries/'.$recordId, [
            'empID' => $employeeId,
            'gradeID' => $current['gradeID'],
            'basicSalAmt' => 10000,
            'salaryMode' => 7,
            'status' => 1,
            'version' => $current['version'],
        ])->assertStatus(422)->assertJsonValidationErrors('salaryMode');
    }

    public function test_salary_mode_zero_stays_valid_so_an_unset_row_can_be_edited(): void
    {
        $this->login($this->adminUser());
        $this->seedRows();

        $record = $this->filtered(['status' => 1])[0];
        $recordId = $record['empSalMasterID'];

        // The provisioner seeds 0 for a brand-new salary. Rejecting it would stop
        // someone editing any other field on that row until they fixed the mode.
        $current = $this->getJson('/api/salary-emp-salaries/'.$recordId)->assertOk()->json('empSalary');

        $this->putJson('/api/salary-emp-salaries/'.$recordId, [
            'empID' => $record['empID'],
            'gradeID' => $current['gradeID'],
            'basicSalAmt' => 12345,
            'salaryMode' => 0,
            'status' => 1,
            'version' => $current['version'],
        ])->assertOk();

        $this->assertSame(
            0,
            (int) $this->getJson('/api/salary-emp-salaries/'.$recordId)->json('empSalary')['salaryMode']
        );
    }

    public function test_dependencies_include_centres_for_the_filter(): void
    {
        $this->login($this->adminUser());
        $this->center('Filter Center');

        $payload = $this->getJson('/api/salary-emp-salaries/dependencies')->assertOk()->json();

        $this->assertArrayHasKey('centers', $payload);
        $this->assertNotEmpty($payload['centers']);
    }
}
