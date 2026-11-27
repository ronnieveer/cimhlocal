<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\EmpMaster;
use App\Models\LeaveApplicationDetail;
use App\Models\LeaveTypeMaster;
use App\Services\ActivityLogger;
use App\Services\CimhTableList;
use App\Services\OptimisticRecordUpdater;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class SalaryLeaveDetailsController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $builder = LeaveApplicationDetail::query()
            ->where('status', '!=', LeaveApplicationDetail::STATUS_DELETED)
            ->with([
                'modifiedBy' => fn ($q) => $q->select('id', 'user_name'),
                'employee' => fn ($q) => $q->select('empID', 'empCode', 'empFirstName', 'empLastName'),
                'leaveType' => fn ($q) => $q->select('leaveTypeID', 'leaveTypeName'),
            ]);

        $payload = CimhTableList::make($builder, [
            'primaryKey' => 'leaveAppID',
            'sortColumns' => [
                'leaveAppID' => 'leaveAppID',
                'empID' => 'empID',
                'leaveTypeID' => 'leaveTypeID',
                'fromDate' => 'fromDate',
                'toDate' => 'toDate',
                'status' => 'status',
                'modifiedDateTime' => 'modifiedDateTime',
            ],
            'defaultSort' => ['leaveAppID', 'desc'],
            'select' => [
                'leaveAppID',
                'empID',
                'leaveTypeID',
                'fromDate',
                'toDate',
                'totalLeaves',
                'leaveDays',
                'pendingCL',
                'clGiven',
                'noOfDays',
                'remark',
                'status',
                'version',
                'createdUser',
                'createdDateTime',
                'modifiedUser',
                'modifiedDateTime',
            ],
            'searchable' => ['empID', 'leaveTypeID'],
            'filters' => [
                'status' => fn ($q, $value) => $q->where('status', (int) $value),
            ],
        ])->respond($request);

        return response()->json($payload);
    }

    public function show(LeaveApplicationDetail $leaveApplication): JsonResponse
    {
        return response()->json(['leaveApplication' => $leaveApplication->load(['employee', 'leaveType'])]);
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'empID' => ['required', 'integer', 'exists:emp_master,empID'],
            'leaveTypeID' => ['required', 'integer', 'exists:leavetype_master,leaveTypeID'],
            'fromDate' => ['required', 'date'],
            'toDate' => ['required', 'date', 'after_or_equal:fromDate'],
            'totalLeaves' => ['nullable', 'integer', 'min:0'],
            'leaveDays' => ['nullable', 'numeric', 'min:0'],
            'pendingCL' => ['nullable', 'numeric', 'min:0'],
            'clGiven' => ['nullable', 'numeric', 'min:0'],
            'noOfDays' => ['nullable', 'numeric', 'min:0'],
            'remark' => ['nullable', 'string', 'max:100'],
            'status' => ['nullable', 'integer', 'in:0,1'],
        ]);

        $leaveApplication = LeaveApplicationDetail::create($data + [
            'totalLeaves' => $data['totalLeaves'] ?? 0,
            'leaveDays' => $data['leaveDays'] ?? 0,
            'pendingCL' => $data['pendingCL'] ?? 0,
            'clGiven' => $data['clGiven'] ?? 0,
            'noOfDays' => $data['noOfDays'] ?? 0,
            'status' => $data['status'] ?? 1,
            'createdUser' => $request->user()->id,
            'createdDateTime' => now(),
            'modifiedUser' => $request->user()->id,
            'modifiedDateTime' => now(),
        ]);

        ActivityLogger::record('CREATE', 'EMP_LEAVE_DETAILS', $request->user()->id, 'leave_application', $leaveApplication->leaveAppID, 'Leave application created for employee '.$leaveApplication->empID);

        $leaveApplication->refresh();

        return response()->json(['leaveApplication' => $leaveApplication->load(['employee', 'leaveType'])], 201);
    }

    public function update(Request $request, LeaveApplicationDetail $leaveApplication): JsonResponse
    {
        $data = $request->validate([
            'empID' => ['required', 'integer', 'exists:emp_master,empID'],
            'leaveTypeID' => ['required', 'integer', 'exists:leavetype_master,leaveTypeID'],
            'fromDate' => ['required', 'date'],
            'toDate' => ['required', 'date', 'after_or_equal:fromDate'],
            'totalLeaves' => ['nullable', 'integer', 'min:0'],
            'leaveDays' => ['nullable', 'numeric', 'min:0'],
            'pendingCL' => ['nullable', 'numeric', 'min:0'],
            'clGiven' => ['nullable', 'numeric', 'min:0'],
            'noOfDays' => ['nullable', 'numeric', 'min:0'],
            'remark' => ['nullable', 'string', 'max:100'],
            'status' => ['nullable', 'integer', 'in:0,1'],
            'version' => ['required', 'integer', 'min:1'],
        ]);

        $result = app(OptimisticRecordUpdater::class)->update(
            $leaveApplication,
            [
                'empID' => $data['empID'],
                'leaveTypeID' => $data['leaveTypeID'],
                'fromDate' => $data['fromDate'],
                'toDate' => $data['toDate'],
                'totalLeaves' => $data['totalLeaves'] ?? $leaveApplication->totalLeaves,
                'leaveDays' => $data['leaveDays'] ?? $leaveApplication->leaveDays,
                'pendingCL' => $data['pendingCL'] ?? $leaveApplication->pendingCL,
                'clGiven' => $data['clGiven'] ?? $leaveApplication->clGiven,
                'noOfDays' => $data['noOfDays'] ?? $leaveApplication->noOfDays,
                'remark' => $data['remark'] ?? $leaveApplication->remark,
                'status' => $data['status'] ?? $leaveApplication->status,
            ],
            ['empID', 'leaveTypeID', 'fromDate', 'toDate', 'totalLeaves', 'leaveDays', 'pendingCL', 'clGiven', 'noOfDays', 'remark', 'status'],
            (int) $data['version'],
            $request->user()->id,
        );

        if ($result['conflict']) {
            return response()->json([
                'message' => 'This record was modified by another user while you were editing it. Your changes were not saved.',
                'leaveApplication' => $leaveApplication->fresh()->load(['employee', 'leaveType']),
            ], 409);
        }

        if (! $result['changed']) {
            return response()->json([
                'leaveApplication' => $result['record'],
                'changed' => false,
                'message' => 'No changes to save.',
            ]);
        }

        ActivityLogger::record(
            'UPDATE',
            'EMP_LEAVE_DETAILS',
            $request->user()->id,
            'leave_application',
            $leaveApplication->leaveAppID,
            'Leave application updated for employee '.$leaveApplication->empID,
            $result['changes']['old'],
            $result['changes']['new'],
        );

        return response()->json(['leaveApplication' => $result['record']->load(['employee', 'leaveType'])]);
    }

    public function destroy(Request $request, LeaveApplicationDetail $leaveApplication): JsonResponse
    {
        ActivityLogger::record('DELETE', 'EMP_LEAVE_DETAILS', $request->user()->id, 'leave_application', $leaveApplication->leaveAppID, 'Leave application soft-deleted for employee '.$leaveApplication->empID);

        $leaveApplication->update([
            'status' => LeaveApplicationDetail::STATUS_INACTIVE,
            'modifiedUser' => $request->user()->id,
            'modifiedDateTime' => now(),
        ]);

        return response()->json(['message' => 'Leave application deleted.']);
    }

    public function dependencies(): JsonResponse
    {
        $employees = EmpMaster::query()
            ->where('status', EmpMaster::STATUS_ACTIVE)
            ->orderBy('empFirstName')
            ->get(['empID', 'empCode', 'empFirstName', 'empLastName', 'status']);

        $leaveTypes = LeaveTypeMaster::query()
            ->where('status', LeaveTypeMaster::STATUS_ACTIVE)
            ->orderBy('leaveTypeName')
            ->get(['leaveTypeID', 'leaveTypeName', 'status']);

        return response()->json(['employees' => $employees, 'leaveTypes' => $leaveTypes]);
    }
}
