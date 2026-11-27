<?php

namespace Tests\Feature;

use App\Models\BloodGroupMaster;
use App\Models\EmpContractDetail;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Proves the contract round trip survives the exact reshaping the Vue form does.
 *
 * The form rebuilds every contract row from the API payload with pick(), which
 * keeps ONLY the keys of newContract(), and then posts it back through cleanRow(),
 * which turns '' into null. contractType is the legacy Year field and is mirrored
 * into contractYear by contractPayload(). Anything that does not survive that
 * two-way trip is a field the user typed that silently never reaches - or comes
 * back from - the database.
 */
class ContractRoundTripTest extends TestCase
{
    use RefreshDatabase;

    /** The keys newContract() defines - the only ones the form holds. */
    private const FORM_KEYS = [
        'contractDate', 'contractType', 'contractStartDate', 'contractEndDate',
        'incrementDate', 'isIncrement', 'contractRenewalDate', 'probationPeriod', 'monthYear',
        'remark', 'addCLflag', 'allowCL', 'lastWorkingDate', 'isContinueContract',
    ];

    private function login(): void
    {
        $role = Role::create([
            'userRoleName' => 'Super Admin', 'ISDefault' => 'Y', 'status' => 1,
            'createdUser' => 1, 'createdDateTime' => now(),
        ]);

        $user = User::factory()->create([
            'email' => 'rt@demo.com', 'user_name' => 'rt', 'password' => bcrypt('admin@123'),
            'status' => 1, 'role_id' => $role->userRoleID,
        ]);

        $this->postJson('/api/auth/login', ['login' => $user->email, 'password' => 'admin@123'])->assertOk();
    }

    /** Mirrors loadIntoForm()'s pick() + cleanRow() and contractPayload(). */
    private function reshape(array $payload): array
    {
        $out = [];

        foreach (self::FORM_KEYS as $k) {
            $v = $payload[$k] ?? null;
            $out[$k] = ($v === '' || $v === null) ? null : $v;
        }

        $out['contractYear'] = $out['contractType'];

        return $out;
    }

    public function test_a_contract_survives_the_get_edit_put_get_round_trip(): void
    {
        $this->login();

        $bloodGroup = BloodGroupMaster::create([
            'bloodGroupName' => 'B+', 'status' => 1, 'createdUser' => 1, 'createdDateTime' => now(),
        ]);

        $create = [
            'empFirstName' => 'Round', 'empLastName' => 'Trip', 'empFatherName' => 'Test',
            'gender' => 1, 'marritalStatus' => 1, 'dateOfBirth' => '1990-01-01',
            'bloodGroup' => $bloodGroup->bloodGroupID, 'residentType' => 1,
            'agencyemp' => 0, 'status' => 1,
            'contact' => null, 'bank' => null, 'work' => null, 'pf' => null,
            'contracts' => [[
                'contractDate' => '2024-01-01', 'contractType' => 2,
                'contractStartDate' => '2024-01-01', 'contractYear' => 2,
                'contractEndDate' => '2025-12-31', 'incrementDate' => '2025-01-01',
                'isIncrement' => 1, 'contractRenewalDate' => '2025-12-30',
                'probationPeriod' => 6, 'monthYear' => 3,
                'remark' => 'ORIGINAL REMARK', 'addCLflag' => 0, 'allowCL' => 0,
                'lastWorkingDate' => null, 'isContinueContract' => 0,
            ]],
            'education' => [], 'docs' => [], 'family' => [],
        ];

        $employee = $this->postJson('/api/salary-emp-details', $create)->assertStatus(201)->json('employee');
        $empID = $employee['empID'];

        $this->assertSame(1, EmpContractDetail::query()->where('empID', $empID)->count());

        // ---- simulate opening the record in the form and editing the contract ----
        $loaded = $this->getJson("/api/salary-emp-details/{$empID}")->assertOk()->json('employee');

        $contract = $this->reshape($loaded['contracts'][0]);
        $contract['remark'] = 'EDITED REMARK';
        $contract['contractEndDate'] = '2026-06-30';
        $contract['contractRenewalDate'] = '2026-06-29';

        $payload = array_merge($loaded, ['contracts' => [$contract]]);
        unset($payload['empContractDetailID'], $payload['empID'], $payload['contracts'][0]['empContractDetailID']);
        unset($payload['empContractDetailID']);

        $payload['version'] = $loaded['version'];

        $updated = $this->putJson("/api/salary-emp-details/{$empID}", $payload)->assertOk()->json('employee');

        $this->assertSame('EDITED REMARK', $updated['contracts'][0]['remark'] ?? null);
        $this->assertSame('2026-06-30', $updated['contracts'][0]['contractEndDate'] ?? null);

        // And the database agrees, with the relationship intact.
        $row = EmpContractDetail::query()->where('empID', $empID)->first();
        $this->assertNotNull($row, 'Contract row missing after update.');
        $this->assertSame('EDITED REMARK', $row->remark);
        $this->assertSame('2026-06-30', $row->contractEndDate->format('Y-m-d'));
        $this->assertSame($empID, (int) $row->empID);

        // Nothing extra was created by the update.
        $this->assertSame(1, EmpContractDetail::query()->where('empID', $empID)->count());
    }
}
