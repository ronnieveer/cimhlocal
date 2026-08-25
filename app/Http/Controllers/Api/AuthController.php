<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\LoginRequest;
use App\Models\User;
use App\Services\ActivityLogger;
use App\Services\PermissionService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AuthController extends Controller
{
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
            'user' => $this->userPayload($user),
            'menus' => $access['menus'],
            'userAbilityRules' => $access['rules'],
        ]);
    }

    public function logout(Request $request): JsonResponse
    {
        $user = $request->user();

        if ($user !== null) {
            ActivityLogger::record(
                action: 'LOGOUT',
                module: 'AUTH',
                userId: $user->id,
                entityType: 'user',
                entityId: $user->id,
                description: 'User logged out',
            );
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
            'user' => $this->userPayload($user),
            'menus' => $access['menus'],
            'userAbilityRules' => $access['rules'],
        ]);
    }

    /**
     * Minimal public payload - never includes password, hashes, tokens,
     * session identifiers or secrets.
     */
    private function userPayload(User $user): array
    {
        return [
            'id' => $user->id,
            'name' => $user->name,
            'email' => $user->email,
            'user_name' => $user->user_name,
            'status' => (int) $user->status,
            'role_id' => $user->role_id,
            'role_name' => $user->role?->userRoleName,
        ];
    }
}
