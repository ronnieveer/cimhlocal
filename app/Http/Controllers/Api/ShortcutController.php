<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\UserShortcut;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Personalized navbar shortcuts: every authenticated user manages their own
 * set (max 6) and its order. The whole tray is replaced on save - the same
 * replace-all strategy the role permission matrix uses.
 */
class ShortcutController extends Controller
{
    public const MAX_SHORTCUTS = 6;

    public function index(Request $request): JsonResponse
    {
        $shortcuts = UserShortcut::query()
            ->where('userID', $request->user()->id)
            ->orderBy('indexNo')
            ->orderBy('shortcutID')
            ->get(['shortcutID', 'title', 'subtitle', 'iconClass', 'routeTo', 'indexNo']);

        return response()->json(['shortcuts' => $shortcuts]);
    }

    public function update(Request $request): JsonResponse
    {
        $data = $request->validate([
            'shortcuts' => ['present', 'array', 'max:'.self::MAX_SHORTCUTS],
            'shortcuts.*.title' => ['required', 'string', 'max:60'],
            'shortcuts.*.subtitle' => ['nullable', 'string', 'max:100'],
            'shortcuts.*.icon' => ['required', 'string', 'max:60'],
            'shortcuts.*.to' => ['required', 'string', 'max:500', function (string $attribute, mixed $value, \Closure $fail) {
                $decoded = json_decode((string) $value, true);

                if (! is_array($decoded) || ! isset($decoded['name'])) {
                    $fail('The :attribute must be a JSON object with a route "name".');
                }
            }],
        ]);

        $userId = $request->user()->id;

        $shortcuts = DB::transaction(function () use ($data, $userId) {
            UserShortcut::query()->where('userID', $userId)->delete();

            foreach ($data['shortcuts'] as $index => $shortcut) {
                // Reject duplicates by route within the tray
                $routeTo = (string) $shortcut['to'];
                if (UserShortcut::query()->where('userID', $userId)->where('routeTo', $routeTo)->exists()) {
                    abort(422, 'Duplicate shortcut route: '.$routeTo);
                }

                UserShortcut::create([
                    'userID' => $userId,
                    'title' => $shortcut['title'],
                    'subtitle' => $shortcut['subtitle'] ?? null,
                    'iconClass' => $shortcut['icon'],
                    'routeTo' => $routeTo,
                    'indexNo' => $index + 1,
                    'createdUser' => $userId,
                    'createdDateTime' => now(),
                ]);
            }

            return UserShortcut::query()
                ->where('userID', $userId)
                ->orderBy('indexNo')
                ->orderBy('shortcutID')
                ->get(['shortcutID', 'title', 'subtitle', 'iconClass', 'routeTo', 'indexNo']);
        });

        return response()->json(['shortcuts' => $shortcuts]);
    }
}
