<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Menu;
use App\Services\ActivityLogger;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class MenuController extends Controller
{
    public function index(): JsonResponse
    {
        $menus = Menu::query()
            ->withCount('children')
            ->with('parent:menuID,menuName')
            ->orderBy('parentMenuID')
            ->orderBy('indexNo')
            ->get();

        return response()->json(['menus' => $menus]);
    }

    public function store(Request $request): JsonResponse
    {
        $data = $this->validated($request);

        $menu = Menu::create($data + [
            'createdUser' => $request->user()->id,
            'createdDateTime' => now(),
        ]);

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
        ActivityLogger::record('DELETE', 'ACL_MENU', $request->user()->id, 'menu', $menu->menuID, 'Menu deleted: '.$menu->menuName);

        $menu->delete();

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

    private function validated(Request $request): array
    {
        return $request->validate([
            'menuName' => ['required', 'string', 'max:60'],
            'parentMenuID' => ['nullable', 'integer', 'exists:menu_master,menuID'],
            'iconClass' => ['nullable', 'string', 'max:60'],
            'hrefAction' => ['nullable', 'string', 'max:100'],
            'indexNo' => ['nullable', 'integer'],
            'status' => ['nullable', 'integer', 'in:0,1'],
        ]);
    }
}