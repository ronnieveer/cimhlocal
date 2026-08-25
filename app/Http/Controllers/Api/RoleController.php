<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Form;
use App\Models\FormButtonAllocation;
use App\Models\Role;
use App\Models\RoleAllocation;
use App\Services\ActivityLogger;
use App\Services\PermissionService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class RoleController extends Controller
{
    public function __construct(private readonly PermissionService $permissions) {}

    /**
     * Hierarchy guard: the default (admin) role is invisible and untouchable
     * for everyone who is not an admin themselves - even with full
     * acl-roles permissions.
     */
    private function authorizeDefaultRoleAccess(Request $request, ?Role $role = null, ?int $sourceRoleId = null): void
    {
        if ($this->permissions->isAdmin($request->user())) {
            return;
        }

        if ($role !== null && $role->isDefault()) {
            abort(403, 'The administrator role is hidden and cannot be accessed.');
        }

        if ($sourceRoleId !== null) {
            $source = Role::query()->find($sourceRoleId);

            if ($source !== null && $source->isDefault()) {
                abort(403, 'The administrator role is hidden and cannot be used as a copy source.');
            }
        }
    }

    public function index(Request $request): JsonResponse
    {
        $roles = Role::query()
            ->withCount('users')
            ->withCount('allocations')
            // Soft-deleted roles stay in the database but never come back
            ->where('status', '!=', Role::STATUS_DELETED)
            ->when(
                ! $this->permissions->isAdmin($request->user()),
                fn ($query) => $query->where(fn ($q) => $q
                    ->where('ISDefault', '!=', 'Y')
                    ->orWhereNull('ISDefault')),
            )
            ->orderBy('userRoleID')
            ->get();

        return response()->json(['roles' => $roles]);
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'userRoleName' => ['required', 'string', 'max:25', 'unique:user_role_master,userRoleName'],
            'ISDefault' => ['nullable', 'string', 'in:Y,N'],
            'status' => ['nullable', 'integer', 'in:0,1'],
        ]);

        // Only an admin may mint another default role - otherwise creating a
        // role would be a privilege escalation path.
        if (($data['ISDefault'] ?? 'N') === 'Y' && ! $this->permissions->isAdmin($request->user())) {
            return response()->json([
                'message' => 'Only administrators can create a default role.',
                'errors' => ['ISDefault' => ['Only administrators can create a default role.']],
            ], 403);
        }

        $role = Role::create($data + [
            'ISDefault' => $data['ISDefault'] ?? 'N',
            'status' => $data['status'] ?? 1,
            'createdUser' => $request->user()->id,
            'createdDateTime' => now(),
        ]);

        ActivityLogger::record('CREATE', 'ACL_ROLE', $request->user()->id, 'role', $role->userRoleID, 'Role created: '.$role->userRoleName);

        return response()->json(['role' => $role], 201);
    }

    public function update(Request $request, Role $role): JsonResponse
    {
        $this->authorizeDefaultRoleAccess($request, $role);

        $data = $request->validate([
            'userRoleName' => ['required', 'string', 'max:25', 'unique:user_role_master,userRoleName,'.$role->userRoleID.',userRoleID'],
            'ISDefault' => ['nullable', 'string', 'in:Y,N'],
            'status' => ['nullable', 'integer', 'in:0,1'],
        ]);

        if (($data['ISDefault'] ?? 'N') === 'Y' && ! $this->permissions->isAdmin($request->user())) {
            return response()->json([
                'message' => 'Only administrators can make a role a default role.',
                'errors' => ['ISDefault' => ['Only administrators can make a role a default role.']],
            ], 403);
        }

        $role->update($data + [
            'modifiedUser' => $request->user()->id,
            'modifiedDateTime' => now(),
        ]);

        ActivityLogger::record('UPDATE', 'ACL_ROLE', $request->user()->id, 'role', $role->userRoleID, 'Role updated: '.$role->userRoleName);

        return response()->json(['role' => $role->fresh()]);
    }

    public function destroy(Request $request, Role $role): JsonResponse
    {
        $this->authorizeDefaultRoleAccess($request, $role);

        if ($role->isDefault()) {
            return response()->json(['message' => 'The default role cannot be deleted.'], 422);
        }

        ActivityLogger::record('DELETE', 'ACL_ROLE', $request->user()->id, 'role', $role->userRoleID, 'Role soft-deleted: '.$role->userRoleName);

        // Soft delete: flag only - no row is ever removed from the database
        $role->update([
            'status' => Role::STATUS_DELETED,
            'modifiedUser' => $request->user()->id,
            'modifiedDateTime' => now(),
        ]);

        return response()->json(['message' => 'Role deleted.']);
    }

    /**
     * Permission matrix for a role: every form x button cell with the
     * checked state, plus the available forms and buttons (mirrors
     * chaitanya's UserRoleMasterform).
     */
    public function matrix(Request $request, Role $role): JsonResponse
    {
        $this->authorizeDefaultRoleAccess($request, $role);

        $forms = Form::query()
            ->with('menu:menuID,menuName')
            ->where('status', 1)
            ->orderBy('formName')
            ->get(['formID', 'formName', 'menuID']);

        $allocations = FormButtonAllocation::query()
            ->whereIn('formID', $forms->pluck('formID'))
            ->orderBy('formButtonID')
            ->get();

        $checked = RoleAllocation::query()
            ->where('userRoleID', $role->userRoleID)
            ->where('status', 1)
            ->pluck('formButtonAllocationID')
            ->map(fn ($id) => (int) $id)
            ->all();

        return response()->json([
            'role' => $role,
            'forms' => $forms,
            'allocations' => $allocations,
            'checked' => $checked,
        ]);
    }

    /**
     * Save the matrix: delete the role's grants and re-insert the checked
     * allocation ids (mirrors chaitanya's UserRoleMasterModel).
     */
    public function saveMatrix(Request $request, Role $role): JsonResponse
    {
        $this->authorizeDefaultRoleAccess($request, $role);

        $data = $request->validate([
            'allocations' => ['present', 'array'],
            'allocations.*' => ['integer', 'exists:form_button_allocation,formButtonAllocationID'],
        ]);

        if ($role->isDefault()) {
            return response()->json(['message' => 'The default role has full access and its matrix cannot be edited.'], 422);
        }

        DB::transaction(function () use ($role, $data, $request) {
            RoleAllocation::query()->where('userRoleID', $role->userRoleID)->delete();

            foreach (array_unique($data['allocations']) as $allocationId) {
                RoleAllocation::create([
                    'userRoleID' => $role->userRoleID,
                    'formButtonAllocationID' => $allocationId,
                    'status' => 1,
                    'createdUser' => $request->user()->id,
                    'createdDateTime' => now(),
                ]);
            }
        });

        ActivityLogger::record('PERMISSION_CHANGED', 'ACL_ROLE', $request->user()->id, 'role', $role->userRoleID, 'Permission matrix saved for role: '.$role->userRoleName);

        return response()->json(['message' => 'Permission matrix saved.']);
    }

    /**
     * Copy another role's grants into this role.
     */
    public function copyRole(Request $request, Role $role): JsonResponse
    {
        $data = $request->validate([
            'fromRoleID' => ['required', 'integer', 'exists:user_role_master,userRoleID'],
        ]);

        $this->authorizeDefaultRoleAccess($request, $role, (int) $data['fromRoleID']);

        if ((int) $data['fromRoleID'] === $role->userRoleID) {
            return response()->json(['message' => 'Cannot copy a role into itself.'], 422);
        }

        $sourceIds = RoleAllocation::query()
            ->where('userRoleID', $data['fromRoleID'])
            ->where('status', 1)
            ->pluck('formButtonAllocationID');

        DB::transaction(function () use ($role, $sourceIds, $request) {
            RoleAllocation::query()->where('userRoleID', $role->userRoleID)->delete();

            foreach ($sourceIds as $allocationId) {
                RoleAllocation::firstOrCreate(
                    ['userRoleID' => $role->userRoleID, 'formButtonAllocationID' => $allocationId],
                    ['status' => 1, 'createdUser' => $request->user()->id, 'createdDateTime' => now()],
                );
            }
        });

        ActivityLogger::record('PERMISSION_CHANGED', 'ACL_ROLE', $request->user()->id, 'role', $role->userRoleID, 'Role copied from role '.$data['fromRoleID']);

        return response()->json(['message' => 'Role permissions copied.']);
    }
}
