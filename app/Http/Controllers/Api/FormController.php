<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Form;
use App\Models\FormButtonAllocation;
use App\Models\Role;
use App\Models\RoleAllocation;
use App\Services\ActivityLogger;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class FormController extends Controller
{
    public function index(): JsonResponse
    {
        $forms = Form::query()
            ->with('menu:menuID,menuName')
            ->withCount('allocations')
            // Soft-deleted forms stay in the database but never come back
            ->where('status', '!=', Form::STATUS_DELETED)
            ->orderBy('formName')
            ->get();

        return response()->json(['forms' => $forms]);
    }

    /**
     * Mirror of chaitanya's FormMasterModel::FormMasterAdd: create the form,
     * auto-create the 5 button allocations and auto-grant them to the
     * default (Admin) role - all in one transaction.
     */
    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'formName' => ['required', 'string', 'max:60', 'unique:form_master,formName'],
            'menuID' => ['required', 'integer', 'exists:menu_master,menuID'],
            'status' => ['nullable', 'integer', 'in:0,1'],
        ]);

        $form = DB::transaction(function () use ($data, $request) {
            $form = Form::create($data + [
                'status' => $data['status'] ?? 1,
                'createdUser' => $request->user()->id,
                'createdDateTime' => now(),
            ]);

            $this->grantAllButtons($form, $request->user()->id);

            return $form;
        });

        ActivityLogger::record('CREATE', 'ACL_FORM', $request->user()->id, 'form', $form->formID, 'Form created with 5 button allocations: '.$form->formName);

        return response()->json(['form' => $form->load('menu:menuID,menuName')], 201);
    }

    public function update(Request $request, Form $form): JsonResponse
    {
        $data = $request->validate([
            'formName' => ['required', 'string', 'max:60', 'unique:form_master,formName,'.$form->formID.',formID'],
            'menuID' => ['required', 'integer', 'exists:menu_master,menuID'],
            'status' => ['nullable', 'integer', 'in:0,1'],
        ]);

        $form->update($data + [
            'modifiedUser' => $request->user()->id,
            'modifiedDateTime' => now(),
        ]);

        ActivityLogger::record('UPDATE', 'ACL_FORM', $request->user()->id, 'form', $form->formID, 'Form updated: '.$form->formName);

        return response()->json(['form' => $form->fresh('menu:menuID,menuName')]);
    }

    public function destroy(Request $request, Form $form): JsonResponse
    {
        ActivityLogger::record('DELETE', 'ACL_FORM', $request->user()->id, 'form', $form->formID, 'Form soft-deleted: '.$form->formName);

        // Soft delete: flag only - no row is ever removed from the database
        $form->update([
            'status' => Form::STATUS_DELETED,
            'modifiedUser' => $request->user()->id,
            'modifiedDateTime' => now(),
        ]);

        return response()->json(['message' => 'Form deleted.']);
    }

    public function toggleStatus(Request $request, Form $form): JsonResponse
    {
        $form->update([
            'status' => (int) $request->input('status', 0) === 1 ? 1 : 0,
            'modifiedUser' => $request->user()->id,
            'modifiedDateTime' => now(),
        ]);

        return response()->json(['form' => $form->fresh()]);
    }

    private function grantAllButtons(Form $form, int $userId): void
    {
        foreach ([1, 2, 3, 4, 5] as $buttonId) {
            $allocation = FormButtonAllocation::create([
                'formID' => $form->formID,
                'formButtonID' => $buttonId,
                'status' => 1,
                'createdUser' => $userId,
                'createdDateTime' => now(),
            ]);

            $defaultRole = Role::query()->where('ISDefault', 'Y')->first();
            if ($defaultRole !== null) {
                RoleAllocation::firstOrCreate(
                    ['userRoleID' => $defaultRole->userRoleID, 'formButtonAllocationID' => $allocation->formButtonAllocationID],
                    ['status' => 1],
                );
            }
        }
    }
}
