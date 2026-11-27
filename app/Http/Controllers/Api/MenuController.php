<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\FormButtonAllocation;
use App\Models\Menu;
use App\Models\Role;
use App\Models\RoleAllocation;
use App\Services\ActivityLogger;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class MenuController extends Controller
{
    public function index(): JsonResponse
    {
        $menus = Menu::query()
            ->withCount('children')
            ->with('parent:menuID,menuName')
            // Soft-deleted menus stay in the database but never come back to the UI
            ->where('status', '!=', Menu::STATUS_DELETED)
            ->orderBy('parentMenuID')
            ->orderBy('indexNo')
            ->get();

        return response()->json(['menus' => $menus]);
    }

    public function store(Request $request): JsonResponse
    {
        $data = $this->validated($request);

        $menu = DB::transaction(function () use ($data, $request) {
            $menu = Menu::create($data + [
                'createdUser' => $request->user()->id,
                'createdDateTime' => now(),
            ]);

            $this->grantAllButtons($menu, $request->user()->id);

            return $menu;
        });

        if ((int) $menu->status === 1) {
            $this->enableAncestors($menu->menuID, $request->user()->id);
        }

        ActivityLogger::record('CREATE', 'ACL_MENU', $request->user()->id, 'menu', $menu->menuID, 'Menu created: '.$menu->menuName);

        return response()->json(['menu' => $menu->fresh()], 201);
    }

    public function update(Request $request, Menu $menu): JsonResponse
    {
        $data = $this->validated($request);

        $menu->update($data + [
            'modifiedUser' => $request->user()->id,
            'modifiedDateTime' => now(),
        ]);

        if ((int) $menu->status === 1) {
            $this->enableAncestors($menu->menuID, $request->user()->id);
        }

        ActivityLogger::record('UPDATE', 'ACL_MENU', $request->user()->id, 'menu', $menu->menuID, 'Menu updated: '.$menu->menuName);

        return response()->json(['menu' => $menu->fresh()]);
    }

    public function destroy(Request $request, Menu $menu): JsonResponse
    {
        // Soft delete: flag the menu and its whole subtree as deleted - no row
        // is ever removed from the database.
        $ids = $this->descendantIds($menu->menuID);
        $ids[] = $menu->menuID;

        Menu::query()->whereIn('menuID', $ids)->update([
            'status' => Menu::STATUS_DELETED,
            'modifiedUser' => $request->user()->id,
            'modifiedDateTime' => now(),
        ]);

        ActivityLogger::record('DELETE', 'ACL_MENU', $request->user()->id, 'menu', $menu->menuID, 'Menu soft-deleted: '.$menu->menuName);

        return response()->json(['message' => 'Menu deleted.']);
    }

    public function toggleStatus(Request $request, Menu $menu): JsonResponse
    {
        $status = (int) $request->input('status', 0) === 1 ? 1 : 0;
        $userId = $request->user()->id;

        if ($status === 1) {
            // Enabling a menu enables all its ancestors too: a child can never
            // be active under a disabled parent.
            $ids = $this->ancestorIds($menu->menuID);
            $ids[] = $menu->menuID;
            Menu::query()->whereIn('menuID', $ids)->update([
                'status' => 1,
                'modifiedUser' => $userId,
                'modifiedDateTime' => now(),
            ]);
        } else {
            // Disabling a menu disables its entire subtree too: a parent can
            // never be inactive while a child stays active.
            $ids = $this->descendantIds($menu->menuID);
            $ids[] = $menu->menuID;
            Menu::query()->whereIn('menuID', $ids)->update([
                'status' => 0,
                'modifiedUser' => $userId,
                'modifiedDateTime' => now(),
            ]);
        }

        ActivityLogger::record(
            $status === 1 ? 'ENABLE' : 'DISABLE',
            'ACL_MENU',
            $userId,
            'menu',
            $menu->menuID,
            'Menu '.($status === 1 ? 'enabled' : 'disabled').': '.$menu->menuName,
        );

        return response()->json(['menu' => $menu->fresh()]);
    }

    /**
     * Enable every ancestor of a menu so it can never dangle under an inactive
     * parent.
     */
    private function enableAncestors(int $menuID, int $userId): void
    {
        $ids = $this->ancestorIds($menuID);

        if ($ids !== []) {
            Menu::query()->whereIn('menuID', $ids)->update([
                'status' => 1,
                'modifiedUser' => $userId,
                'modifiedDateTime' => now(),
            ]);
        }
    }

    /**
     * @return array<int>
     */
    private function ancestorIds(int $menuID): array
    {
        $ids = [];
        $parents = Menu::query()->pluck('parentMenuID', 'menuID');

        $current = (int) ($parents[$menuID] ?? 0);

        while ($current !== 0) {
            if (in_array($current, $ids, true)) {
                break;
            }
            $ids[] = $current;
            $next = (int) ($parents[$current] ?? 0);
            if ($next === $current) {
                break;
            }
            $current = $next;
        }

        return $ids;
    }

    /**
     * @return array<int>
     */
    private function descendantIds(int $menuID): array
    {
        $ids = [];
        $children = Menu::query()->where('parentMenuID', $menuID)->pluck('menuID')->all();

        foreach ($children as $child) {
            $ids[] = $child;
            $ids = array_merge($ids, $this->descendantIds((int) $child));
        }

        return $ids;
    }

    private function grantAllButtons(Menu $menu, int $userId): void
    {
        foreach ($menu->forms as $form) {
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

    private function validated(Request $request): array
    {
        $data = $request->validate([
            'menuName' => ['required', 'string', 'max:60'],
            // Section heading shown above a top-level menu group (optional)
            'headingName' => ['nullable', 'string', 'max:60'],
            'parentMenuID' => ['nullable', 'integer', 'exists:menu_master,menuID'],
            'iconClass' => ['nullable', 'string', 'max:60'],
            // Route / action: mandatory for child menus; optional for
            // top-level menus since some of them are real pages (Dashboard,
            // Reports). DB triggers enforce the same rule - see the
            // menu_parent_href migrations.
            'hrefAction' => [
                'nullable',
                'string',
                'max:100',
                function (string $attribute, mixed $value, \Closure $fail) use ($request) {
                    $isChild = filled($request->input('parentMenuID'));

                    if ($isChild && trim((string) $value) === '') {
                        $fail('Route / action is required for a child menu.');
                    }
                },
            ],
            'description' => ['nullable', 'string', 'max:1000'],
            'indexNo' => ['nullable', 'integer'],
            'status' => ['nullable', 'integer', 'in:0,1'],
        ]);

        // Normalise: trim, and store NULL when blank
        $data['hrefAction'] = filled(trim($data['hrefAction'] ?? ''))
            ? trim($data['hrefAction'])
            : null;

        return $data;
    }
}
