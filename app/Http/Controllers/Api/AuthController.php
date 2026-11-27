<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\LoginRequest;
use App\Http\Requests\UpdateUiSettingsRequest;
use App\Models\Center;
use App\Models\User;
use App\Models\UserCenterAccess;
use App\Services\ActivityLogger;
use App\Services\AppSettings;
use App\Services\PermissionService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AuthController extends Controller
{
    public function impersonate(Request $request, User $user): JsonResponse
    {
        $admin = $request->user();

        if (! app(PermissionService::class)->isAdmin($admin)) {
            return response()->json(['message' => 'Forbidden.'], 403);
        }

        if ($user->id === $admin->id) {
            return response()->json(['message' => 'Cannot impersonate yourself.'], 400);
        }

        if ((int) $user->status !== 1) {
            return response()->json(['message' => 'Cannot impersonate an inactive user.'], 400);
        }

        // Store the original admin ID so they can exit impersonation
        $request->session()->put('impersonated_by', $admin->id);
        $request->session()->regenerate();

        Auth::login($user, false);
        $this->seedActiveCenter($user, $request);

        $user->forceFill(['last_login_at' => now()])->save();

        ActivityLogger::record(
            action: 'IMPERSONATE',
            module: 'AUTH',
            userId: $admin->id,
            entityType: 'user',
            entityId: $user->id,
            description: "Admin {$admin->user_name} (ID: {$admin->id}) impersonating user {$user->user_name} (ID: {$user->id})",
        );

        $permission = app(PermissionService::class);
        $access = $permission->forUser($user);

        return response()->json([
            'user' => $this->userPayload($user, $request),
            'menus' => $access['menus'],
            'userAbilityRules' => $access['rules'],
            'uiSettings' => $this->uiSettings($user),
        ]);
    }

    public function login(LoginRequest $request): JsonResponse
    {
        $login = $request->string('login')->toString();
        $remember = $request->boolean('remember');

        $credentials = filter_var($login, FILTER_VALIDATE_EMAIL)
            ? ['email' => $login]
            : ['user_name' => $login];
        $credentials['password'] = $request->string('password')->toString();

        if (! Auth::attempt($credentials, $remember)) {
            ActivityLogger::record(
                action: 'LOGIN_FAILED',
                module: 'AUTH',
                entityType: 'user',
                description: 'Invalid credentials',
            );

            return response()->json(
                ['message' => 'The provided credentials do not match our records.'],
                401,
            );
        }

        $user = Auth::user();

        if ((int) $user->status !== 1) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            ActivityLogger::record(
                action: 'LOGIN_FAILED',
                module: 'AUTH',
                userId: $user->id,
                entityType: 'user',
                entityId: $user->id,
                description: 'Inactive account rejected',
            );

            return response()->json(
                ['message' => 'The provided credentials do not match our records.'],
                401,
            );
        }

        // Session fixation protection
        $request->session()->regenerate();
        $this->seedActiveCenter($user, $request);

        $user->forceFill(['last_login_at' => now()])->save();

        ActivityLogger::record(
            action: 'LOGIN_SUCCESS',
            module: 'AUTH',
            userId: $user->id,
            entityType: 'user',
            entityId: $user->id,
            description: 'User logged in',
        );

        $permission = app(PermissionService::class);
        $access = $permission->forUser($user);

        return response()->json([
            'user' => $this->userPayload($user, $request),
            'menus' => $access['menus'],
            'userAbilityRules' => $access['rules'],
            'uiSettings' => $this->uiSettings($user),
        ]);
    }

    public function logout(Request $request): JsonResponse
    {
        $user = $request->user();

        // Audit log is written best-effort and must not delay logout.
        if ($user !== null) {
            try {
                ActivityLogger::record(
                    action: 'LOGOUT',
                    module: 'AUTH',
                    userId: $user->id,
                    entityType: 'user',
                    entityId: $user->id,
                    description: 'User logged out',
                );
            } catch (\Throwable $e) {
                // ignore audit failures during logout
            }
        }

        $impersonatedBy = $request->session()->pull('impersonated_by');

        if ($impersonatedBy) {
            $admin = User::find($impersonatedBy);

            if ($admin && (int) $admin->status === 1) {
                Auth::login($admin, false);
                $request->session()->regenerate();
                $this->seedActiveCenter($admin, $request);

                return response()->json([
                    'message' => 'Exited impersonation.',
                    'impersonating' => false,
                ]);
            }
        }

        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return response()->json(['message' => 'Logged out.']);
    }

    public function me(Request $request): JsonResponse
    {
        $user = $request->user();
        $permission = app(PermissionService::class);
        $access = $permission->forUser($user);

        return response()->json([
            'user' => $this->userPayload($user, $request),
            'menus' => $access['menus'],
            'userAbilityRules' => $access['rules'],
            'uiSettings' => $this->uiSettings($user),
        ]);
    }

    /**
     * Persist the authenticated user's own UI preferences. Only presentation
     * values are accepted; each user can only ever change their own record.
     */
    public function updateUiSettings(UpdateUiSettingsRequest $request): JsonResponse
    {
        $user = $request->user();
        $validated = $request->validated();
        $values = [];

        // Both preferences are optional so a client that only knows about one
        // of them never resets the other.
        if (array_key_exists('tableRowDensity', $validated)) {
            $values['table_row_density'] = $validated['tableRowDensity'];
        }

        if (array_key_exists('formLayout', $validated)) {
            $values['form_layout'] = $validated['formLayout'];
        }

        if ($values !== []) {
            $user->forceFill($values)->save();
        }

        return response()->json(['uiSettings' => $this->uiSettings($user)]);
    }

    /**
     * UI preferences for the current user: the global table-text setting plus
     * the user's personal table density and form layout. Presentation-only.
     *
     * @return array{wrapTableText: bool, tableRowDensity: string, formLayout: string}
     */
    private function uiSettings(User $user): array
    {
        $density = $user->table_row_density;
        $formLayout = $user->form_layout;

        return [
            'wrapTableText' => app(AppSettings::class)->wrapTableText(),
            'tableRowDensity' => in_array($density, UpdateUiSettingsRequest::TABLE_ROW_DENSITIES, true)
                ? $density
                : 'default',
            'formLayout' => in_array($formLayout, UpdateUiSettingsRequest::FORM_LAYOUTS, true)
                ? $formLayout
                : 'default',
        ];
    }

    /**
     * Switch the authenticated user's active center. The target center must
     * be part of the user's granted access (user_center_access_details with
     * status = 1) - the server never trusts a client-supplied center id.
     */
    public function switchCenter(Request $request, Center $center): JsonResponse
    {
        $user = $request->user();

        $granted = $user->centerAccesses()
            ->where('status', 1)
            ->where('centerID', $center->centerID)
            ->exists();

        if (! $granted) {
            return response()->json(
                ['message' => 'You do not have access to this center.'],
                422,
            );
        }

        $previous = $request->session()->get('active_center_id');

        $request->session()->put('active_center_id', $center->centerID);

        ActivityLogger::record(
            action: 'CENTER_CHANGED',
            module: 'AUTH',
            userId: $user->id,
            entityType: 'center',
            entityId: $center->centerID,
            description: 'User active center changed to '.$center->centerName,
            oldValues: $previous !== null ? ['active_center_id' => $previous] : null,
            newValues: ['active_center_id' => $center->centerID],
        );

        return response()->json([
            'message' => "Active center changed to {$center->centerName}.",
            'active_center_id' => (int) $center->centerID,
        ]);
    }

    /**
     * Minimal public payload - never includes password, hashes, tokens,
     * session identifiers or secrets.
     */
    private function userPayload(User $user, Request $request): array
    {
        $mainCenterId = $user->main_center_id !== null ? (int) $user->main_center_id : null;

        $centers = $user->centerAccesses()
            ->with('center.company')
            ->where('status', 1)
            ->get()
            ->map(fn (UserCenterAccess $access) => [
                'centerID' => (int) $access->centerID,
                'centerName' => $access->center?->centerName,
                'companyShortName' => $access->center?->company?->companyShortName,
                'is_main' => $mainCenterId !== null && (int) $access->centerID === $mainCenterId,
            ])
            ->filter(fn (array $item) => $item['centerName'] !== null)
            ->values()
            ->sortBy('centerName')
            ->values();

        $sessionActiveId = $request->session()->get('active_center_id');
        $activeCenterId = null;

        if ($sessionActiveId !== null && $centers->firstWhere('centerID', (int) $sessionActiveId) !== null) {
            $activeCenterId = (int) $sessionActiveId;
        } elseif ($mainCenterId !== null && $centers->firstWhere('centerID', $mainCenterId) !== null) {
            $activeCenterId = $mainCenterId;
        }

        return [
            'id' => $user->id,
            'name' => $user->name,
            'email' => $user->email,
            'user_name' => $user->user_name,
            'status' => (int) $user->status,
            'role_id' => $user->role_id,
            'role_name' => $user->role?->userRoleName,
            'center_ids' => $centers->pluck('centerID')->all(),
            'main_center_id' => $mainCenterId,
            'centers' => $centers->all(),
            'active_center_id' => $activeCenterId,
        ];
    }

    /**
     * Set the session's active center for a freshly authenticated user. The
     * main center is preferred; otherwise the first granted center wins.
     * Called after login, impersonation and after switching back out of an
     * impersonation so a stale center from another account is never reused.
     */
    private function seedActiveCenter(User $user, Request $request): void
    {
        $granted = $user->centerAccesses()->where('status', 1)->pluck('centerID');

        $id = $granted->contains($user->main_center_id)
            ? $user->main_center_id
            : $granted->first();

        $request->session()->put('active_center_id', $id !== null ? (int) $id : null);
    }
}
