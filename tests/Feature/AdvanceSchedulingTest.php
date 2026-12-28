<?php

namespace Tests\Feature;

use App\Models\AdvSchedulingDetail;
use App\Models\AdvSchedulingMaster;
use App\Models\Center;
use App\Models\EmpMaster;
use App\Models\EmpWorkDetail;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AdvanceSchedulingTest extends TestCase
{
    use RefreshDatabase;

    private function adminUser(): User
    {
        $role = Role::create([
            'userRoleName' => 'Advance Admin',
            'ISDefault' => 'Y',
            'status' => 1,
            'createdUser' => 1,
            'createdDateTime' => now(),
            'modifiedUser' => null,
            'modifiedDateTime' => null,
        ]);

        return User::factory()->create([
            'name' => 'Advance Administrator',
            'email' => 'advanceadmin@demo.com',
            'user_name' => 'advanceadmin',
            'password' => Hash::make('secret123'),
            'status' => 1,
            'role_id' => $role->userRoleID,
        ]);
    }

    private function employee(string $code, Center $center): EmpMaster
    {
        $employee = EmpMaster::create([
            'empCode' => $code,
            'empFirstName' => 'Test',
            'empLastName' => $code,
            'empFatherName' => 'Father',
            'gender' => '1',
            'marritalStatus' => 1,
            'dateOfBirth' => '1990-01-01',
            'bloodGroup' => 'O+',
            'residentType' => 1,
            'agencyemp' => 0,
            'status' => 1,
        ]);

        EmpWorkDetail::create([
            'empID' => $employee->empID,
            'centerID' => $center->centerID,
            'status' => 1,
        ]);

        return $employee;
    }

    private function login(User $admin): void
    {
        $this->postJson('/api/auth/login', [
            'login' => $admin->email,
            'password' => 'secret123',
        ])->assertOk();
    }

    private function createSchedule(EmpMaster $employee, float $amount, string $fromDate): AdvSchedulingMaster
    {
        return AdvSchedulingMaster::create([
            'empID' => $employee->empID,
            'advAmtTaken' => $amount,
            'advAmtTakenDate' => $fromDate,
            'returnAmtPerMonth' => 1000,
            'fromDate' => $fromDate,
            'status' => AdvSchedulingMaster::STATUS_ACTIVE,
            'createdUser' => 1,
            'createdDateTime' => now(),
            'modifiedUser' => 1,
            'modifiedDateTime' => now(),
        ]);
    }

    private function addReturn(int $scheduleId, int $empID, float $amount): void
    {
        DB::table('adv_scheduling_details')->insert([
            'advSchedulingMasterID' => $scheduleId,
            'empID' => $empID,
            'returningAmt' => $amount,
            'transactionDate' => now()->toDateString(),
            'status' => AdvSchedulingDetail::STATUS_ACTIVE,
            'version' => 1,
            'createdUser' => 1,
            'createdDateTime' => now(),
            'modifiedUser' => 1,
            'modifiedDateTime' => now(),
        ]);
    }

    public function test_schedule_list_exposes_employee_center_and_pending_amounts(): void
    {
        $admin = $this->adminUser();
        $this->login($admin);

        $center = Center::create(['centerName' => 'Main Center', 'status' => 1]);
        $employee = $this->employee('ADV-001', $center);
        $schedule = $this->createSchedule($employee, 10000, '2026-01-01');
        $this->addReturn($schedule->advSchedulingMasterID, $employee->empID, 2500);

        $data = $this->getJson('/api/adv-schedulings')->assertOk()->json('data');

        $this->assertSame('Test ADV-001', $data[0]['employeeName']);
        $this->assertSame('Main Center', $data[0]['centerName']);
        $this->assertEquals(2500, $data[0]['returnedAdvance']);
        $this->assertEquals(7500, $data[0]['pendingAdvance']);
    }

    public function test_pending_and_completed_filters_use_outstanding_amount(): void
    {
        $admin = $this->adminUser();
        $this->login($admin);

        $center = Center::create(['centerName' => 'Main Center', 'status' => 1]);
        $pendingEmployee = $this->employee('ADV-PENDING', $center);
        $completedEmployee = $this->employee('ADV-COMPLETED', $center);

        $pending = $this->createSchedule($pendingEmployee, 10000, '2026-02-01');
        $this->addReturn($pending->advSchedulingMasterID, $pendingEmployee->empID, 4000);

        $completed = $this->createSchedule($completedEmployee, 5000, '2026-02-01');
        $this->addReturn($completed->advSchedulingMasterID, $completedEmployee->empID, 5000);

        $pendingIds = collect($this->getJson('/api/adv-schedulings?advanceStatus=pending')->assertOk()->json('data'))
            ->pluck('advSchedulingMasterID')->all();
        $completedIds = collect($this->getJson('/api/adv-schedulings?advanceStatus=completed')->assertOk()->json('data'))
            ->pluck('advSchedulingMasterID')->all();

        $this->assertEqualsCanonicalizing([$pending->advSchedulingMasterID], $pendingIds);
        $this->assertEqualsCanonicalizing([$completed->advSchedulingMasterID], $completedIds);
    }

    public function test_employee_options_endpoint_supports_advance_forms(): void
    {
        $admin = $this->adminUser();
        $this->login($admin);

        $center = Center::create(['centerName' => 'Main Center', 'status' => 1]);
        $this->employee('ADV-OPTIONS', $center);

        $employees = $this->getJson('/api/employees')->assertOk()->json('employees');

        $this->assertCount(1, $employees);
        $this->assertSame('Test ADV-OPTIONS', trim($employees[0]['empFirstName'].' '.$employees[0]['empLastName']));
    }

    public function test_employee_history_returns_previous_advances_with_pending_amounts(): void
    {
        $admin = $this->adminUser();
        $this->login($admin);

        $center = Center::create(['centerName' => 'Main Center', 'status' => 1]);
        $employee = $this->employee('ADV-HISTORY', $center);
        $schedule = $this->createSchedule($employee, 8000, '2026-03-01');
        $this->addReturn($schedule->advSchedulingMasterID, $employee->empID, 3000);

        $history = $this->getJson("/api/adv-schedulings/employee/{$employee->empID}/history")
            ->assertOk()
            ->json('history');

        $this->assertCount(1, $history);
        $this->assertEquals(8000, $history[0]['advAmtTaken']);
        $this->assertEquals(5000, $history[0]['pendingAdvance']);
    }

    public function test_return_voucher_accepts_bank_transfer_and_rejects_unknown_payment_type(): void
    {
        $admin = $this->adminUser();
        $this->login($admin);

        $center = Center::create(['centerName' => 'Main Center', 'status' => 1]);
        $employee = $this->employee('ADV-VOUCHER', $center);

        $this->postJson('/api/emp-adv-return-vouchers', [
            'empID' => $employee->empID,
            'voucherDate' => '2026-03-10',
            'paymentType' => 3,
            'bankName' => 'State Bank',
            'chequeNo' => 'UTR-12345',
            'voucherAmount' => 1500,
            'status' => 1,
        ])->assertCreated()->assertJsonPath('voucher.paymentType', 3);

        $data = $this->getJson('/api/emp-adv-return-vouchers')->assertOk()->json('data');

        $this->assertSame('Bank Transfer', $data[0]['paymentTypeLabel']);

        $this->postJson('/api/emp-adv-return-vouchers', [
            'empID' => $employee->empID,
            'voucherDate' => '2026-03-11',
            'paymentType' => 9,
            'voucherAmount' => 100,
        ])->assertStatus(422)->assertJsonValidationErrors('paymentType');
    }
}
