<?php

namespace App\Services;

use App\Models\AccountMaster;
use App\Models\EmpMaster;
use App\Models\EmpWorkDetail;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Keeps the shared account ledger in step with the employee master.
 *
 * The legacy model called sp_updateaccountmaster after inserting an employee and
 * wrote emp_work_details.centerID into account_master.AccountCenterID on each
 * work save. The stored procedure is gone, so its employee-row insert is done
 * here with the query builder. The centre update deliberately leaves the ledger
 * audit columns alone, exactly as the legacy UPDATE did.
 */
class EmpAccountMasterSyncer
{
    public function syncEmployee(EmpMaster $employee, ?User $user = null): void
    {
        $this->ensureEmployeeRow($employee, $user);
        $this->syncWorkCenter($employee);
    }

    public function syncWorkCenter(EmpMaster $employee, ?User $user = null): void
    {
        $this->ensureEmployeeRow($employee, $user);

        $centerID = EmpWorkDetail::query()
            ->where('empID', $employee->empID)
            ->value('centerID');

        if ($centerID === null) {
            return;
        }

        // Query builder, not Eloquent: the legacy update touched only the centre
        // and left the ledger's audit timestamps alone.
        DB::table('account_master')
            ->where('masterGrp', AccountMaster::MASTER_GROUP_EMPLOYEE)
            ->where('masterID', $employee->empID)
            ->update(['AccountCenterID' => (int) $centerID]);
    }

    private function ensureEmployeeRow(EmpMaster $employee, ?User $user): void
    {
        $ledgerRow = DB::table('account_master')
            ->where('masterGrp', AccountMaster::MASTER_GROUP_EMPLOYEE)
            ->where('masterID', $employee->empID);

        if ($ledgerRow->exists()) {
            return;
        }

        $ledgerRow->insert([
            'AccountCenterID' => 0,
            'masterID' => $employee->empID,
            'masterGrp' => AccountMaster::MASTER_GROUP_EMPLOYEE,
            'status' => (int) $employee->status === EmpMaster::STATUS_ACTIVE
                ? AccountMaster::STATUS_ACTIVE
                : AccountMaster::STATUS_INACTIVE,
            'createdUser' => $user?->id ?? 1,
            'createdDateTime' => now(),
            'modifiedUser' => null,
            'modifiedDateTime' => null,
        ]);
    }
}
