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
 * Seeds the AI Assistant permission subjects.
 *
 * A single inert "AI Assistant" menu row hosts three forms whose formName is
 * the CASL subject used by the can:{action},{subject} middleware and the
 * API's PermissionService checks:
 *
 *   - ai-assistant : read => view the assistant, create => send chat messages
 *   - ai-export    : create => request exports (PDF/Excel/CSV)
 *   - ai-backup    : create => request the fixed backup service
 *
 * The menu row has no hrefAction, so no sidebar item is rendered for it
 * (nav links require an action-bearing route). The Admin (default) role gets
 * all buttons; the Doctor role gets chat + export but not backup, which lets
 * role gating be demoed through the assistant itself.
 */
class AiAssistantSeeder extends Seeder
{
    use WithoutModelEvents;

    private const SUBJECTS = ['ai-assistant', 'ai-export', 'ai-backup'];

    public function run(): void
    {
        $defaultRole = Role::query()->where('ISDefault', 'Y')->firstOrFail();
        $doctorRole = Role::query()->where('userRoleName', 'Doctor')->first();

        DB::transaction(function () use ($defaultRole, $doctorRole) {
            $menu = $this->menu();

            foreach (self::SUBJECTS as $subject) {
                $this->grantRole($defaultRole, $menu, $subject, [1, 2, 3, 4, 5]);
            }

            if ($doctorRole !== null) {
                $this->grantRole($doctorRole, $menu, 'ai-assistant', [1, 2, 3]);
                $this->grantRole($doctorRole, $menu, 'ai-export', [1, 2]);
            }

            $this->command?->info('AI Assistant permissions seeded.');
        });
    }

    private function menu(): Menu
    {
        return Menu::firstOrCreate(
            ['menuName' => 'AI Assistant', 'parentMenuID' => null],
            [
                'iconClass' => 'tabler-message-circle-2',
                'hrefAction' => '',
                'indexNo' => 500,
                'status' => 1,
            ],
        );
    }

    /** @param  array<int>  $buttonIds */
    private function grantRole(Role $role, Menu $menu, string $subject, array $buttonIds): void
    {
        $form = Form::firstOrCreate(
            ['formName' => $subject],
            ['menuID' => $menu->menuID, 'status' => 1],
        );

        foreach ($buttonIds as $buttonId) {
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
