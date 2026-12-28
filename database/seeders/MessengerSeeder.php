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

class MessengerSeeder extends Seeder
{
    use WithoutModelEvents;

    private const SUBJECTS = ['messenger', 'messenger-retention'];

    public function run(): void
    {
        $defaultRole = Role::query()->where('ISDefault', 'Y')->firstOrFail();
        $doctorRole = Role::query()->where('userRoleName', 'Doctor')->first();

        DB::transaction(function () use ($defaultRole, $doctorRole): void {
            $menu = $this->menu();

            foreach (self::SUBJECTS as $subject) {
                $this->grantRole($defaultRole, $menu, $subject, [1, 2, 3, 4, 5]);
            }

            if ($doctorRole !== null) {
                $this->grantRole($doctorRole, $menu, 'messenger', [1, 2, 3, 4, 5]);
            }

            $this->command?->info('Messenger permissions seeded.');
        });
    }

    private function menu(): Menu
    {
        return Menu::firstOrCreate(
            ['menuName' => 'Messenger', 'parentMenuID' => null],
            [
                'iconClass' => 'tabler-message-circle-2',
                'hrefAction' => 'apps-messenger',
                'indexNo' => 510,
                'status' => 1,
            ],
        );
    }

    /**
     * @param  array<int, int>  $buttonIds
     */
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
