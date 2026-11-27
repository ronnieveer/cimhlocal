<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\ContactTypeMaster;
use App\Services\ActivityLogger;
use App\Services\CimhTableFilterFactory;
use App\Services\CimhTableList;
use App\Services\OptimisticRecordUpdater;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ContactTypeMasterController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $builder = ContactTypeMaster::query()
            ->where('status', '!=', ContactTypeMaster::STATUS_DELETED)
            ->with([
                'modifiedBy' => fn ($q) => $q->select('id', 'user_name'),
            ]);

        $payload = CimhTableList::make($builder, [
            'primaryKey' => 'contactTypeID',
            'sortColumns' => [
                'contactTypeID' => 'contactTypeID',
                'contactType' => 'contactType',
                'status' => 'status',
                'createdDateTime' => 'createdDateTime',
                'modifiedDateTime' => 'modifiedDateTime',
                'modifiedUser' => 'modifiedUser',
            ],
            'defaultSort' => ['contactTypeID', 'desc'],
            'select' => [
                'contactTypeID',
                'contactType',
                'status',
                'version',
                'createdUser',
                'createdDateTime',
                'modifiedUser',
                'modifiedDateTime',
            ],
            'searchable' => ['contactType'],
            'filters' => CimhTableFilterFactory::make([
                'status' => ['type' => 'exact', 'column' => 'status'],
                'contactTypeID' => ['type' => 'text', 'column' => 'contactTypeID'],
                'contactType' => ['type' => 'text', 'column' => 'contactType'],
                'modifiedUser' => ['type' => 'in', 'column' => 'modifiedUser'],
            ]),
        ])->respond($request);

        return response()->json($payload);
    }

    public function show(ContactTypeMaster $contacttype): JsonResponse
    {
        return response()->json(['contacttype' => $contacttype]);
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'contactType' => ['required', 'string', 'max:50', 'regex:/^[A-Za-z ]+$/', 'unique:contacttype_master,contactType'],
            'status' => ['nullable', 'integer', 'in:0,1'],
        ]);

        $contacttype = ContactTypeMaster::create($data + [
            'status' => $data['status'] ?? 1,
            'createdUser' => $request->user()->id,
            'createdDateTime' => now(),
            'modifiedUser' => $request->user()->id,
            'modifiedDateTime' => now(),
        ]);

        ActivityLogger::record('CREATE', 'CONTACTTYPE_MASTER', $request->user()->id, 'contacttype', $contacttype->contactTypeID, 'Contact type created: '.$contacttype->contactType);

        $contacttype->refresh();

        return response()->json(['contacttype' => $contacttype], 201);
    }

    public function update(Request $request, ContactTypeMaster $contacttype): JsonResponse
    {
        $data = $request->validate([
            'contactType' => ['required', 'string', 'max:50', 'regex:/^[A-Za-z ]+$/', 'unique:contacttype_master,contactType,'.$contacttype->contactTypeID.',contactTypeID'],
            'status' => ['nullable', 'integer', 'in:0,1'],
            'version' => ['required', 'integer', 'min:1'],
        ]);

        $result = app(OptimisticRecordUpdater::class)->update(
            $contacttype,
            [
                'contactType' => $data['contactType'],
                'status' => $data['status'] ?? $contacttype->status,
            ],
            ['contactType', 'status'],
            (int) $data['version'],
            $request->user()->id,
        );

        if ($result['conflict']) {
            return response()->json([
                'message' => 'This record was modified by another user while you were editing it. Your changes were not saved.',
                'contacttype' => $contacttype->fresh(),
            ], 409);
        }

        if (! $result['changed']) {
            return response()->json([
                'contacttype' => $result['record'],
                'changed' => false,
                'message' => 'No changes to save.',
            ]);
        }

        ActivityLogger::record(
            'UPDATE',
            'CONTACTTYPE_MASTER',
            $request->user()->id,
            'contacttype',
            $contacttype->contactTypeID,
            'Contact type updated: '.$contacttype->contactType,
            $result['changes']['old'],
            $result['changes']['new'],
        );

        return response()->json(['contacttype' => $result['record']]);
    }

    public function destroy(Request $request, ContactTypeMaster $contacttype): JsonResponse
    {
        ActivityLogger::record('DELETE', 'CONTACTTYPE_MASTER', $request->user()->id, 'contacttype', $contacttype->contactTypeID, 'Contact type soft-deleted: '.$contacttype->contactType);

        $contacttype->update([
            'status' => ContactTypeMaster::STATUS_INACTIVE,
            'modifiedUser' => $request->user()->id,
            'modifiedDateTime' => now(),
        ]);

        return response()->json(['message' => 'Contact type deleted.']);
    }
}
