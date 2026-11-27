<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\PatientReceiptAmountBifurcationTypeMaster;
use App\Services\ActivityLogger;
use App\Services\CimhTableFilterFactory;
use App\Services\CimhTableList;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PatientReceiptAmountBifurcationTypeMasterController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $builder = PatientReceiptAmountBifurcationTypeMaster::query()
            ->where('status', '!=', PatientReceiptAmountBifurcationTypeMaster::STATUS_DELETED)
            ->with(['modifiedBy' => fn ($q) => $q->select('id', 'user_name')]);

        $payload = CimhTableList::make($builder, [
            'primaryKey' => 'receiptTypeID',
            'sortColumns' => [
                'receiptTypeID' => 'receiptTypeID',
                'receiptTypeName' => 'receiptTypeName',
                'status' => 'status',
                'createdDateTime' => 'createdDateTime',
                'modifiedDateTime' => 'modifiedDateTime',
                'modifiedUser' => 'modifiedUser',
            ],
            'defaultSort' => ['receiptTypeName', 'asc'],
            'select' => [
                'receiptTypeID',
                'receiptTypeName',
                'status',
                'version',
                'createdUser',
                'createdDateTime',
                'modifiedUser',
                'modifiedDateTime',
            ],
            'searchable' => ['receiptTypeName'],
            'filters' => CimhTableFilterFactory::make([
                'status' => ['type' => 'exact', 'column' => 'status'],
                'receiptTypeID' => ['type' => 'text', 'column' => 'receiptTypeID'],
                'receiptTypeName' => ['type' => 'text', 'column' => 'receiptTypeName'],
                'modifiedUser' => ['type' => 'in', 'column' => 'modifiedUser'],
            ]),
        ])->respond($request);

        return response()->json($payload);
    }

    public function show(PatientReceiptAmountBifurcationTypeMaster $type): JsonResponse
    {
        return response()->json(['type' => $type]);
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'receiptTypeName' => ['required', 'string', 'max:60', 'unique:patient_receipt_amount_bifurcation_type_master,receiptTypeName'],
            'status' => ['nullable', 'integer', 'in:0,1'],
        ]);

        $type = PatientReceiptAmountBifurcationTypeMaster::create($data + [
            'status' => $data['status'] ?? 1,
            'createdUser' => $request->user()->id,
            'createdDateTime' => now(),
            'modifiedUser' => $request->user()->id,
            'modifiedDateTime' => now(),
        ]);

        ActivityLogger::record('CREATE', 'PATIENT_RECEIPT_TYPE_MASTER', $request->user()->id, 'patientReceiptType', $type->receiptTypeID, 'Receipt type created: '.$type->receiptTypeName);

        $type->refresh();

        return response()->json(['type' => $type], 201);
    }

    public function update(Request $request, PatientReceiptAmountBifurcationTypeMaster $type): JsonResponse
    {
        $data = $request->validate([
            'receiptTypeName' => ['required', 'string', 'max:60', 'unique:patient_receipt_amount_bifurcation_type_master,receiptTypeName,'.$type->receiptTypeID.',receiptTypeID'],
            'status' => ['nullable', 'integer', 'in:0,1'],
            'version' => ['required', 'integer', 'min:1'],
        ]);

        $type->update([
            'receiptTypeName' => $data['receiptTypeName'],
            'status' => $data['status'] ?? $type->status,
            'modifiedUser' => $request->user()->id,
            'modifiedDateTime' => now(),
        ]);

        ActivityLogger::record('UPDATE', 'PATIENT_RECEIPT_TYPE_MASTER', $request->user()->id, 'patientReceiptType', $type->receiptTypeID, 'Receipt type updated: '.$type->receiptTypeName);

        return response()->json(['type' => $type->fresh()]);
    }

    public function destroy(PatientReceiptAmountBifurcationTypeMaster $type): JsonResponse
    {
        ActivityLogger::record('DELETE', 'PATIENT_RECEIPT_TYPE_MASTER', request()->user()->id, 'patientReceiptType', $type->receiptTypeID, 'Receipt type soft-deleted: '.$type->receiptTypeName);

        $type->update([
            'status' => PatientReceiptAmountBifurcationTypeMaster::STATUS_INACTIVE,
            'modifiedUser' => request()->user()->id,
            'modifiedDateTime' => now(),
        ]);

        return response()->json(['message' => 'Receipt type deleted.']);
    }
}
