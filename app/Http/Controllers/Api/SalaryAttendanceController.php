<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\EmpAttendance;
use App\Models\EmpMaster;
use App\Services\ActivityLogger;
use App\Services\CimhTableList;
use App\Services\OptimisticRecordUpdater;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class SalaryAttendanceController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $builder = EmpAttendance::query()
            ->where('status', '!=', EmpAttendance::STATUS_DELETED)
            ->with([
                'modifiedBy' => fn ($q) => $q->select('id', 'user_name'),
                'employee' => fn ($q) => $q->select('empID', 'empCode', 'empFirstName', 'empLastName'),
            ]);

        $payload = CimhTableList::make($builder, [
            'primaryKey' => 'empAttendanceID',
            'sortColumns' => [
                'empAttendanceID' => 'empAttendanceID',
                'empID' => 'empID',
                'fromDate' => 'fromDate',
                'lateMarks' => 'lateMarks',
                'status' => 'status',
                'modifiedDateTime' => 'modifiedDateTime',
            ],
            'defaultSort' => ['empAttendanceID', 'desc'],
            'select' => [
                'empAttendanceID',
                'empID',
                'fromDate',
                'lateMarks',
                'remark',
                'status',
                'version',
                'createdUser',
                'createdDateTime',
                'modifiedUser',
                'modifiedDateTime',
            ],
            'searchable' => ['empID'],
            'filters' => [
                'status' => fn ($q, $value) => $q->where('status', (int) $value),
            ],
        ])->respond($request);

        return response()->json($payload);
    }

    public function show(EmpAttendance $attendance): JsonResponse
    {
        return response()->json(['attendance' => $attendance->load(['employee'])]);
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'empID' => ['required', 'integer', 'exists:emp_master,empID'],
            'fromDate' => ['required', 'date'],
            'lateMarks' => ['nullable', 'integer', 'min:0'],
            'remark' => ['nullable', 'string', 'max:255'],
            'status' => ['nullable', 'integer', 'in:0,1'],
        ]);

        $attendance = EmpAttendance::create($data + [
            'lateMarks' => $data['lateMarks'] ?? 0,
            'status' => $data['status'] ?? 1,
            'createdUser' => $request->user()->id,
            'createdDateTime' => now(),
            'modifiedUser' => $request->user()->id,
            'modifiedDateTime' => now(),
        ]);

        ActivityLogger::record('CREATE', 'EMP_ATTENDANCE', $request->user()->id, 'emp_attendance', $attendance->empAttendanceID, 'Late-mark attendance record created for employee '.$attendance->empID);

        $attendance->refresh();

        return response()->json(['attendance' => $attendance->load(['employee'])], 201);
    }

    public function update(Request $request, EmpAttendance $attendance): JsonResponse
    {
        $data = $request->validate([
            'empID' => ['required', 'integer', 'exists:emp_master,empID'],
            'fromDate' => ['required', 'date'],
            'lateMarks' => ['nullable', 'integer', 'min:0'],
            'remark' => ['nullable', 'string', 'max:255'],
            'status' => ['nullable', 'integer', 'in:0,1'],
            'version' => ['required', 'integer', 'min:1'],
        ]);

        $result = app(OptimisticRecordUpdater::class)->update(
            $attendance,
            [
                'empID' => $data['empID'],
                'fromDate' => $data['fromDate'],
                'lateMarks' => $data['lateMarks'] ?? $attendance->lateMarks,
                'remark' => $data['remark'] ?? $attendance->remark,
                'status' => $data['status'] ?? $attendance->status,
            ],
            ['empID', 'fromDate', 'lateMarks', 'remark', 'status'],
            (int) $data['version'],
            $request->user()->id,
        );

        if ($result['conflict']) {
            return response()->json([
                'message' => 'This record was modified by another user while you were editing it. Your changes were not saved.',
                'attendance' => $attendance->fresh()->load(['employee']),
            ], 409);
        }

        if (! $result['changed']) {
            return response()->json([
                'attendance' => $result['record'],
                'changed' => false,
                'message' => 'No changes to save.',
            ]);
        }

        ActivityLogger::record(
            'UPDATE',
            'EMP_ATTENDANCE',
            $request->user()->id,
            'emp_attendance',
            $attendance->empAttendanceID,
            'Late-mark attendance record updated for employee '.$attendance->empID,
            $result['changes']['old'],
            $result['changes']['new'],
        );

        return response()->json(['attendance' => $result['record']->load(['employee'])]);
    }

    public function destroy(Request $request, EmpAttendance $attendance): JsonResponse
    {
        ActivityLogger::record('DELETE', 'EMP_ATTENDANCE', $request->user()->id, 'emp_attendance', $attendance->empAttendanceID, 'Late-mark attendance record soft-deleted for employee '.$attendance->empID);

        $attendance->update([
            'status' => EmpAttendance::STATUS_INACTIVE,
            'modifiedUser' => $request->user()->id,
            'modifiedDateTime' => now(),
        ]);

        return response()->json(['message' => 'Attendance record deleted.']);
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
