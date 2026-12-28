<?php

namespace App\Services;

use App\Models\Form;
use App\Models\Menu;
use App\Models\RoleAllocation;
use App\Models\User;
use Illuminate\Support\Collection;

/**
 * The core port of chaitanya's Usermodel::userLeftMenuList.
 *
 * For a user it resolves the role -> form_button_allocation -> form_master
 * -> menu_master chain and produces:
 *   - a nested menu tree (groups with children) for the sidebar, and
 *   - CASL rules [{action, subject}] for the frontend permission engine.
 *
 * Default role (ISDefault='Y') users get 'manage all' + every active menu.
 */
class PermissionService
{
    public const ACTION_BY_BUTTON = [
        1 => 'read',    // List
        2 => 'create',  // Add
        3 => 'read',    // View
        4 => 'update',  // Edit
        5 => 'delete',  // Delete
        7 => 'export',  // Export
    ];

    /** Exports are reserved for the default (Admin) role. */
    public const ADMIN_ONLY_ACTIONS = ['export'];

    /**
     * @return array{menus: array, rules: array}
     */
    public function forUser(User $user): array
    {
        if ($this->isAdmin($user)) {
            return $this->forDefaultRole();
        }

        if ($user->role_id === null) {
            return ['menus' => [], 'rules' => []];
        }

        $rows = RoleAllocation::query()
            ->join('form_button_allocation as a', 'a.formButtonAllocationID', '=', 'user_role_details.formButtonAllocationID')
            ->join('form_master as b', 'b.formID', '=', 'a.formID')
            ->join('menu_master as c', 'c.menuID', '=', 'b.menuID')
            ->where('user_role_details.userRoleID', $user->role_id)
            ->where('user_role_details.status', 1)
            ->where('a.status', 1)
            ->where('b.status', 1)
            ->where('c.status', 1)
            ->orderByRaw('COALESCE(c.parentMenuID, 0)')
            ->orderBy('c.indexNo')
            ->orderBy('c.menuID')
            ->get([
                'c.menuID',
                'c.menuName',
                'c.headingName',
                'c.parentMenuID',
                'c.iconClass',
                'c.hrefAction',
                'c.indexNo',
                'b.formID',
                'b.formName',
                'a.formButtonID',
            ]);

        return $this->buildPayload($rows);
    }

    public function can(User $user, string $action, ?string $subject = null): bool
    {
        if (in_array($action, self::ADMIN_ONLY_ACTIONS, true)) {
            return $this->isAdmin($user);
        }

        if ($subject === null || $subject === 'all') {
            return $this->isAdmin($user);
        }

        if ($this->isAdmin($user)) {
            return true;
        }

        if ($user->role_id === null) {
            return false;
        }

        $buttons = $this->buttonsForForm($user, $subject);

        return in_array($action, array_map(
            fn (int $buttonId) => self::ACTION_BY_BUTTON[$buttonId] ?? null,
            $buttons,
        ), true);
    }

    public function isAdmin(User $user): bool
    {
        if ($user->role === null) {
            return false;
        }

        return $user->role->isDefault()
            || strcasecmp((string) $user->role->userRoleName, 'Admin') === 0;
    }

    /**
     * @return array<int>
     */
    private function buttonsForForm(User $user, string $formName): array
    {
        return RoleAllocation::query()
            ->join('form_button_allocation as a', 'a.formButtonAllocationID', '=', 'user_role_details.formButtonAllocationID')
            ->join('form_master as b', 'b.formID', '=', 'a.formID')
            ->where('user_role_details.userRoleID', $user->role_id)
            ->where('user_role_details.status', 1)
            ->where('a.status', 1)
            ->where('b.status', 1)
            ->where('b.formName', $formName)
            ->pluck('a.formButtonID')
            ->map(fn ($id) => (int) $id)
            ->all();
    }

    private function forDefaultRole(): array
    {
        $menus = Menu::query()
            ->where('status', 1)
            ->orderByRaw('COALESCE(parentMenuID, 0)')
            ->orderBy('indexNo')
            ->orderBy('menuID')
            ->get();

        $visible = $this->resolveVisibleMenus($menus->pluck('menuID')->all());

        $forms = Form::query()
            ->where('status', 1)
            ->get(['formID', 'formName', 'menuID'])
            ->whereIn('menuID', array_keys($visible))
            ->values();

        $rules = [];

        if ($forms->isNotEmpty()) {
            $rules[] = ['action' => 'manage', 'subject' => 'all'];
        }

        return [
            'menus' => $this->buildTree(collect($visible)->values(), $forms),
            'rules' => $rules,
        ];
    }

    /**
     * @param  Collection<int, object>  $rows
     * @return array{menus: array, rules: array}
     */
    private function buildPayload(Collection $rows): array
    {
        $menusById = [];
        $formsByMenu = [];
        $rules = [];

        foreach ($rows as $row) {
            if (! isset($menusById[$row->menuID])) {
                $menusById[$row->menuID] = [
                    'menuID' => $row->menuID,
                    'menuName' => $row->menuName,
                    'headingName' => $row->headingName,
                    'parentMenuID' => $row->parentMenuID,
                    'iconClass' => $row->iconClass,
                    'description' => $row->description,
                    'hrefAction' => $row->hrefAction,
                    'indexNo' => $row->indexNo,
                ];
            }

            $formsByMenu[$row->menuID][$row->formID] = $row->formName;

            $action = self::ACTION_BY_BUTTON[$row->formButtonID] ?? null;
            if ($action !== null && in_array($action, self::ADMIN_ONLY_ACTIONS, true)) {
                continue;
            }
            if ($action !== null && ! in_array($action, ['read'], true) && ! $this->ruleExists($rules, $action, $row->formName)) {
                $rules[] = ['action' => $action, 'subject' => $row->formName];
            }
            if ($action === 'read' && ! $this->ruleExists($rules, 'read', $row->formName)) {
                $rules[] = ['action' => 'read', 'subject' => $row->formName];
            }
        }

        $menusById = $this->resolveVisibleMenus(array_keys($menusById));
        $formsByMenu = array_intersect_key($formsByMenu, $menusById);

        $visibleFormNames = collect($formsByMenu)
            ->flatMap(fn ($forms) => array_values($forms))
            ->flip();
        $rules = array_values(array_filter(
            $rules,
            fn (array $rule) => isset($visibleFormNames[$rule['subject']]),
        ));

        $tree = $this->buildTree(
            collect($menusById)->values(),
            collect($formsByMenu)->flatMap(fn ($forms, $menuId) => collect($forms)->map(
                fn (string $formName, int $formId) => (object) ['formID' => $formId, 'formName' => $formName, 'menuID' => (int) $menuId],
            ))->values(),
        );

        return ['menus' => $tree, 'rules' => $rules];
    }

    /**
     * Menus granted via forms are leaf nodes; their group ancestors are not
     * part of the grant rows, so they are pulled in from menu_master so the
     * tree nests under the real group headings.
     *
     * A menu is only visible when its ENTIRE ancestor chain is active - a
     * disabled parent (status != 1) hides its whole subtree, even children
     * whose own status is still 1.
     *
     * @param  array<int>  $menuIds
     * @return array<int, array<string, mixed>> menuID => menu row (active-chain members only)
     */
    private function resolveVisibleMenus(array $menuIds): array
    {
        $all = Menu::query()
            ->get(['menuID', 'menuName', 'headingName', 'parentMenuID', 'iconClass', 'hrefAction', 'description', 'indexNo', 'status']);

        $parents = [];
        $rows = [];

        foreach ($all as $menu) {
            $parents[$menu->menuID] = $menu->parentMenuID ? (int) $menu->parentMenuID : null;
            $rows[$menu->menuID] = [
                'menuID' => $menu->menuID,
                'menuName' => $menu->menuName,
                'headingName' => $menu->headingName,
                'parentMenuID' => $menu->parentMenuID ? (int) $menu->parentMenuID : null,
                'iconClass' => $menu->iconClass,
                'description' => $menu->description,
                'hrefAction' => $menu->hrefAction,
                'indexNo' => $menu->indexNo,
                'status' => (int) $menu->status,
            ];
        }

        $visible = [];

        foreach ($menuIds as $menuId) {
            $current = (int) $menuId;
            $seen = [];
            $chain = [];
            $ok = true;

            while ($current !== null) {
                if (isset($seen[$current])) {
                    $ok = false;
                    break;
                }
                $seen[$current] = true;
                $chain[] = $current;

                if (($rows[$current]['status'] ?? 0) !== 1) {
                    $ok = false;
                    break;
                }

                $current = $parents[$current] ?? null;
            }

            if ($ok) {
                foreach ($chain as $id) {
                    $visible[$id] = $rows[$id];
                }
            }
        }

        return $visible;
    }

    private function ruleExists(array $rules, string $action, string $subject): bool
    {
        foreach ($rules as $rule) {
            if ($rule['action'] === $action && $rule['subject'] === $subject) {
                return true;
            }
        }

        return false;
    }

    /**
     * Build the nested tree the same way chaitanya's sidebar.php does:
     * group = menu with parentMenuID null/0, children = leaves; missing
     * parents are synthesized so children never dangle.
     *
     * @param  Collection<int, Menu|object>  $menus
     * @param  Collection<int, Form|object>  $forms
     */
    private function buildTree(Collection $menus, Collection $forms): array
    {
        $nodes = [];
        foreach ($menus as $menu) {
            if (is_array($menu)) {
                $menu = (object) $menu;
            }
            $nodes[$menu->menuID] = [
                'menuID' => $menu->menuID,
                'menuName' => $menu->menuName,
                'headingName' => $menu->headingName,
                'parentMenuID' => $menu->parentMenuID ? (int) $menu->parentMenuID : null,
                'iconClass' => $menu->iconClass,
                'description' => $menu->description,
                'hrefAction' => $menu->hrefAction,
                'indexNo' => $menu->indexNo,
                'children' => [],
            ];
        }

        foreach ($forms as $form) {
            if (isset($nodes[$form->menuID])) {
                $nodes[$form->menuID]['children'][] = [
                    'formID' => $form->formID,
                    'formName' => $form->formName,
                    'menuID' => $form->menuID,
                ];
            }
        }

        $root = [];

        foreach ($nodes as $id => &$node) {
            $parentId = $node['parentMenuID'];
            if ($parentId !== null && isset($nodes[$parentId])) {
                $nodes[$parentId]['children'][] = &$node;
            } else {
                $root[] = &$node;
            }
        }
        unset($node);

        return $root;
    }
}
