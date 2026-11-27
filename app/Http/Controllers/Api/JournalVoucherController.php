<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\JournalVoucherDetail;
use App\Models\JournalVoucherHeader;
use App\Services\ActivityLogger;
use App\Services\CimhTableFilterFactory;
use App\Services\CimhTableList;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class JournalVoucherController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $builder = JournalVoucherHeader::query()
            ->where('status', '!=', JournalVoucherHeader::STATUS_DELETED)
            ->with(['jvType' => fn ($q) => $q->select('jvTypeID', 'jvTypeName'), 'modifiedBy' => fn ($q) => $q->select('id', 'user_name')])
            ->withCount('details');

        $payload = CimhTableList::make($builder, [
            'primaryKey' => 'jvID',
            'sortColumns' => [
                'jvID' => 'jvID',
                'jvDate' => 'jvDate',
                'jvTypeID' => 'jvTypeID',
                'outstandingAmt' => 'outstandingAmt',
                'jvAmount' => 'jvAmount',
                'status' => 'status',
                'createdDateTime' => 'createdDateTime',
                'modifiedDateTime' => 'modifiedDateTime',
                'modifiedUser' => 'modifiedUser',
            ],
            'defaultSort' => ['jvID', 'desc'],
            'select' => [
                'jvID',
                'jvNo',
                'jvDate',
                'jvTypeID',
                'outstandingAmt',
                'jvAmount',
                'remark',
                'status',
                'version',
                'createdUser',
                'createdDateTime',
                'modifiedUser',
                'modifiedDateTime',
            ],
            'searchable' => ['remark', 'jvNo'],
            'filters' => CimhTableFilterFactory::make([
                'status' => ['type' => 'exact', 'column' => 'status'],
                'jvID' => ['type' => 'text', 'column' => 'jvID'],
                'modifiedUser' => ['type' => 'in', 'column' => 'modifiedUser'],
            ]),
        ])->respond($request);

        return response()->json($payload);
    }

    public function show(JournalVoucherHeader $voucher): JsonResponse
    {
        $voucher->load(['details.patient', 'details.receiptType', 'jvType', 'modifiedBy']);

        return response()->json(['voucher' => $voucher]);
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'jvDate' => ['required', 'date'],
            'jvTypeID' => ['required', 'integer'],
            'outstandingAmt' => ['nullable', 'numeric'],
            'jvAmount' => ['required', 'numeric', 'min:0'],
            'remark' => ['nullable', 'string'],
            'status' => ['nullable', 'integer', 'in:0,1,2'],
            'patientID' => ['required', 'integer'],
            'transferFromID' => ['required', 'integer'],
            'transferToID' => ['required', 'integer'],
            'transferAmt' => ['required', 'numeric', 'min:0'],
        ]);

        $header = JournalVoucherHeader::create([
            'jvNo' => null,
            'jvDate' => $data['jvDate'],
            'jvTypeID' => $data['jvTypeID'],
            'outstandingAmt' => $data['outstandingAmt'] ?? 0,
            'jvAmount' => $data['jvAmount'] ?? $data['transferAmt'],
            'remark' => $data['remark'] ?? null,
            'status' => $data['status'] ?? JournalVoucherHeader::STATUS_ACTIVE,
            'createdUser' => $request->user()->id,
            'createdDateTime' => now(),
            'modifiedUser' => $request->user()->id,
            'modifiedDateTime' => now(),
        ]);

        // Debit row (transfer from)
        JournalVoucherDetail::create([
            'jvID' => $header->jvID,
            'patientID' => $data['patientID'],
            'receiptTypeID' => $data['transferFromID'],
            'drcrnote' => 1,
            'amount' => $data['transferAmt'],
            'status' => JournalVoucherDetail::STATUS_ACTIVE,
            'createdUser' => $request->user()->id,
            'createdDateTime' => now(),
            'modifiedUser' => $request->user()->id,
            'modifiedDateTime' => now(),
        ]);

        // Credit row (transfer to)
        JournalVoucherDetail::create([
            'jvID' => $header->jvID,
            'patientID' => $data['patientID'],
            'receiptTypeID' => $data['transferToID'],
            'drcrnote' => 2,
            'amount' => $data['transferAmt'],
            'status' => JournalVoucherDetail::STATUS_ACTIVE,
            'createdUser' => $request->user()->id,
            'createdDateTime' => now(),
            'modifiedUser' => $request->user()->id,
            'modifiedDateTime' => now(),
        ]);

        ActivityLogger::record('CREATE', 'JOURNAL_VOUCHER', $request->user()->id, 'journalVoucher', $header->jvID, 'Journal voucher created.');

        $header->refresh();
        $header->load(['details.patient', 'details.receiptType', 'jvType', 'modifiedBy']);

        return response()->json(['voucher' => $header], 201);
    }

    public function update(Request $request, JournalVoucherHeader $voucher): JsonResponse
    {
        $data = $request->validate([
            'jvDate' => ['required', 'date'],
            'jvTypeID' => ['required', 'integer'],
            'outstandingAmt' => ['nullable', 'numeric'],
            'jvAmount' => ['required', 'numeric', 'min:0'],
            'remark' => ['nullable', 'string'],
            'status' => ['nullable', 'integer', 'in:0,1,2'],
            'version' => ['required', 'integer', 'min:1'],
        ]);

        $voucher->update($data + [
            'modifiedUser' => $request->user()->id,
            'modifiedDateTime' => now(),
        ]);

        ActivityLogger::record('UPDATE', 'JOURNAL_VOUCHER', $request->user()->id, 'journalVoucher', $voucher->jvID, 'Journal voucher updated.');

        return response()->json(['voucher' => $voucher->fresh(['details.patient', 'details.receiptType', 'jvType', 'modifiedBy'])]);
    }

    public function destroy(JournalVoucherHeader $voucher): JsonResponse
    {
        ActivityLogger::record('DELETE', 'JOURNAL_VOUCHER', request()->user()->id, 'journalVoucher', $voucher->jvID, 'Journal voucher soft-deleted.');

        $voucher->update([
            'status' => JournalVoucherHeader::STATUS_DELETED,
            'modifiedUser' => request()->user()->id,
            'modifiedDateTime' => now(),
        ]);

        JournalVoucherDetail::where('jvID', $voucher->jvID)->update([
            'status' => JournalVoucherDetail::STATUS_INACTIVE,
        ]);

        return response()->json(['message' => 'Journal voucher deleted.']);
    }
}
