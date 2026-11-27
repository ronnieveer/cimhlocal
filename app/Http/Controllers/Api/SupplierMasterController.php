<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\SupplierMaster;
use App\Services\ActivityLogger;
use App\Services\CimhTableFilterFactory;
use App\Services\CimhTableList;
use App\Services\OptimisticRecordUpdater;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class SupplierMasterController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $builder = SupplierMaster::query()
            ->where('status', '!=', SupplierMaster::STATUS_DELETED)
            ->with([
                'modifiedBy' => fn ($q) => $q->select('id', 'user_name'),
            ]);

        $payload = CimhTableList::make($builder, [
            'primaryKey' => 'SupplierID',
            'sortColumns' => [
                'SupplierID' => 'SupplierID',
                'SupplierName' => 'SupplierName',
                'City' => 'City',
                'status' => 'status',
                'createdDateTime' => 'createdDateTime',
                'modifiedDateTime' => 'modifiedDateTime',
                'modifiedUser' => 'modifiedUser',
            ],
            'defaultSort' => ['SupplierID', 'desc'],
            'select' => [
                'SupplierID',
                'SupplierName',
                'SupplierAddress',
                'City',
                'Pincode',
                'ContactPersonName',
                'ContactPersonDesignation',
                'ContactPersonPhone1',
                'ContactPersonPhone2',
                'ContactPersonEmail',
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
            'searchable' => ['SupplierName'],
            'filters' => CimhTableFilterFactory::make([
                'status' => ['type' => 'exact', 'column' => 'status'],
                'SupplierID' => ['type' => 'text', 'column' => 'SupplierID'],
                'SupplierName' => ['type' => 'text', 'column' => 'SupplierName'],
                'City' => ['type' => 'text', 'column' => 'City'],
                'ContactPersonPhone1' => ['type' => 'text', 'column' => 'ContactPersonPhone1'],
                'ContactPersonEmail' => ['type' => 'text', 'column' => 'ContactPersonEmail'],
                'modifiedUser' => ['type' => 'in', 'column' => 'modifiedUser'],
            ]),
        ])->respond($request);

        return response()->json($payload);
    }

    public function show(SupplierMaster $supplier): JsonResponse
    {
        return response()->json(['supplier' => $supplier]);
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'SupplierName' => ['required', 'string', 'max:100', 'unique:supplier_master,SupplierName'],
            'SupplierAddress' => ['required', 'string', 'max:200'],
            'City' => ['required', 'string', 'max:50'],
            'Pincode' => ['nullable', 'integer', 'min:100000', 'max:999999'],
            'ContactPersonName' => ['nullable', 'string', 'max:100'],
            'ContactPersonDesignation' => ['nullable', 'string', 'max:100'],
            'ContactPersonPhone1' => ['nullable', 'string', 'max:15', 'regex:/^[0-9+\-() ]+$/'],
            'ContactPersonPhone2' => ['nullable', 'string', 'max:15', 'regex:/^[0-9+\-() ]+$/'],
            'ContactPersonEmail' => ['nullable', 'email', 'max:100'],
            'bankName' => ['nullable', 'string', 'max:100'],
            'branchname' => ['required_with:bankName', 'nullable', 'string', 'max:50'],
            'accno' => ['required_with:bankName', 'nullable', 'string', 'max:50'],
            'ifsccode' => ['required_with:bankName', 'nullable', 'string', 'max:25'],
            'panno' => ['nullable', 'string', 'max:25'],
            'adharno' => ['nullable', 'string', 'max:20'],
            'status' => ['nullable', 'integer', 'in:0,1'],
        ]);

        $supplier = SupplierMaster::create($data + [
            'status' => $data['status'] ?? 1,
            'createdUser' => $request->user()->id,
            'createdDateTime' => now(),
            'modifiedUser' => $request->user()->id,
            'modifiedDateTime' => now(),
        ]);

        ActivityLogger::record('CREATE', 'SUPPLIER_MASTER', $request->user()->id, 'supplier', $supplier->SupplierID, 'Supplier created: '.$supplier->SupplierName);

        $supplier->refresh();

        return response()->json(['supplier' => $supplier], 201);
    }

    public function update(Request $request, SupplierMaster $supplier): JsonResponse
    {
        $data = $request->validate([
            'SupplierName' => ['required', 'string', 'max:100', 'unique:supplier_master,SupplierName,'.$supplier->SupplierID.',SupplierID'],
            'SupplierAddress' => ['required', 'string', 'max:200'],
            'City' => ['required', 'string', 'max:50'],
            'Pincode' => ['nullable', 'integer', 'min:100000', 'max:999999'],
            'ContactPersonName' => ['nullable', 'string', 'max:100'],
            'ContactPersonDesignation' => ['nullable', 'string', 'max:100'],
            'ContactPersonPhone1' => ['nullable', 'string', 'max:15', 'regex:/^[0-9+\-() ]+$/'],
            'ContactPersonPhone2' => ['nullable', 'string', 'max:15', 'regex:/^[0-9+\-() ]+$/'],
            'ContactPersonEmail' => ['nullable', 'email', 'max:100'],
            'bankName' => ['nullable', 'string', 'max:100'],
            'branchname' => ['required_with:bankName', 'nullable', 'string', 'max:50'],
            'accno' => ['required_with:bankName', 'nullable', 'string', 'max:50'],
            'ifsccode' => ['required_with:bankName', 'nullable', 'string', 'max:25'],
            'panno' => ['nullable', 'string', 'max:25'],
            'adharno' => ['nullable', 'string', 'max:20'],
            'status' => ['nullable', 'integer', 'in:0,1'],
            'version' => ['required', 'integer', 'min:1'],
        ]);

        $result = app(OptimisticRecordUpdater::class)->update(
            $supplier,
            [
                'SupplierName' => $data['SupplierName'],
                'SupplierAddress' => $data['SupplierAddress'],
                'City' => $data['City'],
                'Pincode' => $data['Pincode'],
                'ContactPersonName' => $data['ContactPersonName'],
                'ContactPersonDesignation' => $data['ContactPersonDesignation'],
                'ContactPersonPhone1' => $data['ContactPersonPhone1'],
                'ContactPersonPhone2' => $data['ContactPersonPhone2'],
                'ContactPersonEmail' => $data['ContactPersonEmail'],
                'bankName' => $data['bankName'] ?? $supplier->bankName,
                'branchname' => $data['branchname'] ?? $supplier->branchname,
                'accno' => $data['accno'] ?? $supplier->accno,
                'ifsccode' => $data['ifsccode'] ?? $supplier->ifsccode,
                'panno' => $data['panno'] ?? $supplier->panno,
                'adharno' => $data['adharno'] ?? $supplier->adharno,
                'status' => $data['status'] ?? $supplier->status,
            ],
            [
                'SupplierName',
                'SupplierAddress',
                'City',
                'Pincode',
                'ContactPersonName',
                'ContactPersonDesignation',
                'ContactPersonPhone1',
                'ContactPersonPhone2',
                'ContactPersonEmail',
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
                'supplier' => $supplier->fresh(),
            ], 409);
        }

        if (! $result['changed']) {
            return response()->json([
                'supplier' => $result['record'],
                'changed' => false,
                'message' => 'No changes to save.',
            ]);
        }

        ActivityLogger::record(
            'UPDATE',
            'SUPPLIER_MASTER',
            $request->user()->id,
            'supplier',
            $supplier->SupplierID,
            'Supplier updated: '.$supplier->SupplierName,
            $result['changes']['old'],
            $result['changes']['new'],
        );

        return response()->json(['supplier' => $result['record']]);
    }

    public function destroy(Request $request, SupplierMaster $supplier): JsonResponse
    {
        ActivityLogger::record('DELETE', 'SUPPLIER_MASTER', $request->user()->id, 'supplier', $supplier->SupplierID, 'Supplier soft-deleted: '.$supplier->SupplierName);

        $supplier->update([
            'status' => SupplierMaster::STATUS_INACTIVE,
            'modifiedUser' => $request->user()->id,
            'modifiedDateTime' => now(),
        ]);

        return response()->json(['message' => 'Supplier deleted.']);
    }
}
