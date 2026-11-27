<?php

namespace Database\Seeders;

use App\Models\Form;
use App\Models\FormButtonAllocation;
use App\Models\Menu;
use App\Models\Role;
use App\Models\RoleAllocation;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Seeds the admin-only "Application Rules" screen (Access Control > Application Rules).
 *
 * Mirrors the ApplicationSettingsSeeder pattern exactly: one menu row plus one
 * form whose formName is the CASL subject / Vue route name, granted to the Admin
 * (default) role only, so a non-admin can neither see the sidebar entry nor pass
 * the can:read,application-rules middleware (the controller additionally
 * re-checks PermissionService::isAdmin()).
 *
 * Buttons: 1 (List -> read), 2 (Add -> create), 4 (Edit -> update) and
 * 5 (Delete -> delete). A rules screen is plain CRUD, so those four are all it
 * needs.
 *
 * No form_button_master row is created: the button a rule is attached to is
 * chosen by the administrator from the Buttons master, which they maintain.
 */
class ApplicationRulesSeeder extends Seeder
{
    use WithoutModelEvents;

    private const SUBJECT = 'application-rules';

    /** @var array<int, int> */
    private const ADMIN_BUTTONS = [1, 2, 4, 5];

    public function run(): void
    {
        $defaultRole = Role::query()->where('ISDefault', 'Y')->firstOrFail();

        DB::transaction(function () use ($defaultRole) {
            $form = Form::firstOrCreate(
                ['formName' => self::SUBJECT],
                ['menuID' => $this->menu()->menuID, 'status' => 1],
            );

            $this->grant($defaultRole, $form);

            $this->command?->info('Application Rules menu + admin grant seeded.');
        });
    }

    private function menu(): Menu
    {
        // The screen belongs to the existing Access Control group, so it is added
        // as a child of that menu rather than duplicating the whole ACL tree.
        $parent = Menu::query()->where('menuName', 'Access Control')->whereNull('parentMenuID')->firstOrFail();

        return Menu::firstOrCreate(
            ['menuName' => 'Application Rules', 'parentMenuID' => $parent->menuID],
            [
                'iconClass' => 'tabler-info-circle',
                'hrefAction' => self::SUBJECT,
                'indexNo' => 700,
                'status' => 1,
            ],
        );
    }

    private function grant(Role $role, Form $form): void
    {
        foreach (self::ADMIN_BUTTONS as $buttonId) {
            $allocation = FormButtonAllocation::firstOrCreate(
                ['formID' => $form->formID, 'formButtonID' => $buttonId],
                ['status' => 1],
            );

            RoleAllocation::firstOrCreate(
                ['userRoleID' => $role->userRoleID, 'formButtonAllocationID' => $allocation->formButtonAllocationID],
                ['status' => 1],
            );
        }
    }
}
