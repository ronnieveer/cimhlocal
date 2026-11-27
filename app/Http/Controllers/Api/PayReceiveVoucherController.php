<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\BankMaster;
use App\Models\DoctorMaster;
use App\Models\EmpMaster;
use App\Models\PayVoucherMaster;
use App\Models\ReceiveVoucherMaster;
use App\Models\SupplierMaster;
use App\Services\ActivityLogger;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PayReceiveVoucherController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $request->validate([
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:200'],
            'page' => ['nullable', 'integer', 'min:1'],
        ]);

        $from = $request->input('from', now()->toDateString());
        $to = $request->input('to', now()->toDateString());

        // Keep the date window bounded so a wide range can't pull the whole
        // table into memory; callers can page through with `page`/`per_page`.
        $perPage = (int) $request->input('per_page', 50);
        $page = (int) $request->input('page', 1);

        $payRows = PayVoucherMaster::query()
            ->where('status', '!=', PayVoucherMaster::STATUS_DELETED)
            ->whereBetween('voucherDate', [$from, $to])
            ->orderBy('voucherDate')
            ->get();

        $receiveRows = ReceiveVoucherMaster::query()
            ->where('status', '!=', ReceiveVoucherMaster::STATUS_DELETED)
            ->whereBetween('receiveDate', [$from, $to])
            ->orderBy('receiveDate')
            ->get();

        $items = [];

        foreach ($payRows as $row) {
            $items[] = [
                'id' => $row->payID,
                'type' => 1,
                'accountName' => $this->accountName($row->accountGroup, $row->accountID),
                'date' => $row->voucherDate?->format('Y-m-d'),
                'voucherNo' => $row->voucherNo,
                'cashBankFlag' => $row->cashBankFlag,
                'amount' => (float) $row->amount,
                'narration' => $row->narration,
                'status' => $row->status,
                'accountCenterID' => $row->accountCenterID,
                'payrecVoucherTypeID' => $row->payrecVoucherTypeID,
                'version' => $row->version,
            ];
        }

        foreach ($receiveRows as $row) {
            $items[] = [
                'id' => $row->receiveID,
                'type' => 2,
                'accountName' => $this->accountName($row->accountGroup, $row->accountID),
                'date' => $row->receiveDate?->format('Y-m-d'),
                'voucherNo' => null,
                'cashBankFlag' => $row->cashBankFlag,
                'amount' => (float) $row->amount,
                'narration' => $row->narration,
                'status' => $row->status,
                'accountCenterID' => $row->accountCenterID,
                'payrecVoucherTypeID' => $row->payrecVoucherTypeID,
                'version' => $row->version,
            ];
        }

        usort($items, static fn ($a, $b) => strcmp((string) $a['date'], (string) $b['date']));

        $total = count($items);
        $lastPage = (int) ceil($total / $perPage);
        $offset = ($page - 1) * $perPage;
        $paged = array_slice($items, $offset, $perPage);

        return response()->json([
            'data' => array_values($paged),
            'meta' => [
                'total' => $total,
                'per_page' => $perPage,
                'current_page' => $page,
                'last_page' => max(1, $lastPage),
            ],
        ]);
    }

    public function accounts(Request $request): JsonResponse
    {
        $request->validate([
            'group' => ['required', 'string', 'in:E,S,D,B'],
        ]);

        $group = $request->input('group');

        $accounts = match ($group) {
            'E' => EmpMaster::query()
                ->where('status', '!=', EmpMaster::STATUS_DELETED)
                ->orderBy('empFirstName')
                ->get()
                ->map(fn (EmpMaster $row) => [
                    'id' => $row->empID,
                    'name' => trim(implode(' ', array_filter([$row->empFirstName, $row->empFatherName, $row->empLastName]))),
                ]),
            'S' => SupplierMaster::query()
                ->where('status', '!=', SupplierMaster::STATUS_DELETED)
                ->orderBy('SupplierName')
                ->get()
                ->map(fn (SupplierMaster $row) => [
                    'id' => $row->SupplierID,
                    'name' => $row->SupplierName,
                ]),
            'D' => DoctorMaster::query()
                ->where('status', '!=', DoctorMaster::STATUS_DELETED)
                ->orderBy('doctorName')
                ->get()
                ->map(fn (DoctorMaster $row) => [
                    'id' => $row->doctorID,
                    'name' => $row->doctorName,
                ]),
            'B' => BankMaster::query()
                ->where('status', '!=', BankMaster::STATUS_DELETED)
                ->orderBy('bankName')
                ->get()
                ->map(fn (BankMaster $row) => [
                    'id' => $row->bankID,
                    'name' => $row->bankName,
                ]),
        };

        return response()->json(['accounts' => $accounts]);
    }

    public function show(string $type, int $id): JsonResponse
    {
        $result = $this->findVoucher($type, $id);

        if ($result === null) {
            return response()->json(['message' => 'Voucher not found.'], 404);
        }

        [$model, $payReceiveFlag] = $result;

        return response()->json([
            'voucher' => $model,
            'accountName' => $this->accountName($model->accountGroup, $model->accountID),
            'payReceiveFlag' => $payReceiveFlag,
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'payReceiveFlag' => ['required', 'integer', 'in:1,2'],
            'accountGroup' => ['required', 'string', 'in:E,S,D,B'],
            'accountID' => ['required', 'integer'],
            'voucherDate' => ['required', 'date'],
            'cashBankFlag' => ['required', 'integer', 'in:1,2'],
            'amount' => ['required', 'numeric', 'min:0'],
            'narration' => ['nullable', 'string', 'max:100'],
            'billNo' => ['nullable', 'string'],
            'bankID' => ['nullable', 'integer'],
            'chequeNo' => ['nullable', 'string', 'max:15'],
            'chequeDate' => ['nullable', 'date'],
            'payrecVoucherTypeID' => ['nullable', 'integer', 'exists:voucher_particular_master,voucherParticularID'],
            'isVehicleVoucher' => ['nullable', 'boolean'],
            'vehicleNo' => ['nullable', 'string', 'max:20'],
            'accountCenterID' => ['nullable', 'integer'],
            'status' => ['nullable', 'integer', 'in:0,1'],
        ]);

        $user = $request->user();
        $isPay = (int) $data['payReceiveFlag'] === 1;

        if ($isPay) {
            $lastId = (int) (PayVoucherMaster::max('payID') ?? 0);
            $voucher = PayVoucherMaster::create([
                'accountCenterID' => $data['accountCenterID'] ?? $user?->centerID ?? 1,
                'voucherNo' => sprintf('%010d', $lastId + 1),
                'voucherDate' => $data['voucherDate'],
                'payrecVoucherTypeID' => $data['payrecVoucherTypeID'] ?? null,
                'isVehicleVoucher' => (int) ($data['isVehicleVoucher'] ?? false),
                'vehicleNo' => $data['vehicleNo'] ?? null,
                'accountGroup' => $data['accountGroup'],
                'accountID' => $data['accountID'],
                'cashBankFlag' => $data['cashBankFlag'],
                'billNo' => $data['billNo'] ?? null,
                'amount' => $data['amount'],
                'narration' => $data['narration'] ?? null,
                'bankID' => $data['bankID'] ?? null,
                'chequeNo' => $data['chequeNo'] ?? null,
                'chequeDate' => $data['chequeDate'] ?? null,
                'isRTGS' => 0,
                'status' => $data['status'] ?? PayVoucherMaster::STATUS_ACTIVE,
                'version' => 1,
                'createdUser' => $user?->id,
                'createdDateTime' => now(),
                'modifiedUser' => $user?->id,
                'modifiedDateTime' => now(),
            ]);

            ActivityLogger::record('CREATE', 'OFFICE_PAY_RECEIVE_VOUCHER', $user?->id, 'pay_voucher', $voucher->payID, 'Payment voucher created');

            return response()->json(['voucher' => $voucher, 'payReceiveFlag' => 1], 201);
        }

        $voucher = ReceiveVoucherMaster::create([
            'receiveDate' => $data['voucherDate'],
            'payrecVoucherTypeID' => $data['payrecVoucherTypeID'] ?? null,
            'isVehicleVoucher' => (int) ($data['isVehicleVoucher'] ?? false),
            'vehicleNo' => $data['vehicleNo'] ?? null,
            'accountGroup' => $data['accountGroup'],
            'accountID' => $data['accountID'],
            'cashBankFlag' => $data['cashBankFlag'],
            'billNo' => $data['billNo'] ?? null,
            'amount' => $data['amount'],
            'narration' => $data['narration'] ?? null,
            'bankID' => $data['bankID'] ?? null,
            'chequeNo' => $data['chequeNo'] ?? null,
            'chequeDate' => $data['chequeDate'] ?? null,
            'accountCenterID' => $data['accountCenterID'] ?? $user?->centerID ?? 1,
            'status' => $data['status'] ?? ReceiveVoucherMaster::STATUS_ACTIVE,
            'version' => 1,
            'createdUser' => $user?->id,
            'createdDateTime' => now(),
            'modifiedUser' => $user?->id,
            'modifiedDateTime' => now(),
        ]);

        ActivityLogger::record('CREATE', 'OFFICE_PAY_RECEIVE_VOUCHER', $user?->id, 'receive_voucher', $voucher->receiveID, 'Receive voucher created');

        return response()->json(['voucher' => $voucher, 'payReceiveFlag' => 2], 201);
    }

    public function update(string $type, int $id, Request $request): JsonResponse
    {
        $data = $request->validate([
            'accountGroup' => ['sometimes', 'string', 'in:E,S,D,B'],
            'accountID' => ['sometimes', 'integer'],
            'voucherDate' => ['sometimes', 'date'],
            'cashBankFlag' => ['sometimes', 'integer', 'in:1,2'],
            'amount' => ['sometimes', 'numeric', 'min:0'],
            'narration' => ['nullable', 'string', 'max:100'],
            'billNo' => ['nullable', 'string'],
            'bankID' => ['nullable', 'integer'],
            'chequeNo' => ['nullable', 'string', 'max:15'],
            'chequeDate' => ['nullable', 'date'],
            'payrecVoucherTypeID' => ['nullable', 'integer', 'exists:voucher_particular_master,voucherParticularID'],
            'isVehicleVoucher' => ['nullable', 'boolean'],
            'vehicleNo' => ['nullable', 'string', 'max:20'],
            'accountCenterID' => ['nullable', 'integer'],
            'status' => ['nullable', 'integer', 'in:0,1'],
            'version' => ['required', 'integer', 'min:1'],
        ]);

        $result = $this->findVoucher($type, $id);

        if ($result === null) {
            return response()->json(['message' => 'Voucher not found.'], 404);
        }

        [$model, $payReceiveFlag] = $result;

        if ((int) ($data['version'] ?? 0) !== (int) $model->version) {
            return response()->json([
                'message' => 'This record was modified by another user while you were editing it. Your changes were not saved.',
                'voucher' => $model->fresh(),
            ], 409);
        }

        $before = $model->toArray();

        $isPay = $payReceiveFlag === 1;
        $updates = [];

        if (array_key_exists('accountGroup', $data)) {
            $updates['accountGroup'] = $data['accountGroup'];
        }
        if (array_key_exists('accountID', $data)) {
            $updates['accountID'] = $data['accountID'];
        }
        if (array_key_exists('voucherDate', $data)) {
            if ($isPay) {
                $updates['voucherDate'] = $data['voucherDate'];
            } else {
                $updates['receiveDate'] = $data['voucherDate'];
            }
        }
        if (array_key_exists('cashBankFlag', $data)) {
            $updates['cashBankFlag'] = $data['cashBankFlag'];
        }
        if (array_key_exists('amount', $data)) {
            $updates['amount'] = $data['amount'];
        }
        if (array_key_exists('narration', $data)) {
            $updates['narration'] = $data['narration'];
        }
        if (array_key_exists('billNo', $data)) {
            $updates['billNo'] = $data['billNo'];
        }
        if (array_key_exists('bankID', $data)) {
            $updates['bankID'] = $data['bankID'];
        }
        if (array_key_exists('chequeNo', $data)) {
            $updates['chequeNo'] = $data['chequeNo'];
        }
        if (array_key_exists('chequeDate', $data)) {
            $updates['chequeDate'] = $data['chequeDate'];
        }
        if (array_key_exists('payrecVoucherTypeID', $data)) {
            $updates['payrecVoucherTypeID'] = $data['payrecVoucherTypeID'];
        }
        if (array_key_exists('isVehicleVoucher', $data)) {
            $updates['isVehicleVoucher'] = (int) $data['isVehicleVoucher'];
        }
        if (array_key_exists('vehicleNo', $data)) {
            $updates['vehicleNo'] = $data['vehicleNo'];
        }
        if (array_key_exists('accountCenterID', $data)) {
            if ($isPay) {
                $updates['accountCenterID'] = $data['accountCenterID'];
            } else {
                $updates['accountCenterID'] = $data['accountCenterID'];
            }
        }
        if (array_key_exists('status', $data)) {
            $updates['status'] = $data['status'];
        }

        $updates['modifiedUser'] = $request->user()?->id;
        $updates['modifiedDateTime'] = now();
        $updates['version'] = (int) $model->version + 1;

        $model->update($updates);
        $model->refresh();

        ActivityLogger::record('UPDATE', 'OFFICE_PAY_RECEIVE_VOUCHER', $request->user()?->id, $isPay ? 'pay_voucher' : 'receive_voucher', $id, 'Voucher updated', $before, $model->toArray());

        return response()->json(['voucher' => $model, 'payReceiveFlag' => $payReceiveFlag]);
    }

    public function destroy(string $type, int $id): JsonResponse
    {
        $result = $this->findVoucher($type, $id);

        if ($result === null) {
            return response()->json(['message' => 'Voucher not found.'], 404);
        }

        [$model, $payReceiveFlag] = $result;

        $model->update([
            'status' => $payReceiveFlag === 1 ? PayVoucherMaster::STATUS_INACTIVE : ReceiveVoucherMaster::STATUS_INACTIVE,
            'modifiedUser' => request()->user()?->id,
            'modifiedDateTime' => now(),
            'version' => (int) $model->version + 1,
        ]);

        ActivityLogger::record('DELETE', 'OFFICE_PAY_RECEIVE_VOUCHER', request()->user()?->id, $payReceiveFlag === 1 ? 'pay_voucher' : 'receive_voucher', $id, 'Voucher soft-deleted');

        return response()->json(['message' => 'Voucher deleted.']);
    }

    private function findVoucher(string $type, int $id): ?array
    {
        if ($type === 'pay' || $type === '1') {
            $model = PayVoucherMaster::query()->find($id);

            return $model ? [$model, 1] : null;
        }

        if ($type === 'receive' || $type === '2') {
            $model = ReceiveVoucherMaster::query()->find($id);

            return $model ? [$model, 2] : null;
        }

        return null;
    }

    private function accountName(?string $group, ?int $id): ?string
    {
        if ($group === null || $id === null) {
            return null;
        }

        return match ($group) {
            'E' => optional(EmpMaster::query()->find($id), fn (EmpMaster $row) => trim(implode(' ', array_filter([$row->empFirstName, $row->empFatherName, $row->empLastName])))),
            'S' => SupplierMaster::query()->find($id)?->SupplierName,
            'D' => DoctorMaster::query()->find($id)?->doctorName,
            'B' => BankMaster::query()->find($id)?->bankName,
            default => null,
        };
    }
}
