<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\DoctorMaster;
use App\Services\ActivityLogger;
use App\Services\CimhTableFilterFactory;
use App\Services\CimhTableList;
use App\Services\OptimisticRecordUpdater;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class DoctorMasterController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $builder = DoctorMaster::query()
            ->where('status', '!=', DoctorMaster::STATUS_DELETED)
            ->with([
                'modifiedBy' => fn ($q) => $q->select('id', 'user_name'),
            ]);

        $payload = CimhTableList::make($builder, [
            'primaryKey' => 'doctorID',
            'sortColumns' => [
                'doctorID' => 'doctorID',
                'doctorName' => 'doctorName',
                'status' => 'status',
                'createdDateTime' => 'createdDateTime',
                'modifiedDateTime' => 'modifiedDateTime',
                'modifiedUser' => 'modifiedUser',
            ],
            'defaultSort' => ['doctorID', 'desc'],
            'select' => [
                'doctorID',
                'doctorName',
                'status',
                'version',
                'createdUser',
                'createdDateTime',
                'modifiedUser',
                'modifiedDateTime',
            ],
            'searchable' => ['doctorName'],
            'filters' => CimhTableFilterFactory::make([
                'status' => ['type' => 'exact', 'column' => 'status'],
                'doctorID' => ['type' => 'text', 'column' => 'doctorID'],
                'doctorName' => ['type' => 'text', 'column' => 'doctorName'],
                'modifiedUser' => ['type' => 'in', 'column' => 'modifiedUser'],
            ]),
        ])->respond($request);

        return response()->json($payload);
    }

    public function show(DoctorMaster $doctor): JsonResponse
    {
        return response()->json(['doctor' => $doctor]);
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'doctorName' => ['required', 'string', 'max:30', 'regex:/^[A-Za-z ]+$/', 'unique:doctor_master,doctorName'],
            'status' => ['nullable', 'integer', 'in:0,1'],
        ]);

        $doctor = DoctorMaster::create($data + [
            'status' => $data['status'] ?? 1,
            'createdUser' => $request->user()->id,
            'createdDateTime' => now(),
            'modifiedUser' => $request->user()->id,
            'modifiedDateTime' => now(),
        ]);

        ActivityLogger::record('CREATE', 'DOCTOR_MASTER', $request->user()->id, 'doctor', $doctor->doctorID, 'Doctor created: '.$doctor->doctorName);

        $doctor->refresh();

        return response()->json(['doctor' => $doctor], 201);
    }

    public function update(Request $request, DoctorMaster $doctor): JsonResponse
    {
        $data = $request->validate([
            'doctorName' => ['required', 'string', 'max:30', 'regex:/^[A-Za-z ]+$/', 'unique:doctor_master,doctorName,'.$doctor->doctorID.',doctorID'],
            'status' => ['nullable', 'integer', 'in:0,1'],
            'version' => ['required', 'integer', 'min:1'],
        ]);

        $result = app(OptimisticRecordUpdater::class)->update(
            $doctor,
            [
                'doctorName' => $data['doctorName'],
                'status' => $data['status'] ?? $doctor->status,
            ],
            ['doctorName', 'status'],
            (int) $data['version'],
            $request->user()->id,
        );

        if ($result['conflict']) {
            return response()->json([
                'message' => 'This record was modified by another user while you were editing it. Your changes were not saved.',
                'doctor' => $doctor->fresh(),
            ], 409);
        }

        if (! $result['changed']) {
            return response()->json([
                'doctor' => $result['record'],
                'changed' => false,
                'message' => 'No changes to save.',
            ]);
        }

        ActivityLogger::record(
            'UPDATE',
            'DOCTOR_MASTER',
            $request->user()->id,
            'doctor',
            $doctor->doctorID,
            'Doctor updated: '.$doctor->doctorName,
            $result['changes']['old'],
            $result['changes']['new'],
        );

        return response()->json(['doctor' => $result['record']]);
    }

    public function destroy(Request $request, DoctorMaster $doctor): JsonResponse
    {
        ActivityLogger::record('DELETE', 'DOCTOR_MASTER', $request->user()->id, 'doctor', $doctor->doctorID, 'Doctor soft-deleted: '.$doctor->doctorName);

        $doctor->update([
            'status' => DoctorMaster::STATUS_INACTIVE,
            'modifiedUser' => $request->user()->id,
            'modifiedDateTime' => now(),
        ]);

        return response()->json(['message' => 'Doctor deleted.']);
    }
}
