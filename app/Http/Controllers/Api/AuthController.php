<?php

namespace App\Http\Controllers\Api;

use App\Events\Messenger\UserProfileUpdated;
use App\Http\Controllers\Controller;
use App\Http\Requests\LoginRequest;
use App\Http\Requests\UpdateUiSettingsRequest;
use App\Models\Center;
use App\Models\MessengerConversation;
use App\Models\MessengerParticipant;
use App\Models\User;
use App\Models\UserCenterAccess;
use App\Services\ActivityLogger;
use App\Services\AppSettings;
use App\Services\Messenger\MessengerConversationService;
use App\Services\PermissionService;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password as PasswordRule;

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

    public function forgotPassword(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'email' => ['required', 'string', 'email'],
        ]);

        $user = User::query()->where('email', $validated['email'])->first();

        if ($user && (int) $user->status === 1) {
            Password::sendResetLink([
                'email' => $validated['email'],
            ]);
        }

        ActivityLogger::record(
            action: 'PASSWORD_RESET_LINK_REQUESTED',
            module: 'AUTH',
            entityType: 'user',
            description: 'Password reset link requested',
        );

        // Always return a generic response to avoid account enumeration.
        return response()->json([
            'message' => 'If that email address is in our system, we have sent a password reset link.',
        ]);
    }

    public function resetPassword(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'token' => ['required', 'string'],
            'email' => ['required', 'string', 'email'],
            'password' => ['required', 'string', 'confirmed', PasswordRule::min(8)],
        ]);

        $targetUser = User::query()->where('email', $validated['email'])->first();

        if (! $targetUser || (int) $targetUser->status !== 1) {
            return response()->json([
                'message' => 'This password reset link is invalid or expired.',
            ], 422);
        }

        $status = Password::reset(
            [
                'email' => $validated['email'],
                'password' => $validated['password'],
                'password_confirmation' => $request->input('password_confirmation'),
                'token' => $validated['token'],
            ],
            function (User $user, string $password): void {
                $user->forceFill([
                    'password' => Hash::make($password),
                    'remember_token' => Str::random(60),
                ])->save();

                event(new PasswordReset($user));

                ActivityLogger::record(
                    action: 'PASSWORD_RESET',
                    module: 'AUTH',
                    userId: $user->id,
                    entityType: 'user',
                    entityId: $user->id,
                    description: 'Password reset via email link',
                );
            },
        );

        if ($status !== Password::PASSWORD_RESET) {
            return response()->json([
                'message' => __($status),
            ], 422);
        }

        return response()->json([
            'message' => __($status),
        ]);
    }

    public function changePassword(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'current_password' => ['required', 'string', 'current_password'],
            'password' => ['required', 'string', 'confirmed', PasswordRule::min(8), 'different:current_password'],
        ]);

        $user = $request->user();

        $user->forceFill([
            'password' => Hash::make($validated['password']),
            'remember_token' => Str::random(60),
        ])->save();

        $request->session()->regenerate();

        ActivityLogger::record(
            action: 'PASSWORD_CHANGED',
            module: 'AUTH',
            userId: $user->id,
            entityType: 'user',
            entityId: $user->id,
            description: 'Password changed from account settings',
        );

        return response()->json([
            'message' => 'Password changed successfully.',
        ]);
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

    public function uploadAvatar(Request $request): JsonResponse
    {
        $request->validate([
            'avatar' => ['required', 'file', 'image', 'mimes:jpg,jpeg,png,webp,gif', 'max:5120'],
        ]);

        $user = $request->user();
        $file = $request->file('avatar');

        $oldPath = $user->avatar_path;
        $path = $file->store('avatars/users/'.$user->id, 'public');

        $user->forceFill(['avatar_path' => $path])->save();

        if ($oldPath && $oldPath !== $path) {
            Storage::disk('public')->delete($oldPath);
        }

        $fresh = $user->fresh();
        $this->broadcastUserProfileUpdated($fresh);

        return response()->json([
            'user' => $this->userPayload($fresh, $request),
        ]);
    }

    public function deleteAvatar(Request $request): JsonResponse
    {
        $user = $request->user();
        $oldPath = $user->avatar_path;

        $user->forceFill(['avatar_path' => null])->save();

        if ($oldPath) {
            Storage::disk('public')->delete($oldPath);
        }

        $fresh = $user->fresh();
        $this->broadcastUserProfileUpdated($fresh);

        return response()->json([
            'user' => $this->userPayload($fresh, $request),
        ]);
    }

    public function userAvatar(Request $request, User $user)
    {
        abort_unless($request->user(), 403);

        if (! $user->avatar_path || ! Storage::disk('public')->exists($user->avatar_path)) {
            abort(404);
        }

        return Storage::disk('public')->response($user->avatar_path, basename($user->avatar_path), [
            'Cache-Control' => 'private, max-age=3600',
        ]);
    }

    private function broadcastUserProfileUpdated(User $user): void
    {
        $recipientIds = MessengerParticipant::query()
            ->where('messenger_participants.app_user_id', $user->id)
            ->where('messenger_participants.status', MessengerParticipant::STATUS_ACTIVE)
            ->whereHas('conversation', fn ($query) => $query->where('status', MessengerConversation::STATUS_ACTIVE))
            ->join('messenger_participants as others', function ($join): void {
                $join->on('others.conversation_id', '=', 'messenger_participants.conversation_id')
                    ->where('others.status', '=', MessengerParticipant::STATUS_ACTIVE);
            })
            ->pluck('others.app_user_id')
            ->map(fn ($id) => (int) $id)
            ->push((int) $user->id)
            ->unique()
            ->values()
            ->all();

        if ($recipientIds === []) {
            return;
        }

        $payload = [
            'id' => $user->id,
            'name' => $user->name,
            'user_name' => $user->user_name,
            'avatar_url' => $user->avatar_url,
        ];

        broadcast(new UserProfileUpdated($recipientIds, $payload))->toOthers();

        // Also refresh conversation list payloads for active conversations where this user appears.
        $conversationIds = MessengerParticipant::query()
            ->where('app_user_id', $user->id)
            ->where('status', MessengerParticipant::STATUS_ACTIVE)
            ->pluck('conversation_id');

        if ($conversationIds->isNotEmpty()) {
            $service = app(MessengerConversationService::class);
            $conversations = MessengerConversation::query()
                ->whereIn('id', $conversationIds)
                ->get();
            foreach ($conversations as $conversation) {
                $service->broadcastUpdate($conversation, 'profile');
            }
        }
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

        if (array_key_exists('tableCellBorders', $validated)) {
            $values['table_cell_borders'] = (bool) $validated['tableCellBorders'];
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
     * @return array{wrapTableText: bool, employeeNameDetail: string, tableRowDensity: string, formLayout: string, tableCellBorders: bool}
     */
    private function uiSettings(User $user): array
    {
        $density = $user->table_row_density;
        $formLayout = $user->form_layout;
        $appSettings = app(AppSettings::class);

        return [
            'wrapTableText' => $appSettings->wrapTableText(),
            'employeeNameDetail' => $appSettings->employeeNameDetail(),
            'tableRowDensity' => in_array($density, UpdateUiSettingsRequest::TABLE_ROW_DENSITIES, true)
                ? $density
                : 'default',
            'formLayout' => in_array($formLayout, UpdateUiSettingsRequest::FORM_LAYOUTS, true)
                ? $formLayout
                : 'default',
            'tableCellBorders' => $user->table_cell_borders === null ? true : (bool) $user->table_cell_borders,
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
            'avatar_url' => $user->avatar_url ?? null,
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
