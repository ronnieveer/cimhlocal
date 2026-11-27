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

class ReportLayoutSeeder extends Seeder
{
    use WithoutModelEvents;

    private const SUBJECT = 'report-layout';

    private const ADMIN_BUTTONS = [1, 4];

    public function run(): void
    {
        $defaultRole = Role::query()->where('ISDefault', 'Y')->firstOrFail();

        DB::transaction(function () use ($defaultRole) {
            $form = Form::firstOrCreate(
                ['formName' => self::SUBJECT],
                ['menuID' => $this->menu()->menuID, 'status' => 1],
            );

            foreach (self::ADMIN_BUTTONS as $buttonId) {
                $allocation = FormButtonAllocation::firstOrCreate(
                    ['formID' => $form->formID, 'formButtonID' => $buttonId],
                    ['status' => 1],
                );

                RoleAllocation::firstOrCreate(
                    ['userRoleID' => $defaultRole->userRoleID, 'formButtonAllocationID' => $allocation->formButtonAllocationID],
                    ['status' => 1],
                );
            }

            $this->command?->info('Report Layout menu + admin grant seeded.');
        });
    }

    private function menu(): Menu
    {
        $parent = Menu::query()->where('menuName', 'Access Control')->whereNull('parentMenuID')->firstOrFail();

        return Menu::firstOrCreate(
            ['menuName' => 'Report Layout', 'parentMenuID' => $parent->menuID],
            [
                'iconClass' => 'tabler-layout',
                'hrefAction' => self::SUBJECT,
                'indexNo' => 610,
                'status' => 1,
            ],
        );
    }
}
