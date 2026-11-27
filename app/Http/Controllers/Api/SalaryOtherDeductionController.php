<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\EmpMaster;
use App\Models\EmpOtherDeduction;
use App\Services\ActivityLogger;
use App\Services\CimhTableList;
use App\Services\OptimisticRecordUpdater;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class SalaryOtherDeductionController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $builder = EmpOtherDeduction::query()
            ->where('status', '!=', EmpOtherDeduction::STATUS_DELETED)
            ->with([
                'modifiedBy' => fn ($q) => $q->select('id', 'user_name'),
                'employee' => fn ($q) => $q->select('empID', 'empCode', 'empFirstName', 'empLastName'),
            ]);

        $payload = CimhTableList::make($builder, [
            'primaryKey' => 'otherDeductionID',
            'sortColumns' => [
                'otherDeductionID' => 'otherDeductionID',
                'empID' => 'empID',
                'deductionDate' => 'deductionDate',
                'amount' => 'amount',
                'status' => 'status',
                'modifiedDateTime' => 'modifiedDateTime',
            ],
            'defaultSort' => ['otherDeductionID', 'desc'],
            'select' => [
                'otherDeductionID',
                'empID',
                'deductionDate',
                'amount',
                'remark',
                'status',
                'version',
                'createdUser',
                'createdDateTime',
                'modifiedUser',
                'modifiedDateTime',
            ],
            'searchable' => ['empID', 'deductionDate'],
            'filters' => [
                'status' => fn ($q, $value) => $q->where('status', (int) $value),
            ],
        ])->respond($request);

        return response()->json($payload);
    }

    public function show(EmpOtherDeduction $deduction): JsonResponse
    {
        return response()->json(['deduction' => $deduction->load(['employee'])]);
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'empID' => ['required', 'integer', 'exists:emp_master,empID'],
            'deductionDate' => ['required', 'date'],
            'amount' => ['required', 'numeric', 'min:0'],
            'remark' => ['nullable', 'string', 'max:255'],
            'status' => ['nullable', 'integer', 'in:0,1'],
        ]);

        $deduction = EmpOtherDeduction::create($data + [
            'status' => $data['status'] ?? 1,
            'createdUser' => $request->user()->id,
            'createdDateTime' => now(),
            'modifiedUser' => $request->user()->id,
            'modifiedDateTime' => now(),
        ]);

        ActivityLogger::record('CREATE', 'EMP_OTHER_DEDUCTION', $request->user()->id, 'emp_other_deduction', $deduction->otherDeductionID, 'Other deduction record created for employee '.$deduction->empID);

        $deduction->refresh();

        return response()->json(['deduction' => $deduction->load(['employee'])], 201);
    }

    public function update(Request $request, EmpOtherDeduction $deduction): JsonResponse
    {
        $data = $request->validate([
            'empID' => ['required', 'integer', 'exists:emp_master,empID'],
            'deductionDate' => ['required', 'date'],
            'amount' => ['required', 'numeric', 'min:0'],
            'remark' => ['nullable', 'string', 'max:255'],
            'status' => ['nullable', 'integer', 'in:0,1'],
            'version' => ['required', 'integer', 'min:1'],
        ]);

        $result = app(OptimisticRecordUpdater::class)->update(
            $deduction,
            [
                'empID' => $data['empID'],
                'deductionDate' => $data['deductionDate'],
                'amount' => $data['amount'],
                'remark' => $data['remark'] ?? $deduction->remark,
                'status' => $data['status'] ?? $deduction->status,
            ],
            ['empID', 'deductionDate', 'amount', 'remark', 'status'],
            (int) $data['version'],
            $request->user()->id,
        );

        if ($result['conflict']) {
            return response()->json([
                'message' => 'This record was modified by another user while you were editing it. Your changes were not saved.',
                'deduction' => $deduction->fresh()->load(['employee']),
            ], 409);
        }

        if (! $result['changed']) {
            return response()->json([
                'deduction' => $result['record'],
                'changed' => false,
                'message' => 'No changes to save.',
            ]);
        }

        ActivityLogger::record(
            'UPDATE',
            'EMP_OTHER_DEDUCTION',
            $request->user()->id,
            'emp_other_deduction',
            $deduction->otherDeductionID,
            'Other deduction record updated for employee '.$deduction->empID,
            $result['changes']['old'],
            $result['changes']['new'],
        );

        return response()->json(['deduction' => $result['record']->load(['employee'])]);
    }

    public function destroy(Request $request, EmpOtherDeduction $deduction): JsonResponse
    {
        ActivityLogger::record('DELETE', 'EMP_OTHER_DEDUCTION', $request->user()->id, 'emp_other_deduction', $deduction->otherDeductionID, 'Other deduction record soft-deleted for employee '.$deduction->empID);

        $deduction->update([
            'status' => EmpOtherDeduction::STATUS_INACTIVE,
            'modifiedUser' => $request->user()->id,
            'modifiedDateTime' => now(),
        ]);

        return response()->json(['message' => 'Other deduction record deleted.']);
    }

    public function dependencies(): JsonResponse
    {
        $employees = EmpMaster::query()
            ->where('status', EmpMaster::STATUS_ACTIVE)
            ->orderBy('empFirstName')
            ->get(['empID', 'empCode', 'empFirstName', 'empLastName', 'status']);

        return response()->json(['employees' => $employees]);
    }
}
