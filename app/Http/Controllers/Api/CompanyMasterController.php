<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\CompanyMaster;
use App\Services\ActivityLogger;
use App\Services\CimhTableFilterFactory;
use App\Services\CimhTableList;
use App\Services\OptimisticRecordUpdater;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CompanyMasterController extends Controller
{
    private function rules(?CompanyMaster $company = null): array
    {
        $ignore = $company ? ','.$company->companyID.',companyID' : '';

        return [
            'companyFullName' => ['required', 'string', 'max:255', 'unique:company_master,companyFullName'.$ignore],
            'companyShortName' => ['required', 'string', 'max:100'],
            'companyAddress' => ['required', 'string', 'max:255'],
            'city' => ['required', 'string', 'max:100'],
            'companyPhone1' => ['required', 'string', 'max:15', 'regex:/^[0-9+\-() ]+$/'],
            'companyPhone2' => ['nullable', 'string', 'max:15', 'regex:/^[0-9+\-() ]+$/'],
            'companyEmail1' => ['required', 'string', 'max:50', 'email'],
            'companyEmail2' => ['nullable', 'string', 'max:50', 'email'],
            'comRegNo' => ['required', 'string', 'max:30', 'regex:/^[A-Za-z0-9\- \/]+$/'],
            'coacname' => ['nullable', 'string', 'max:100'],
            'coacno' => ['nullable', 'string', 'max:100'],
            'cobank' => ['nullable', 'string', 'max:100'],
            'cobranch' => ['nullable', 'string', 'max:100'],
            'coifsc' => ['nullable', 'string', 'max:30'],
            'codirector' => ['nullable', 'string', 'max:100'],
            'codesig' => ['nullable', 'string', 'max:100'],
            'note' => ['nullable', 'string', 'max:500'],
            'image' => ['nullable', 'string', 'max:500'],
            'qrbank' => ['nullable', 'string', 'max:45'],
            'status' => ['nullable', 'integer', 'in:0,1'],
        ];
    }

    public function index(Request $request): JsonResponse
    {
        $builder = CompanyMaster::query()
            ->where('status', '!=', CompanyMaster::STATUS_DELETED)
            ->with([
                'modifiedBy' => fn ($q) => $q->select('id', 'user_name'),
            ]);

        $payload = CimhTableList::make($builder, [
            'primaryKey' => 'companyID',
            'sortColumns' => [
                'companyID' => 'companyID',
                'companyFullName' => 'companyFullName',
                'companyShortName' => 'companyShortName',
                'city' => 'city',
                'status' => 'status',
                'createdDateTime' => 'createdDateTime',
                'modifiedDateTime' => 'modifiedDateTime',
                'modifiedUser' => 'modifiedUser',
            ],
            'defaultSort' => ['companyID', 'desc'],
            'select' => [
                'companyID',
                'companyFullName',
                'companyShortName',
                'companyAddress',
                'city',
                'companyPhone1',
                'companyPhone2',
                'companyEmail1',
                'companyEmail2',
                'comRegNo',
                'coacname',
                'coacno',
                'cobank',
                'cobranch',
                'coifsc',
                'codirector',
                'codesig',
                'note',
                'image',
                'qrbank',
                'status',
                'version',
                'createdUser',
                'createdDateTime',
                'modifiedUser',
                'modifiedDateTime',
            ],
            'searchable' => ['companyFullName', 'companyShortName', 'city', 'companyPhone1', 'companyEmail1'],
            'filters' => CimhTableFilterFactory::make([
                'status' => ['type' => 'exact', 'column' => 'status'],
                'companyID' => ['type' => 'text', 'column' => 'companyID'],
                'companyFullName' => ['type' => 'text', 'column' => 'companyFullName'],
                'companyShortName' => ['type' => 'text', 'column' => 'companyShortName'],
                'city' => ['type' => 'text', 'column' => 'city'],
                'companyPhone1' => ['type' => 'text', 'column' => 'companyPhone1'],
                'companyEmail1' => ['type' => 'text', 'column' => 'companyEmail1'],
                'modifiedUser' => ['type' => 'in', 'column' => 'modifiedUser'],
            ]),
        ])->respond($request);

        return response()->json($payload);
    }

    public function show(CompanyMaster $company): JsonResponse
    {
        return response()->json(['company' => $company]);
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate($this->rules());

        $values = [
            'companyFullName' => $data['companyFullName'],
            'companyShortName' => $data['companyShortName'],
            'companyAddress' => $data['companyAddress'],
            'city' => $data['city'],
            'companyPhone1' => $data['companyPhone1'],
            'companyPhone2' => $data['companyPhone2'] ?? '',
            'companyEmail1' => $data['companyEmail1'],
            'companyEmail2' => $data['companyEmail2'] ?? '',
            'comRegNo' => $data['comRegNo'],
            'coacname' => $data['coacname'] ?? '',
            'coacno' => $data['coacno'] ?? '',
            'cobank' => $data['cobank'] ?? '',
            'cobranch' => $data['cobranch'] ?? '',
            'coifsc' => $data['coifsc'] ?? '',
            'codirector' => $data['codirector'] ?? '',
            'codesig' => $data['codesig'] ?? '',
            'note' => $data['note'] ?? '',
            'image' => $data['image'] ?? '',
            'qrbank' => $data['qrbank'] ?? '',
            'status' => $data['status'] ?? 1,
        ];

        $company = CompanyMaster::create($values + [
            'createdUser' => $request->user()->id,
            'createdDateTime' => now(),
            'modifiedUser' => $request->user()->id,
            'modifiedDateTime' => now(),
        ]);

        ActivityLogger::record('CREATE', 'COMPANY_MASTER', $request->user()->id, 'company', $company->companyID, 'Company created: '.$company->companyFullName);

        $company->refresh();

        return response()->json(['company' => $company], 201);
    }

    public function update(Request $request, CompanyMaster $company): JsonResponse
    {
        $data = $request->validate($this->rules($company) + [
            'version' => ['required', 'integer', 'min:1'],
        ]);

        $result = app(OptimisticRecordUpdater::class)->update(
            $company,
            [
                'companyFullName' => $data['companyFullName'],
                'companyShortName' => $data['companyShortName'],
                'companyAddress' => $data['companyAddress'],
                'city' => $data['city'],
                'companyPhone1' => $data['companyPhone1'],
                'companyPhone2' => $data['companyPhone2'] ?? '',
                'companyEmail1' => $data['companyEmail1'],
                'companyEmail2' => $data['companyEmail2'] ?? '',
                'comRegNo' => $data['comRegNo'],
                'coacname' => $data['coacname'] ?? '',
                'coacno' => $data['coacno'] ?? '',
                'cobank' => $data['cobank'] ?? '',
                'cobranch' => $data['cobranch'] ?? '',
                'coifsc' => $data['coifsc'] ?? '',
                'codirector' => $data['codirector'] ?? '',
                'codesig' => $data['codesig'] ?? '',
                'note' => $data['note'] ?? '',
                'image' => ($data['image'] ?? '') !== '' ? $data['image'] : $company->image,
                'qrbank' => $data['qrbank'] ?? '',
                'status' => $data['status'] ?? $company->status,
            ],
            [
                'companyFullName',
                'companyShortName',
                'companyAddress',
                'city',
                'companyPhone1',
                'companyPhone2',
                'companyEmail1',
                'companyEmail2',
                'comRegNo',
                'coacname',
                'coacno',
                'cobank',
                'cobranch',
                'coifsc',
                'codirector',
                'codesig',
                'note',
                'image',
                'qrbank',
                'status',
            ],
            (int) $data['version'],
            $request->user()->id,
        );

        if ($result['conflict']) {
            return response()->json([
                'message' => 'This record was modified by another user while you were editing it. Your changes were not saved.',
                'company' => $company->fresh(),
            ], 409);
        }

        if (! $result['changed']) {
            return response()->json([
                'company' => $result['record'],
                'changed' => false,
                'message' => 'No changes to save.',
            ]);
        }

        ActivityLogger::record(
            'UPDATE',
            'COMPANY_MASTER',
            $request->user()->id,
            'company',
            $company->companyID,
            'Company updated: '.$company->companyFullName,
            $result['changes']['old'],
            $result['changes']['new'],
        );

        return response()->json(['company' => $result['record']]);
    }

    public function uploadImage(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'image' => ['required', 'file', 'image', 'mimes:jpg,jpeg,png,gif,webp,bmp', 'max:2048'],
        ]);

        $file = $validated['image'];
        $path = $file->store('company-images', 'public');

        if ($path === false) {
            return response()->json(['message' => 'Unable to store the image.'], 500);
        }

        return response()->json([
            'image' => '/storage/'.$path,
        ], 201);
    }

    public function destroy(Request $request, CompanyMaster $company): JsonResponse
    {
        ActivityLogger::record('DELETE', 'COMPANY_MASTER', $request->user()->id, 'company', $company->companyID, 'Company soft-deleted: '.$company->companyFullName);

        $company->update([
            'status' => CompanyMaster::STATUS_INACTIVE,
            'modifiedUser' => $request->user()->id,
            'modifiedDateTime' => now(),
        ]);

        return response()->json(['message' => 'Company deleted.']);
    }
}
