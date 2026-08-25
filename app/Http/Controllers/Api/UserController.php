<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Center;
use App\Models\Role;
use App\Models\User;
use App\Models\UserCenterAccess;
use App\Services\ActivityLogger;
use App\Services\PermissionService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;

class UserController extends Controller
{
    public function __construct(private readonly PermissionService $permissions) {}

    /**
     * Hierarchy guard: accounts holding the default (admin) role are hidden
     * and untouchable for everyone who is not an admin themselves - even with
     * full acl-users permissions.
     */
    private function authorizeAdminAccountAccess(Request $request, User $user): void
    {
        if ($this->permissions->isAdmin($request->user())) {
            return;
        }

        if ($user->role !== null && $user->role->isDefault()) {
            abort(403, 'Administrator accounts cannot be viewed or modified here.');
        }
    }

    /**
     * Accounts that must ALWAYS stay active: every holder of the default
     * (admin) role and the demo user account. Nobody - not even an admin -
     * can deactivate them.
     */
    private function isAlwaysActive(User $user): bool
    {
        if ($user->role !== null && $user->role->isDefault()) {
            return true;
        }

        $demoEmail = config('app.demo_email');

        return $demoEmail !== null && strcasecmp($user->email, $demoEmail) === 0;
    }

    private function authorizeStatusChange(User $user, ?int $newStatus): void
    {
        if ($newStatus === 0 && $this->isAlwaysActive($user)) {
            abort(403, 'Admin and demo accounts must always stay active.');
        }
    }

    public function index(Request $request): JsonResponse
    {
        $users = User::query()
            ->with('role:userRoleID,userRoleName,ISDefault')
            ->with('centerAccesses:userID,centerID')
            // Non-admins never see accounts holding the admin role
            ->when(
                ! $this->permissions->isAdmin($request->user()),
                fn ($query) => $query->whereDoesntHave('role', fn ($q) => $q->where('ISDefault', 'Y')),
            )
            ->orderBy('id')
            ->get()
            ->map(fn (User $user) => $this->payload($user));

        return response()->json(['users' => $users]);
    }

    public function store(Request $request): JsonResponse
    {
        $data = $this->validated($request, null);

        // Main center invariants: it must be part of the center access list,
        // and the first selected center defaults to being the main one.
        [$centerIds, $mainCenterId] = $this->resolveMainCenter($data['center_ids'] ?? [], $data['main_center_id'] ?? null);

        $user = DB::transaction(function () use ($data, $request, $centerIds, $mainCenterId) {
            $user = User::create([
                'name' => $data['name'],
                'email' => $data['email'],
                'user_name' => $data['user_name'] ?? null,
                'password' => Hash::make($data['password']),
                'role_id' => $data['role_id'] ?? null,
                'main_center_id' => $mainCenterId,
                'status' => $data['status'] ?? 1,
            ]);

            $this->syncCenters($user, $centerIds, $request->user()->id);

            return $user;
        });

        ActivityLogger::record('CREATE', 'USER_MASTER', $request->user()->id, 'user', $user->id, 'User created: '.$user->email);

        return response()->json(['user' => $this->payload($user->load('role:userRoleID,userRoleName,ISDefault'))], 201);
    }

    public function update(Request $request, User $user): JsonResponse
    {
        $this->authorizeAdminAccountAccess($request, $user);

        $data = $this->validated($request, $user);

        // Admin + demo accounts can never be set inactive
        if (array_key_exists('status', $data)) {
            $this->authorizeStatusChange($user, (int) $data['status']);
        }

        // Effective center selection: fall back to the user's existing access
        // for whichever of the two keys the request did not include.
        $existingCenterIds = $user->centerAccesses()->pluck('centerID')->map(fn ($id) => (int) $id)->all();
        $requestedMain = array_key_exists('main_center_id', $data)
            ? ($data['main_center_id'] !== null ? (int) $data['main_center_id'] : null)
            : ($user->main_center_id !== null ? (int) $user->main_center_id : null);

        [$centerIds, $mainCenterId] = $this->resolveMainCenter(
            $data['center_ids'] ?? $existingCenterIds,
            $requestedMain,
        );

        DB::transaction(function () use ($data, $request, $user, $centerIds, $mainCenterId) {
            $user->update([
                'name' => $data['name'],
                'email' => $data['email'],
                'user_name' => $data['user_name'] ?? $user->user_name,
                'role_id' => $data['role_id'] ?? $user->role_id,
                'main_center_id' => $mainCenterId,
                'status' => $data['status'] ?? $user->status,
            ]);

            if (! empty($data['password'])) {
                $user->update(['password' => Hash::make($data['password'])]);
            }

            if (array_key_exists('center_ids', $data)) {
                $this->syncCenters($user, $centerIds, $request->user()->id);
            }
        });

        ActivityLogger::record('UPDATE', 'USER_MASTER', $request->user()->id, 'user', $user->id, 'User updated: '.$user->email);

        return response()->json(['user' => $this->payload($user->fresh('role:userRoleID,userRoleName,ISDefault'))]);
    }

    public function toggleStatus(Request $request, User $user): JsonResponse
    {
        $this->authorizeAdminAccountAccess($request, $user);

        $newStatus = (int) $request->input('status', 0) === 1 ? 1 : 0;

        // Admin + demo accounts can never be deactivated
        $this->authorizeStatusChange($user, $newStatus);

        $user->update([
            'status' => $newStatus,
        ]);

        ActivityLogger::record('USER_STATUS_CHANGED', 'USER_MASTER', $request->user()->id, 'user', $user->id, 'User status changed to '.$user->status);

        return response()->json(['user' => $this->payload($user->fresh())]);
    }

    public function centers(): JsonResponse
    {
        return response()->json(['centers' => Center::query()->where('status', 1)->orderBy('centerName')->get()]);
    }

    /**
     * Main center invariants:
     *  - choosing a main center that is not in the access list automatically
     *    grants access to it (it is appended to center_ids);
     *  - when centers are selected without an explicit main center, the first
     *    selected center becomes the main one;
     *  - no centers => no main center.
     *
     * @return array{0: array<int>, 1: int|null}
     */
    private function resolveMainCenter(array $centerIds, ?int $mainCenterId): array
    {
        $ids = collect($centerIds)
            ->map(fn ($id) => (int) $id)
            ->filter(fn ($id) => $id > 0)
            ->unique()
            ->values();

        if ($mainCenterId !== null && ! $ids->contains($mainCenterId)) {
            $ids->push($mainCenterId);
        }

        if ($ids->isEmpty()) {
            return [[], null];
        }

        if ($mainCenterId === null || ! $ids->contains($mainCenterId)) {
            $mainCenterId = $ids->first();
        }

        return [$ids->all(), $mainCenterId];
    }

    private function validated(Request $request, ?User $user): array
    {
        $userId = $user?->id;
        $actor = $request->user();

        return $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($userId)],
            'user_name' => ['nullable', 'string', 'max:100', Rule::unique('users', 'user_name')->ignore($userId)],
            'password' => [$user === null ? 'required' : 'nullable', 'string', 'min:6'],
            // Hierarchy: the admin role can only ever be assigned by an admin
            'role_id' => [
                'nullable',
                'integer',
                'exists:user_role_master,userRoleID',
                function (string $attribute, mixed $value, \Closure $fail) use ($actor) {
                    if ($value !== null && ! $this->permissions->isAdmin($actor)) {
                        $role = Role::query()->find($value);

                        if ($role !== null && $role->isDefault()) {
                            $fail('The administrator role cannot be assigned here.');
                        }
                    }
                },
            ],
            'status' => ['nullable', 'integer', 'in:0,1'],
            'center_ids' => ['nullable', 'array'],
            'center_ids.*' => ['integer', 'exists:center_master,centerID'],
            'main_center_id' => ['nullable', 'integer', 'exists:center_master,centerID'],
        ]);
    }

    private function syncCenters(User $user, array $centerIds, int $userId): void
    {
        UserCenterAccess::query()->where('userID', $user->id)->delete();

        foreach (array_unique($centerIds) as $centerId) {
            UserCenterAccess::create([
                'userID' => $user->id,
                'centerID' => $centerId,
                'status' => 1,
                'createdUser' => $userId,
                'createdDateTime' => now(),
            ]);
        }
    }

    private function payload(User $user): array
    {
        return [
            'id' => $user->id,
            'name' => $user->name,
            'email' => $user->email,
            'user_name' => $user->user_name,
            'status' => (int) $user->status,
            // Admin-role holders and the demo account must always stay
            // active - the UI hides their status switch based on this flag.
            'is_protected' => $this->isAlwaysActive($user),
            'role_id' => $user->role_id,
            'role_name' => $user->role?->userRoleName,
            'center_ids' => $user->centerAccesses->pluck('centerID'),
            // May be null when the relation was loaded without the column
            'main_center_id' => $user->main_center_id !== null ? (int) $user->main_center_id : null,
        ];
    }
}
