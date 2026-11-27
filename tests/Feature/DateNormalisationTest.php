<?php

namespace Tests\Feature;

use App\Models\BloodGroupMaster;
use App\Models\EmpContractDetail;
use App\Models\EmpWorkDetail;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Pins the date-shifting bug that made the contract grid disagree with the
 * database.
 *
 * CHILD_DATE_FIELDS was keyed by short class name but looked up with $model::class
 * (the FQCN), so no child date was ever normalised - they went out as UTC ISO
 * strings. And even with the lookup fixed, trimming that ISO string still froze the
 * previous day in Asia/Kolkata. Both are covered here: the API must hand back
 * exactly the Y-m-d the row holds, for the master record and for every child.
 */
class DateNormalisationTest extends TestCase
{
    use RefreshDatabase;

    private function login(): void
    {
        $role = Role::create([
            'userRoleName' => 'Super Admin', 'ISDefault' => 'Y', 'status' => 1,
            'createdUser' => 1, 'createdDateTime' => now(),
        ]);

        $user = User::factory()->create([
            'email' => 'dn@demo.com', 'user_name' => 'dn', 'password' => bcrypt('admin@123'),
            'status' => 1, 'role_id' => $role->userRoleID,
        ]);

        $this->postJson('/api/auth/login', ['login' => $user->email, 'password' => 'admin@123'])->assertOk();
    }

    public function test_every_date_is_returned_exactly_as_stored(): void
    {
        $this->login();

        $bloodGroup = BloodGroupMaster::create([
            'bloodGroupName' => 'O+', 'status' => 1, 'createdUser' => 1, 'createdDateTime' => now(),
        ]);

        $employee = $this->postJson('/api/salary-emp-details', [
            'empFirstName' => 'Date', 'empLastName' => 'Check', 'empFatherName' => 'Test',
            'gender' => 1, 'marritalStatus' => 1,
            'dateOfBirth' => '1985-06-15', 'dateOfMarriage' => '2018-11-20',
            'bloodGroup' => $bloodGroup->bloodGroupID, 'residentType' => 1,
            'agencyemp' => 0, 'status' => 1,
            'contact' => null, 'bank' => null, 'work' => null, 'pf' => null,
            'contracts' => [[
                'contractDate' => '2018-07-01', 'contractType' => 1,
                'contractStartDate' => '2018-07-01', 'contractYear' => 2,
                'contractEndDate' => '2020-06-30', 'incrementDate' => '2019-07-01',
                'isIncrement' => 1, 'contractRenewalDate' => '2020-06-29',
                'probationPeriod' => 6, 'monthYear' => 3, 'remark' => 'r',
                'addCLflag' => 0, 'allowCL' => 0, 'lastWorkingDate' => null, 'isContinueContract' => 0,
            ]],
            'education' => [], 'docs' => [], 'family' => [],
        ])->assertStatus(201)->json('employee');

        // Inserted directly: the Work tab now requires the full six-field set, and
        // this test is about the date shape coming back out, not about those rules.
        EmpWorkDetail::query()->create([
            'empID' => $employee['empID'],
            'joiningDate' => '2018-07-01',
            'status' => 1,
        ]);

        $show = $this->getJson('/api/salary-emp-details/'.$employee['empID'])->assertOk()->json('employee');

        // Master dates, and a plain Y-m-d rather than an ISO timestamp - a date
        // input fed "1985-06-14T18:30:00.000000Z" shows the wrong day.
        $this->assertSame('1985-06-15', $show['dateOfBirth']);
        $this->assertSame('2018-11-20', $show['dateOfMarriage']);

        // The Work tab's joining date travels through the same child() path.
        $this->assertSame('2018-07-01', $show['work']['joiningDate']);

        // Child dates, compared against the raw columns so the check cannot be
        // satisfied by the API and the database drifting together.
        $row = EmpContractDetail::query()->where('empID', $employee['empID'])->firstOrFail();

        foreach (['contractDate', 'contractStartDate', 'contractEndDate', 'incrementDate', 'contractRenewalDate'] as $field) {
            $this->assertSame(
                $row->getRawOriginal($field),
                $show['contracts'][0][$field],
                "contracts.0.{$field} does not match the stored value"
            );

            $this->assertMatchesRegularExpression(
                '/^\d{4}-\d{2}-\d{2}$/',
                $show['contracts'][0][$field],
                "contracts.0.{$field} is not a plain Y-m-d"
            );
        }
    }
}
