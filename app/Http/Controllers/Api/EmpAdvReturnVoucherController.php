<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\EmpAdvReturnVoucher;
use App\Models\EmpMaster;
use App\Services\ActivityLogger;
use App\Services\CimhTableFilterFactory;
use App\Services\CimhTableList;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class EmpAdvReturnVoucherController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $builder = EmpAdvReturnVoucher::query()
            ->where('status', '!=', EmpAdvReturnVoucher::STATUS_DELETED)
            ->with([
                'employee' => fn ($q) => $q->select('empID', 'empFirstName', 'empLastName'),
                'employee.activeWorkDetail' => fn ($q) => $q->select('empID', 'empWorkDetailID', 'centerID'),
                'employee.activeWorkDetail.center' => fn ($q) => $q->select('centerID', 'centerName'),
                'modifiedBy' => fn ($q) => $q->select('id', 'user_name'),
            ]);

        $payload = CimhTableList::make($builder, [
            'primaryKey' => 'advReturnVoucherID',
            'sortColumns' => [
                'advReturnVoucherID' => 'advReturnVoucherID',
                'empID' => 'empID',
                'voucherDate' => 'voucherDate',
                'voucherAmount' => 'voucherAmount',
                'status' => 'status',
                'createdDateTime' => 'createdDateTime',
                'modifiedDateTime' => 'modifiedDateTime',
                'modifiedUser' => 'modifiedUser',
            ],
            'defaultSort' => ['advReturnVoucherID', 'desc'],
            'select' => [
                'advReturnVoucherID',
                'empID',
                'voucherDate',
                'paymentType',
                'bankName',
                'chequeNo',
                'chequeDate',
                'voucherAmount',
                'remarks',
                'status',
                'version',
                'createdUser',
                'createdDateTime',
                'modifiedUser',
                'modifiedDateTime',
            ],
            'searchable' => ['remarks', 'bankName'],
            'filters' => CimhTableFilterFactory::make([
                'status' => ['type' => 'exact', 'column' => 'status'],
                'empID' => ['type' => 'exact', 'column' => 'empID'],
                'paymentType' => ['type' => 'exact', 'column' => 'paymentType'],
                'advReturnVoucherID' => ['type' => 'text', 'column' => 'advReturnVoucherID'],
                'modifiedUser' => ['type' => 'in', 'column' => 'modifiedUser'],
            ]),
        ])->respond($request);

        foreach ($payload['data'] as $row) {
            $row->employeeName = $this->employeeName($row->employee);
            $row->centerName = $row->employee?->activeWorkDetail?->center?->centerName ?? '—';
            $row->paymentTypeLabel = $this->paymentTypeLabel((int) $row->paymentType);
        }

        return response()->json($payload);
    }

    public function show(EmpAdvReturnVoucher $voucher): JsonResponse
    {
        $voucher->load(['employee', 'modifiedBy']);

        return response()->json(['voucher' => $voucher]);
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'empID' => ['required', 'integer'],
            'voucherDate' => ['required', 'date'],
            'paymentType' => ['required', 'integer', 'in:1,2,3'],
            'bankName' => ['nullable', 'string', 'max:100'],
            'chequeNo' => ['nullable', 'string', 'max:20'],
            'chequeDate' => ['nullable', 'date'],
            'voucherAmount' => ['required', 'numeric', 'min:0'],
            'remarks' => ['nullable', 'string'],
            'status' => ['nullable', 'integer', 'in:0,1'],
        ]);

        $voucher = EmpAdvReturnVoucher::create($data + [
            'status' => $data['status'] ?? 1,
            'createdUser' => $request->user()->id,
            'createdDateTime' => now(),
            'modifiedUser' => $request->user()->id,
            'modifiedDateTime' => now(),
        ]);

        ActivityLogger::record('CREATE', 'EMP_ADV_RETURN_VOUCHER', $request->user()->id, 'empAdvReturnVoucher', $voucher->advReturnVoucherID, 'Employee advance return voucher created.');

        $voucher->refresh();
        $voucher->load(['employee', 'modifiedBy']);

        return response()->json(['voucher' => $voucher], 201);
    }

    public function update(Request $request, EmpAdvReturnVoucher $voucher): JsonResponse
    {
        $data = $request->validate([
            'empID' => ['required', 'integer'],
            'voucherDate' => ['required', 'date'],
            'paymentType' => ['required', 'integer', 'in:1,2,3'],
            'bankName' => ['nullable', 'string', 'max:100'],
            'chequeNo' => ['nullable', 'string', 'max:20'],
            'chequeDate' => ['nullable', 'date'],
            'voucherAmount' => ['required', 'numeric', 'min:0'],
            'remarks' => ['nullable', 'string'],
            'status' => ['nullable', 'integer', 'in:0,1'],
            'version' => ['required', 'integer', 'min:1'],
        ]);

        $voucher->update($data + [
            'modifiedUser' => $request->user()->id,
            'modifiedDateTime' => now(),
        ]);

        ActivityLogger::record('UPDATE', 'EMP_ADV_RETURN_VOUCHER', $request->user()->id, 'empAdvReturnVoucher', $voucher->advReturnVoucherID, 'Employee advance return voucher updated.');

        return response()->json(['voucher' => $voucher->fresh(['employee', 'modifiedBy'])]);
    }

    public function destroy(EmpAdvReturnVoucher $voucher): JsonResponse
    {
        ActivityLogger::record('DELETE', 'EMP_ADV_RETURN_VOUCHER', request()->user()->id, 'empAdvReturnVoucher', $voucher->advReturnVoucherID, 'Employee advance return voucher soft-deleted.');

        $voucher->update([
            'status' => EmpAdvReturnVoucher::STATUS_INACTIVE,
            'modifiedUser' => request()->user()->id,
            'modifiedDateTime' => now(),
        ]);

        return response()->json(['message' => 'Employee advance return voucher deleted.']);
    }

    private function employeeName(?EmpMaster $employee): string
    {
        if ($employee === null) {
            return '—';
        }

        return trim(($employee->empFirstName ?? '').' '.($employee->empLastName ?? '')) ?: "Emp #{$employee->empID}";
    }

    private function paymentTypeLabel(int $paymentType): string
    {
        return match ($paymentType) {
            2 => 'Cheque',
            3 => 'Bank Transfer',
            default => 'Cash',
        };
    }
}
