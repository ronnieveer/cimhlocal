<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\PatientReceiptDetail;
use App\Models\PatientReceiptHeader;
use App\Services\ActivityLogger;
use App\Services\CimhTableFilterFactory;
use App\Services\CimhTableList;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PatientReceiptController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $builder = PatientReceiptHeader::query()
            ->where('status', '!=', PatientReceiptHeader::STATUS_DELETED)
            ->with(['patient' => fn ($q) => $q->select('patientID', 'firstName', 'middleName', 'surname'), 'center' => fn ($q) => $q->select('CenterID', 'CenterName'), 'modifiedBy' => fn ($q) => $q->select('id', 'user_name')])
            ->withCount('details')
            ->withSum('details', 'amount');

        $payload = CimhTableList::make($builder, [
            'primaryKey' => 'receiptID',
            'sortColumns' => [
                'receiptID' => 'receiptID',
                'receiptDate' => 'receiptDate',
                'patientID' => 'patientID',
                'centerID' => 'centerID',
                'status' => 'status',
                'createdDateTime' => 'createdDateTime',
                'modifiedDateTime' => 'modifiedDateTime',
                'modifiedUser' => 'modifiedUser',
            ],
            'defaultSort' => ['receiptID', 'desc'],
            'select' => [
                'receiptID',
                'accountCenterID',
                'receiptSeq',
                'receiptNoOld',
                'receiptNo',
                'receiptDate',
                'patientID',
                'patientFamName',
                'centerID',
                'billTypeFlag',
                'paymentTypeID',
                'referenceNo',
                'referenceDate',
                'bankName',
                'branchName',
                'totalAmount',
                'status',
                'version',
                'createdUser',
                'createdDateTime',
                'modifiedUser',
                'modifiedDateTime',
            ],
            'searchable' => ['receiptNo', 'referenceNo'],
            'filters' => CimhTableFilterFactory::make([
                'status' => ['type' => 'exact', 'column' => 'status'],
                'receiptID' => ['type' => 'text', 'column' => 'receiptID'],
                'modifiedUser' => ['type' => 'in', 'column' => 'modifiedUser'],
            ]),
        ])->respond($request);

        return response()->json($payload);
    }

    public function show(PatientReceiptHeader $receipt): JsonResponse
    {
        $receipt->load(['details', 'patient', 'center', 'modifiedBy']);

        return response()->json(['receipt' => $receipt]);
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'receiptDate' => ['required', 'date'],
            'patientID' => ['nullable', 'integer'],
            'patientFamName' => ['nullable', 'string', 'max:100'],
            'centerID' => ['required', 'integer'],
            'billTypeFlag' => ['nullable', 'integer'],
            'paymentTypeID' => ['nullable', 'integer'],
            'referenceNo' => ['nullable', 'string', 'max:50'],
            'referenceDate' => ['nullable', 'date'],
            'bankName' => ['nullable', 'string', 'max:100'],
            'branchName' => ['nullable', 'string', 'max:100'],
            'totalAmount' => ['nullable', 'numeric'],
            'status' => ['nullable', 'integer', 'in:0,1,2'],
            'details' => ['nullable', 'array'],
            'details.*.receiptType' => ['required_with:details', 'integer'],
            'details.*.amount' => ['required_with:details', 'numeric', 'min:0'],
        ]);

        $header = PatientReceiptHeader::create([
            'accountCenterID' => $request->user()->center_ids[0] ?? 1,
            'receiptSeq' => 0,
            'receiptNoOld' => null,
            'receiptNo' => null,
            'receiptDate' => $data['receiptDate'],
            'patientID' => $data['patientID'] ?? null,
            'patientFamName' => $data['patientFamName'] ?? null,
            'centerID' => $data['centerID'],
            'billTypeFlag' => $data['billTypeFlag'] ?? 1,
            'paymentTypeID' => $data['paymentTypeID'] ?? 1,
            'referenceNo' => $data['referenceNo'] ?? null,
            'referenceDate' => $data['referenceDate'] ?? null,
            'bankName' => $data['bankName'] ?? null,
            'branchName' => $data['branchName'] ?? null,
            'totalAmount' => $data['totalAmount'] ?? 0,
            'status' => $data['status'] ?? PatientReceiptHeader::STATUS_ACTIVE,
            'createdUser' => $request->user()->id,
            'createdDateTime' => now(),
            'modifiedUser' => $request->user()->id,
            'modifiedDateTime' => now(),
        ]);

        foreach ($data['details'] ?? [] as $detail) {
            PatientReceiptDetail::create([
                'receiptID' => $header->receiptID,
                'receiptType' => $detail['receiptType'],
                'amount' => $detail['amount'],
                'status' => PatientReceiptDetail::STATUS_ACTIVE,
                'createdUser' => $request->user()->id,
                'createdDateTime' => now(),
                'modifiedUser' => $request->user()->id,
                'modifiedDateTime' => now(),
            ]);
        }

        ActivityLogger::record('CREATE', 'PATIENT_RECEIPT', $request->user()->id, 'patientReceipt', $header->receiptID, 'Patient receipt created.');

        $header->refresh();
        $header->load(['details', 'patient', 'center', 'modifiedBy']);

        return response()->json(['receipt' => $header], 201);
    }

    public function update(Request $request, PatientReceiptHeader $receipt): JsonResponse
    {
        $data = $request->validate([
            'receiptDate' => ['required', 'date'],
            'patientID' => ['nullable', 'integer'],
            'patientFamName' => ['nullable', 'string', 'max:100'],
            'centerID' => ['required', 'integer'],
            'billTypeFlag' => ['nullable', 'integer'],
            'paymentTypeID' => ['nullable', 'integer'],
            'referenceNo' => ['nullable', 'string', 'max:50'],
            'referenceDate' => ['nullable', 'date'],
            'bankName' => ['nullable', 'string', 'max:100'],
            'branchName' => ['nullable', 'string', 'max:100'],
            'totalAmount' => ['nullable', 'numeric'],
            'status' => ['nullable', 'integer', 'in:0,1,2'],
            'version' => ['required', 'integer', 'min:1'],
            'details' => ['nullable', 'array'],
            'details.*.receiptDetailID' => ['nullable', 'integer'],
            'details.*.receiptType' => ['required_with:details', 'integer'],
            'details.*.amount' => ['required_with:details', 'numeric', 'min:0'],
        ]);

        $receipt->update([
            'receiptDate' => $data['receiptDate'],
            'patientID' => $data['patientID'] ?? $receipt->patientID,
            'patientFamName' => $data['patientFamName'] ?? $receipt->patientFamName,
            'centerID' => $data['centerID'],
            'billTypeFlag' => $data['billTypeFlag'] ?? $receipt->billTypeFlag,
            'paymentTypeID' => $data['paymentTypeID'] ?? $receipt->paymentTypeID,
            'referenceNo' => $data['referenceNo'] ?? $receipt->referenceNo,
            'referenceDate' => $data['referenceDate'] ?? $receipt->referenceDate,
            'bankName' => $data['bankName'] ?? $receipt->bankName,
            'branchName' => $data['branchName'] ?? $receipt->branchName,
            'totalAmount' => $data['totalAmount'] ?? $receipt->totalAmount,
            'status' => $data['status'] ?? $receipt->status,
            'modifiedUser' => $request->user()->id,
            'modifiedDateTime' => now(),
        ]);

        if (isset($data['details'])) {
            $existingIds = collect($data['details'])->pluck('receiptDetailID')->filter()->all();
            PatientReceiptDetail::where('receiptID', $receipt->receiptID)
                ->whereNotIn('receiptDetailID', $existingIds ?: [0])
                ->update(['status' => PatientReceiptDetail::STATUS_INACTIVE]);

            foreach ($data['details'] as $detail) {
                if (! empty($detail['receiptDetailID'])) {
                    PatientReceiptDetail::where('receiptDetailID', $detail['receiptDetailID'])->update([
                        'receiptType' => $detail['receiptType'],
                        'amount' => $detail['amount'],
                        'modifiedUser' => $request->user()->id,
                        'modifiedDateTime' => now(),
                    ]);
                } else {
                    PatientReceiptDetail::create([
                        'receiptID' => $receipt->receiptID,
                        'receiptType' => $detail['receiptType'],
                        'amount' => $detail['amount'],
                        'status' => PatientReceiptDetail::STATUS_ACTIVE,
                        'createdUser' => $request->user()->id,
                        'createdDateTime' => now(),
                        'modifiedUser' => $request->user()->id,
                        'modifiedDateTime' => now(),
                    ]);
                }
            }
        }

        ActivityLogger::record('UPDATE', 'PATIENT_RECEIPT', $request->user()->id, 'patientReceipt', $receipt->receiptID, 'Patient receipt updated.');

        $receipt->refresh();
        $receipt->load(['details', 'patient', 'center', 'modifiedBy']);

        return response()->json(['receipt' => $receipt]);
    }

    public function destroy(PatientReceiptHeader $receipt): JsonResponse
    {
        ActivityLogger::record('DELETE', 'PATIENT_RECEIPT', request()->user()->id, 'patientReceipt', $receipt->receiptID, 'Patient receipt soft-deleted.');

        $receipt->update([
            'status' => PatientReceiptHeader::STATUS_DELETED,
            'modifiedUser' => request()->user()->id,
            'modifiedDateTime' => now(),
        ]);

        PatientReceiptDetail::where('receiptID', $receipt->receiptID)->update([
            'status' => PatientReceiptDetail::STATUS_INACTIVE,
        ]);

        return response()->json(['message' => 'Patient receipt deleted.']);
    }
}
