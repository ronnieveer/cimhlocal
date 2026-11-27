<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\PatientLeave;
use App\Services\ActivityLogger;
use App\Services\CimhTableFilterFactory;
use App\Services\CimhTableList;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PatientLeaveController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $builder = PatientLeave::query()
            ->where('status', '!=', PatientLeave::STATUS_DELETED)
            ->with(['patient' => fn ($q) => $q->select('patientID', 'firstName', 'middleName', 'surname'), 'modifiedBy' => fn ($q) => $q->select('id', 'user_name')]);

        $payload = CimhTableList::make($builder, [
            'primaryKey' => 'patientLeaveID',
            'sortColumns' => [
                'patientLeaveID' => 'patientLeaveID',
                'patientID' => 'patientID',
                'shiftTo' => 'shiftTo',
                'fromDate' => 'fromDate',
                'toDate' => 'toDate',
                'status' => 'status',
                'createdDateTime' => 'createdDateTime',
                'modifiedDateTime' => 'modifiedDateTime',
                'modifiedUser' => 'modifiedUser',
            ],
            'defaultSort' => ['patientLeaveID', 'desc'],
            'select' => [
                'patientLeaveID',
                'patientID',
                'shiftTo',
                'fromDate',
                'toDate',
                'remark',
                'status',
                'version',
                'createdUser',
                'createdDateTime',
                'modifiedUser',
                'modifiedDateTime',
            ],
            'searchable' => ['shiftTo', 'remark'],
            'filters' => CimhTableFilterFactory::make([
                'status' => ['type' => 'exact', 'column' => 'status'],
                'patientLeaveID' => ['type' => 'text', 'column' => 'patientLeaveID'],
                'modifiedUser' => ['type' => 'in', 'column' => 'modifiedUser'],
            ]),
        ])->respond($request);

        return response()->json($payload);
    }

    public function show(PatientLeave $leave): JsonResponse
    {
        $leave->load(['patient', 'modifiedBy']);

        return response()->json(['leave' => $leave]);
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'patientID' => ['required', 'integer'],
            'shiftTo' => ['required', 'string', 'max:60'],
            'fromDate' => ['required', 'date'],
            'toDate' => ['required', 'date'],
            'remark' => ['nullable', 'string'],
            'status' => ['nullable', 'integer', 'in:0,1'],
        ]);

        $leave = PatientLeave::create($data + [
            'status' => $data['status'] ?? 1,
            'createdUser' => $request->user()->id,
            'createdDateTime' => now(),
            'modifiedUser' => $request->user()->id,
            'modifiedDateTime' => now(),
        ]);

        ActivityLogger::record('CREATE', 'PATIENT_LEAVE', $request->user()->id, 'patientLeave', $leave->patientLeaveID, 'Patient leave created.');

        $leave->refresh();
        $leave->load(['patient', 'modifiedBy']);

        return response()->json(['leave' => $leave], 201);
    }

    public function update(Request $request, PatientLeave $leave): JsonResponse
    {
        $data = $request->validate([
            'patientID' => ['required', 'integer'],
            'shiftTo' => ['required', 'string', 'max:60'],
            'fromDate' => ['required', 'date'],
            'toDate' => ['required', 'date'],
            'remark' => ['nullable', 'string'],
            'status' => ['nullable', 'integer', 'in:0,1'],
            'version' => ['required', 'integer', 'min:1'],
        ]);

        $leave->update($data + [
            'modifiedUser' => $request->user()->id,
            'modifiedDateTime' => now(),
        ]);

        ActivityLogger::record('UPDATE', 'PATIENT_LEAVE', $request->user()->id, 'patientLeave', $leave->patientLeaveID, 'Patient leave updated.');

        return response()->json(['leave' => $leave->fresh(['patient', 'modifiedBy'])]);
    }

    public function destroy(PatientLeave $leave): JsonResponse
    {
        ActivityLogger::record('DELETE', 'PATIENT_LEAVE', request()->user()->id, 'patientLeave', $leave->patientLeaveID, 'Patient leave soft-deleted.');

        $leave->update([
            'status' => PatientLeave::STATUS_DELETED,
            'modifiedUser' => request()->user()->id,
            'modifiedDateTime' => now(),
        ]);

        return response()->json(['message' => 'Patient leave deleted.']);
    }
}
