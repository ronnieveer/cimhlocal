<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\PatientVoucherDetail;
use App\Models\PatientVoucherMaster;
use App\Services\ActivityLogger;
use App\Services\CimhTableFilterFactory;
use App\Services\CimhTableList;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PatientVoucherMasterController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $builder = PatientVoucherMaster::query()
            ->where('status', '!=', PatientVoucherMaster::STATUS_DELETED)
            ->with(['patient' => fn ($q) => $q->select('patientID', 'firstName', 'middleName', 'surname'), 'center' => fn ($q) => $q->select('CenterID', 'CenterName'), 'voucherType' => fn ($q) => $q->select('voucherTypeID', 'voucherTypeName'), 'modifiedBy' => fn ($q) => $q->select('id', 'user_name')])
            ->withCount('details')
            ->withSum('details', 'voucherAmount');

        $payload = CimhTableList::make($builder, [
            'primaryKey' => 'voucherMasterID',
            'sortColumns' => [
                'voucherMasterID' => 'voucherMasterID',
                'voucherDate' => 'voucherDate',
                'patientID' => 'patientID',
                'centerID' => 'centerID',
                'voucherTypeID' => 'voucherTypeID',
                'status' => 'status',
                'createdDateTime' => 'createdDateTime',
                'modifiedDateTime' => 'modifiedDateTime',
                'modifiedUser' => 'modifiedUser',
            ],
            'defaultSort' => ['voucherMasterID', 'desc'],
            'select' => [
                'voucherMasterID',
                'accountCenterID',
                'patientVoucherNo',
                'singleMultiVoucherFlag',
                'accountMasterID',
                'centerID',
                'voucherTypeID',
                'voucherDate',
                'voucherTime',
                'patientID',
                'payReceiveFlag',
                'payReceiveAmt',
                'TotalAmount',
                'status',
                'version',
                'createdUser',
                'createdDateTime',
                'modifiedUser',
                'modifiedDateTime',
            ],
            'searchable' => [],
            'filters' => CimhTableFilterFactory::make([
                'status' => ['type' => 'exact', 'column' => 'status'],
                'voucherMasterID' => ['type' => 'text', 'column' => 'voucherMasterID'],
                'centerID' => ['type' => 'exact', 'column' => 'centerID'],
                'voucherTypeID' => ['type' => 'exact', 'column' => 'voucherTypeID'],
                'modifiedUser' => ['type' => 'in', 'column' => 'modifiedUser'],
            ]),
        ])->respond($request);

        return response()->json($payload);
    }

    public function show(PatientVoucherMaster $voucher): JsonResponse
    {
        $voucher->load(['details.particular', 'patient', 'center', 'voucherType', 'modifiedBy']);

        return response()->json(['voucher' => $voucher]);
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'centerID' => ['required', 'integer'],
            'voucherTypeID' => ['required', 'integer'],
            'voucherDate' => ['required', 'date'],
            'patientID' => ['nullable', 'integer'],
            'singleMultiVoucherFlag' => ['nullable', 'integer', 'in:1,2'],
            'payReceiveFlag' => ['nullable', 'integer'],
            'payReceiveAmt' => ['nullable', 'numeric'],
            'TotalAmount' => ['nullable', 'numeric'],
            'status' => ['nullable', 'integer', 'in:0,1,2'],
            'details' => ['nullable', 'array'],
            'details.*.voucherParticularID' => ['required_with:details', 'integer'],
            'details.*.voucherNarration' => ['nullable', 'string'],
            'details.*.voucherAmount' => ['required_with:details', 'numeric', 'min:0'],
        ]);

        $header = PatientVoucherMaster::create([
            'accountCenterID' => $request->user()->center_ids[0] ?? 1,
            'patientVoucherNo' => 0,
            'singleMultiVoucherFlag' => $data['singleMultiVoucherFlag'] ?? 1,
            'accountMasterID' => null,
            'centerID' => $data['centerID'],
            'voucherTypeID' => $data['voucherTypeID'],
            'voucherDate' => $data['voucherDate'],
            'voucherTime' => now()->format('H:i'),
            'patientID' => $data['patientID'] ?? null,
            'payReceiveFlag' => $data['payReceiveFlag'] ?? 1,
            'payReceiveAmt' => $data['payReceiveAmt'] ?? 0,
            'TotalAmount' => $data['TotalAmount'] ?? 0,
            'status' => $data['status'] ?? PatientVoucherMaster::STATUS_ACTIVE,
            'createdUser' => $request->user()->id,
            'createdDateTime' => now(),
            'modifiedUser' => $request->user()->id,
            'modifiedDateTime' => now(),
        ]);

        foreach ($data['details'] ?? [] as $detail) {
            PatientVoucherDetail::create([
                'voucherMasterID' => $header->voucherMasterID,
                'voucherParticularID' => $detail['voucherParticularID'],
                'voucherNarration' => $detail['voucherNarration'] ?? null,
                'voucherAmount' => $detail['voucherAmount'],
                'status' => PatientVoucherDetail::STATUS_ACTIVE,
                'createdUser' => $request->user()->id,
                'createdDateTime' => now(),
                'modifiedUser' => $request->user()->id,
                'modifiedDateTime' => now(),
            ]);
        }

        ActivityLogger::record('CREATE', 'PATIENT_VOUCHER', $request->user()->id, 'patientVoucher', $header->voucherMasterID, 'Patient voucher created.');

        $header->refresh();
        $header->load(['details.particular', 'patient', 'center', 'voucherType', 'modifiedBy']);

        return response()->json(['voucher' => $header], 201);
    }

    public function update(Request $request, PatientVoucherMaster $voucher): JsonResponse
    {
        $data = $request->validate([
            'centerID' => ['required', 'integer'],
            'voucherTypeID' => ['required', 'integer'],
            'voucherDate' => ['required', 'date'],
            'patientID' => ['nullable', 'integer'],
            'singleMultiVoucherFlag' => ['nullable', 'integer', 'in:1,2'],
            'payReceiveFlag' => ['nullable', 'integer'],
            'payReceiveAmt' => ['nullable', 'numeric'],
            'TotalAmount' => ['nullable', 'numeric'],
            'status' => ['nullable', 'integer', 'in:0,1,2'],
            'version' => ['required', 'integer', 'min:1'],
            'details' => ['nullable', 'array'],
            'details.*.voucherDetailID' => ['nullable', 'integer'],
            'details.*.voucherParticularID' => ['required_with:details', 'integer'],
            'details.*.voucherNarration' => ['nullable', 'string'],
            'details.*.voucherAmount' => ['required_with:details', 'numeric', 'min:0'],
        ]);

        $voucher->update([
            'centerID' => $data['centerID'],
            'voucherTypeID' => $data['voucherTypeID'],
            'voucherDate' => $data['voucherDate'],
            'patientID' => $data['patientID'] ?? $voucher->patientID,
            'singleMultiVoucherFlag' => $data['singleMultiVoucherFlag'] ?? $voucher->singleMultiVoucherFlag,
            'payReceiveFlag' => $data['payReceiveFlag'] ?? $voucher->payReceiveFlag,
            'payReceiveAmt' => $data['payReceiveAmt'] ?? $voucher->payReceiveAmt,
            'TotalAmount' => $data['TotalAmount'] ?? $voucher->TotalAmount,
            'status' => $data['status'] ?? $voucher->status,
            'modifiedUser' => $request->user()->id,
            'modifiedDateTime' => now(),
        ]);

        if (isset($data['details'])) {
            $existingIds = collect($data['details'])->pluck('voucherDetailID')->filter()->all();
            PatientVoucherDetail::where('voucherMasterID', $voucher->voucherMasterID)
                ->whereNotIn('voucherDetailID', $existingIds ?: [0])
                ->update(['status' => PatientVoucherDetail::STATUS_INACTIVE]);

            foreach ($data['details'] as $detail) {
                if (! empty($detail['voucherDetailID'])) {
                    PatientVoucherDetail::where('voucherDetailID', $detail['voucherDetailID'])->update([
                        'voucherParticularID' => $detail['voucherParticularID'],
                        'voucherNarration' => $detail['voucherNarration'] ?? null,
                        'voucherAmount' => $detail['voucherAmount'],
                        'modifiedUser' => $request->user()->id,
                        'modifiedDateTime' => now(),
                    ]);
                } else {
                    PatientVoucherDetail::create([
                        'voucherMasterID' => $voucher->voucherMasterID,
                        'voucherParticularID' => $detail['voucherParticularID'],
                        'voucherNarration' => $detail['voucherNarration'] ?? null,
                        'voucherAmount' => $detail['voucherAmount'],
                        'status' => PatientVoucherDetail::STATUS_ACTIVE,
                        'createdUser' => $request->user()->id,
                        'createdDateTime' => now(),
                        'modifiedUser' => $request->user()->id,
                        'modifiedDateTime' => now(),
                    ]);
                }
            }
        }

        ActivityLogger::record('UPDATE', 'PATIENT_VOUCHER', $request->user()->id, 'patientVoucher', $voucher->voucherMasterID, 'Patient voucher updated.');

        $voucher->refresh();
        $voucher->load(['details.particular', 'patient', 'center', 'voucherType', 'modifiedBy']);

        return response()->json(['voucher' => $voucher]);
    }

    public function destroy(PatientVoucherMaster $voucher): JsonResponse
    {
        ActivityLogger::record('DELETE', 'PATIENT_VOUCHER', request()->user()->id, 'patientVoucher', $voucher->voucherMasterID, 'Patient voucher soft-deleted.');

        $voucher->update([
            'status' => PatientVoucherMaster::STATUS_DELETED,
            'modifiedUser' => request()->user()->id,
            'modifiedDateTime' => now(),
        ]);

        PatientVoucherDetail::where('voucherMasterID', $voucher->voucherMasterID)->update([
            'status' => PatientVoucherDetail::STATUS_INACTIVE,
        ]);

        return response()->json(['message' => 'Patient voucher deleted.']);
    }
}
