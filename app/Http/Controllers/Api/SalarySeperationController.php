<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\EmpMaster;
use App\Models\EmpSeperation;
use App\Services\ActivityLogger;
use App\Services\CimhTableList;
use App\Services\OptimisticRecordUpdater;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class SalarySeperationController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $builder = EmpSeperation::query()
            ->where('status', '!=', EmpSeperation::STATUS_DELETED)
            ->with([
                'modifiedBy' => fn ($q) => $q->select('id', 'user_name'),
                'employee' => fn ($q) => $q->select('empID', 'empCode', 'empFirstName', 'empLastName'),
            ]);

        $payload = CimhTableList::make($builder, [
            'primaryKey' => 'empSeperationID',
            'sortColumns' => [
                'empSeperationID' => 'empSeperationID',
                'empID' => 'empID',
                'totalSalary' => 'totalSalary',
                'amountCharged' => 'amountCharged',
                'isSettled' => 'isSettled',
                'status' => 'status',
                'modifiedDateTime' => 'modifiedDateTime',
            ],
            'defaultSort' => ['empSeperationID', 'desc'],
            'select' => [
                'empSeperationID',
                'empID',
                'totalSalary',
                'percentage',
                'amountCharged',
                'isSettled',
                'remarks',
                'status',
                'version',
                'createdUser',
                'createdDateTime',
                'modifiedUser',
                'modifiedDateTime',
            ],
            'searchable' => ['empID', 'isSettled'],
            'filters' => [
                'status' => fn ($q, $value) => $q->where('status', (int) $value),
            ],
        ])->respond($request);

        return response()->json($payload);
    }

    public function show(EmpSeperation $separation): JsonResponse
    {
        return response()->json(['separation' => $separation->load(['employee'])]);
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'empID' => ['required', 'integer', 'exists:emp_master,empID'],
            'totalSalary' => ['nullable', 'numeric', 'min:0'],
            'percentage' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'amountCharged' => ['nullable', 'numeric', 'min:0'],
            'isSettled' => ['nullable', 'integer', 'in:0,1'],
            'remarks' => ['nullable', 'string'],
            'status' => ['nullable', 'integer', 'in:0,1'],
        ]);

        $separation = EmpSeperation::create($data + [
            'totalSalary' => $data['totalSalary'] ?? 0,
            'percentage' => $data['percentage'] ?? 0,
            'amountCharged' => $data['amountCharged'] ?? 0,
            'isSettled' => $data['isSettled'] ?? 0,
            'status' => $data['status'] ?? 1,
            'createdUser' => $request->user()->id,
            'createdDateTime' => now(),
            'modifiedUser' => $request->user()->id,
            'modifiedDateTime' => now(),
        ]);

        ActivityLogger::record('CREATE', 'EMP_SEPERATION', $request->user()->id, 'emp_seperation', $separation->empSeperationID, 'Seperation record created for employee '.$separation->empID);

        $separation->refresh();

        return response()->json(['separation' => $separation->load(['employee'])], 201);
    }

    public function update(Request $request, EmpSeperation $separation): JsonResponse
    {
        $data = $request->validate([
            'empID' => ['required', 'integer', 'exists:emp_master,empID'],
            'totalSalary' => ['nullable', 'numeric', 'min:0'],
            'percentage' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'amountCharged' => ['nullable', 'numeric', 'min:0'],
            'isSettled' => ['nullable', 'integer', 'in:0,1'],
            'remarks' => ['nullable', 'string'],
            'status' => ['nullable', 'integer', 'in:0,1'],
            'version' => ['required', 'integer', 'min:1'],
        ]);

        $result = app(OptimisticRecordUpdater::class)->update(
            $separation,
            [
                'empID' => $data['empID'],
                'totalSalary' => $data['totalSalary'] ?? $separation->totalSalary,
                'percentage' => $data['percentage'] ?? $separation->percentage,
                'amountCharged' => $data['amountCharged'] ?? $separation->amountCharged,
                'isSettled' => $data['isSettled'] ?? $separation->isSettled,
                'remarks' => $data['remarks'] ?? $separation->remarks,
                'status' => $data['status'] ?? $separation->status,
            ],
            ['empID', 'totalSalary', 'percentage', 'amountCharged', 'isSettled', 'remarks', 'status'],
            (int) $data['version'],
            $request->user()->id,
        );

        if ($result['conflict']) {
            return response()->json([
                'message' => 'This record was modified by another user while you were editing it. Your changes were not saved.',
                'separation' => $separation->fresh()->load(['employee']),
            ], 409);
        }

        if (! $result['changed']) {
            return response()->json([
                'separation' => $result['record'],
                'changed' => false,
                'message' => 'No changes to save.',
            ]);
        }

        ActivityLogger::record(
            'UPDATE',
            'EMP_SEPERATION',
            $request->user()->id,
            'emp_seperation',
            $separation->empSeperationID,
            'Seperation record updated for employee '.$separation->empID,
            $result['changes']['old'],
            $result['changes']['new'],
        );

        return response()->json(['separation' => $result['record']->load(['employee'])]);
    }

    public function destroy(Request $request, EmpSeperation $separation): JsonResponse
    {
        ActivityLogger::record('DELETE', 'EMP_SEPERATION', $request->user()->id, 'emp_seperation', $separation->empSeperationID, 'Seperation record soft-deleted for employee '.$separation->empID);

        $separation->update([
            'status' => EmpSeperation::STATUS_INACTIVE,
            'modifiedUser' => $request->user()->id,
            'modifiedDateTime' => now(),
        ]);

        return response()->json(['message' => 'Seperation record deleted.']);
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
