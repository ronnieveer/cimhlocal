<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\AgencyMaster;
use App\Services\ActivityLogger;
use App\Services\CimhTableFilterFactory;
use App\Services\CimhTableList;
use App\Services\OptimisticRecordUpdater;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AgencyMasterController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $builder = AgencyMaster::query()
            ->where('status', '!=', AgencyMaster::STATUS_DELETED)
            ->with([
                'modifiedBy' => fn ($q) => $q->select('id', 'user_name'),
            ]);

        $payload = CimhTableList::make($builder, [
            'primaryKey' => 'agencyID',
            'sortColumns' => [
                'agencyID' => 'agencyID',
                'agencyName' => 'agencyName',
                'city' => 'city',
                'contactPersonName' => 'contactPersonName',
                'status' => 'status',
                'createdDateTime' => 'createdDateTime',
                'modifiedDateTime' => 'modifiedDateTime',
                'modifiedUser' => 'modifiedUser',
            ],
            'defaultSort' => ['agencyID', 'desc'],
            'select' => [
                'agencyID',
                'agencyName',
                'agencyAddress',
                'city',
                'pincode',
                'contactPersonName',
                'contactPersonDesignation',
                'contactPersonPhone1',
                'contactPersonPhone2',
                'contactPersonEmail',
                'bankName',
                'branchname',
                'accno',
                'ifsccode',
                'panno',
                'adharno',
                'status',
                'version',
                'createdUser',
                'createdDateTime',
                'modifiedUser',
                'modifiedDateTime',
            ],
            'searchable' => ['agencyName', 'city', 'contactPersonName'],
            'filters' => CimhTableFilterFactory::make([
                'status' => ['type' => 'exact', 'column' => 'status'],
                'agencyID' => ['type' => 'text', 'column' => 'agencyID'],
                'agencyName' => ['type' => 'text', 'column' => 'agencyName'],
                'city' => ['type' => 'text', 'column' => 'city'],
                'contactPersonName' => ['type' => 'text', 'column' => 'contactPersonName'],
                'modifiedUser' => ['type' => 'in', 'column' => 'modifiedUser'],
            ]),
        ])->respond($request);

        return response()->json($payload);
    }

    public function show(AgencyMaster $agency): JsonResponse
    {
        return response()->json(['agency' => $agency]);
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'agencyName' => ['required', 'string', 'max:100', 'regex:/^[A-Za-z0-9\s&.\'-]+$/', 'unique:agency_master,agencyName'],
            'agencyAddress' => ['required', 'string', 'max:200'],
            'city' => ['required', 'string', 'max:50'],
            'pincode' => ['nullable', 'digits:6'],
            'contactPersonName' => ['required', 'string', 'max:100', 'regex:/^[A-Za-z\s&.\'-]+$/'],
            'contactPersonDesignation' => ['required', 'string', 'max:100', 'regex:/^[A-Za-z\s&.\'-]+$/'],
            'contactPersonPhone1' => ['nullable', 'string', 'max:20', 'regex:/^[0-9+\-\s()]{7,20}$/'],
            'contactPersonPhone2' => ['nullable', 'string', 'max:20', 'regex:/^[0-9+\-\s()]{7,20}$/'],
            'contactPersonEmail' => ['nullable', 'email', 'max:100'],
            'bankName' => ['nullable', 'string', 'max:100'],
            'branchname' => ['nullable', 'string', 'max:50'],
            'accno' => ['nullable', 'string', 'max:18', 'regex:/^\d{9,18}$/'],
            'ifsccode' => ['nullable', 'string', 'max:11', 'regex:/^[A-Z]{4}0[A-Z0-9]{6}$/i'],
            'panno' => ['nullable', 'string', 'max:10', 'regex:/^[A-Z]{5}[0-9]{4}[A-Z]$/i'],
            'adharno' => ['nullable', 'string', 'max:12', 'regex:/^\d{12}$/'],
            'status' => ['nullable', 'integer', 'in:0,1'],
        ]);

        $agency = AgencyMaster::create($data + [
            'status' => $data['status'] ?? 1,
            'createdUser' => $request->user()->id,
            'createdDateTime' => now(),
            'modifiedUser' => $request->user()->id,
            'modifiedDateTime' => now(),
        ]);

        ActivityLogger::record('CREATE', 'AGENCY_MASTER', $request->user()->id, 'agency', $agency->agencyID, 'Agency created: '.$agency->agencyName);

        $agency->refresh();

        return response()->json(['agency' => $agency], 201);
    }

    public function update(Request $request, AgencyMaster $agency): JsonResponse
    {
        $data = $request->validate([
            'agencyName' => ['required', 'string', 'max:100', 'regex:/^[A-Za-z0-9\s&.\'-]+$/', 'unique:agency_master,agencyName,'.$agency->agencyID.',agencyID'],
            'agencyAddress' => ['required', 'string', 'max:200'],
            'city' => ['required', 'string', 'max:50'],
            'pincode' => ['nullable', 'digits:6'],
            'contactPersonName' => ['required', 'string', 'max:100', 'regex:/^[A-Za-z\s&.\'-]+$/'],
            'contactPersonDesignation' => ['required', 'string', 'max:100', 'regex:/^[A-Za-z\s&.\'-]+$/'],
            'contactPersonPhone1' => ['nullable', 'string', 'max:20', 'regex:/^[0-9+\-\s()]{7,20}$/'],
            'contactPersonPhone2' => ['nullable', 'string', 'max:20', 'regex:/^[0-9+\-\s()]{7,20}$/'],
            'contactPersonEmail' => ['nullable', 'email', 'max:100'],
            'bankName' => ['nullable', 'string', 'max:100'],
            'branchname' => ['nullable', 'string', 'max:50'],
            'accno' => ['nullable', 'string', 'max:18', 'regex:/^\d{9,18}$/'],
            'ifsccode' => ['nullable', 'string', 'max:11', 'regex:/^[A-Z]{4}0[A-Z0-9]{6}$/i'],
            'panno' => ['nullable', 'string', 'max:10', 'regex:/^[A-Z]{5}[0-9]{4}[A-Z]$/i'],
            'adharno' => ['nullable', 'string', 'max:12', 'regex:/^\d{12}$/'],
            'status' => ['nullable', 'integer', 'in:0,1'],
            'version' => ['required', 'integer', 'min:1'],
        ]);

        $result = app(OptimisticRecordUpdater::class)->update(
            $agency,
            [
                'agencyName' => $data['agencyName'],
                'agencyAddress' => $data['agencyAddress'],
                'city' => $data['city'],
                'pincode' => $data['pincode'] ?? null,
                'contactPersonName' => $data['contactPersonName'],
                'contactPersonDesignation' => $data['contactPersonDesignation'],
                'contactPersonPhone1' => $data['contactPersonPhone1'] ?? null,
                'contactPersonPhone2' => $data['contactPersonPhone2'] ?? null,
                'contactPersonEmail' => $data['contactPersonEmail'] ?? null,
                'bankName' => $data['bankName'] ?? null,
                'branchname' => $data['branchname'] ?? null,
                'accno' => $data['accno'] ?? null,
                'ifsccode' => $data['ifsccode'] ?? null,
                'panno' => $data['panno'] ?? null,
                'adharno' => $data['adharno'] ?? null,
                'status' => $data['status'] ?? $agency->status,
            ],
            [
                'agencyName',
                'agencyAddress',
                'city',
                'pincode',
                'contactPersonName',
                'contactPersonDesignation',
                'contactPersonPhone1',
                'contactPersonPhone2',
                'contactPersonEmail',
                'bankName',
                'branchname',
                'accno',
                'ifsccode',
                'panno',
                'adharno',
                'status',
            ],
            (int) $data['version'],
            $request->user()->id,
        );

        if ($result['conflict']) {
            return response()->json([
                'message' => 'This record was modified by another user while you were editing it. Your changes were not saved.',
                'agency' => $agency->fresh(),
            ], 409);
        }

        if (! $result['changed']) {
            return response()->json([
                'agency' => $result['record'],
                'changed' => false,
                'message' => 'No changes to save.',
            ]);
        }

        ActivityLogger::record(
            'UPDATE',
            'AGENCY_MASTER',
            $request->user()->id,
            'agency',
            $agency->agencyID,
            'Agency updated: '.$agency->agencyName,
            $result['changes']['old'],
            $result['changes']['new'],
        );

        return response()->json(['agency' => $result['record']]);
    }

    public function destroy(Request $request, AgencyMaster $agency): JsonResponse
    {
        ActivityLogger::record('DELETE', 'AGENCY_MASTER', $request->user()->id, 'agency', $agency->agencyID, 'Agency soft-deleted: '.$agency->agencyName);

        $agency->update([
            'status' => AgencyMaster::STATUS_INACTIVE,
            'modifiedUser' => $request->user()->id,
            'modifiedDateTime' => now(),
        ]);

        return response()->json(['message' => 'Agency deleted.']);
    }
}
