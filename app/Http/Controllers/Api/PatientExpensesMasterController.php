<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\PatientExpensesMaster;
use App\Services\ActivityLogger;
use App\Services\CimhTableFilterFactory;
use App\Services\CimhTableList;
use App\Services\OptimisticRecordUpdater;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PatientExpensesMasterController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $builder = PatientExpensesMaster::query()
            ->where('status', '!=', PatientExpensesMaster::STATUS_DELETED)
            ->with([
                'modifiedBy' => fn ($q) => $q->select('id', 'user_name'),
            ]);

        $payload = CimhTableList::make($builder, [
            'primaryKey' => 'patientExpensesID',
            'sortColumns' => [
                'patientExpensesID' => 'patientExpensesID',
                'expensesName' => 'expensesName',
                'status' => 'status',
                'createdDateTime' => 'createdDateTime',
                'modifiedDateTime' => 'modifiedDateTime',
                'modifiedUser' => 'modifiedUser',
            ],
            'defaultSort' => ['expensesName', 'asc'],
            'select' => [
                'patientExpensesID',
                'expensesName',
                'status',
                'version',
                'createdUser',
                'createdDateTime',
                'modifiedUser',
                'modifiedDateTime',
            ],
            'searchable' => ['expensesName'],
            'filters' => CimhTableFilterFactory::make([
                'status' => ['type' => 'exact', 'column' => 'status'],
                'patientExpensesID' => ['type' => 'text', 'column' => 'patientExpensesID'],
                'expensesName' => ['type' => 'text', 'column' => 'expensesName'],
                'modifiedUser' => ['type' => 'in', 'column' => 'modifiedUser'],
            ]),
        ])->respond($request);

        return response()->json($payload);
    }

    public function show(PatientExpensesMaster $patientexpense): JsonResponse
    {
        return response()->json(['patientexpense' => $patientexpense]);
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'expensesName' => ['required', 'string', 'max:100'],
            'status' => ['nullable', 'integer', 'in:0,1'],
        ]);

        $patientexpense = PatientExpensesMaster::create($data + [
            'status' => $data['status'] ?? 1,
            'createdUser' => $request->user()->id,
            'createdDateTime' => now(),
            'modifiedUser' => $request->user()->id,
            'modifiedDateTime' => now(),
        ]);

        ActivityLogger::record('CREATE', 'PATIENT_EXPENSES_MASTER', $request->user()->id, 'patientexpense', $patientexpense->patientExpensesID, 'Patient expense created: '.$patientexpense->expensesName);

        $patientexpense->refresh();

        return response()->json(['patientexpense' => $patientexpense], 201);
    }

    public function update(Request $request, PatientExpensesMaster $patientexpense): JsonResponse
    {
        $data = $request->validate([
            'expensesName' => ['required', 'string', 'max:100'],
            'status' => ['nullable', 'integer', 'in:0,1'],
            'version' => ['required', 'integer', 'min:1'],
        ]);

        $result = app(OptimisticRecordUpdater::class)->update(
            $patientexpense,
            [
                'expensesName' => $data['expensesName'],
                'status' => $data['status'] ?? $patientexpense->status,
            ],
            ['expensesName', 'status'],
            (int) $data['version'],
            $request->user()->id,
        );

        if ($result['conflict']) {
            return response()->json([
                'message' => 'This record was modified by another user while you were editing it. Your changes were not saved.',
                'patientexpense' => $patientexpense->fresh(),
            ], 409);
        }

        if (! $result['changed']) {
            return response()->json([
                'patientexpense' => $result['record'],
                'changed' => false,
                'message' => 'No changes to save.',
            ]);
        }

        ActivityLogger::record(
            'UPDATE',
            'PATIENT_EXPENSES_MASTER',
            $request->user()->id,
            'patientexpense',
            $patientexpense->patientExpensesID,
            'Patient expense updated: '.$patientexpense->expensesName,
            $result['changes']['old'],
            $result['changes']['new'],
        );

        return response()->json(['patientexpense' => $result['record']]);
    }

    public function destroy(Request $request, PatientExpensesMaster $patientexpense): JsonResponse
    {
        ActivityLogger::record('DELETE', 'PATIENT_EXPENSES_MASTER', $request->user()->id, 'patientexpense', $patientexpense->patientExpensesID, 'Patient expense soft-deleted: '.$patientexpense->expensesName);

        $patientexpense->update([
            'status' => PatientExpensesMaster::STATUS_INACTIVE,
            'modifiedUser' => $request->user()->id,
            'modifiedDateTime' => now(),
        ]);

        return response()->json(['message' => 'Patient expense deleted.']);
    }
}
