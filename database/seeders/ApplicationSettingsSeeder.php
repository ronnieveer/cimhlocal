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
 * Seeds the admin-only "Application Settings" screen.
 *
 * Mirrors the AiAssistantSeeder pattern: one menu row plus one form whose
 * formName is the CASL subject / Vue route name ('application-settings'),
 * granted to the Admin (default) role only. The Doctor role is deliberately
 * skipped, so a non-admin can neither see the sidebar entry nor pass the
 * can:read,application-settings middleware (the controller additionally
 * re-checks PermissionService::isAdmin()).
 *
 * Buttons: 1 (List -> read) and 4 (Edit -> update). A settings screen has no
 * add/delete, so those buttons are intentionally not allocated.
 */
class ApplicationSettingsSeeder extends Seeder
{
    use WithoutModelEvents;

    private const SUBJECT = 'application-settings';

    /** @var array<int, int> */
    private const ADMIN_BUTTONS = [1, 4];

    public function run(): void
    {
        $defaultRole = Role::query()->where('ISDefault', 'Y')->firstOrFail();

        DB::transaction(function () use ($defaultRole) {
            $form = Form::firstOrCreate(
                ['formName' => self::SUBJECT],
                ['menuID' => $this->menu()->menuID, 'status' => 1],
            );

            $this->grant($defaultRole, $form);

            $this->command?->info('Application Settings menu + admin grant seeded.');
        });
    }

    private function menu(): Menu
    {
        // The screen belongs to the existing Access Control group, so it is added
        // as a child of that menu rather than duplicating the whole ACL tree.
        $parent = Menu::query()->where('menuName', 'Access Control')->whereNull('parentMenuID')->firstOrFail();

        return Menu::firstOrCreate(
            ['menuName' => 'Application Settings', 'parentMenuID' => $parent->menuID],
            [
                'iconClass' => 'tabler-settings',
                'hrefAction' => self::SUBJECT,
                'indexNo' => 600,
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
