<?php

namespace Database\Seeders;

use App\Models\Center;
use App\Models\Form;
use App\Models\FormButtonAllocation;
use App\Models\Role;
use App\Models\RoleAllocation;
use App\Models\User;
use App\Models\UserCenterAccess;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

/**
 * Demo user for verifying role-based gating: the Doctor role receives
 * limited access (read on selected dashboards + its own forms) and the
 * Doctor user can only see those menus and buttons.
 */
class DemoUserSeeder extends Seeder
{
    use WithoutModelEvents;

    public function run(): void
    {
        $doctorRole = Role::query()->where('userRoleName', 'Doctor')->firstOrFail();
        $email = env('AUTH_DOCTOR_EMAIL', 'doctor@demo.com');
        $password = env('AUTH_DOCTOR_PASSWORD', 'doctor@123');

        $user = User::updateOrCreate(
            ['email' => $email],
            [
                'name' => 'Demo Doctor',
                'user_name' => 'doctor',
                'email' => $email,
                'password' => Hash::make($password),
                'status' => 1,
                'role_id' => $doctorRole->userRoleID,
            ],
        );

        // Doctor grants: read on CRM dashboard, read on the ACL Users screen,
        // and read+create on the ACL Roles screen (to demo button gating).
        $grants = [
            ['dashboards-crm', [1, 3]],
            ['acl-users', [1, 3]],
            ['acl-roles', [1, 2, 3]],
        ];

        foreach ($grants as [$formName, $buttons]) {
            $form = Form::query()->where('formName', $formName)->first();
            if ($form === null) {
                continue;
            }

            foreach ($buttons as $buttonId) {
                $allocation = FormButtonAllocation::query()
                    ->where('formID', $form->formID)
                    ->where('formButtonID', $buttonId)
                    ->first();

                if ($allocation !== null) {
                    RoleAllocation::firstOrCreate(
                        ['userRoleID' => $doctorRole->userRoleID, 'formButtonAllocationID' => $allocation->formButtonAllocationID],
                        ['status' => 1],
                    );
                }
            }
        }

        $center = Center::query()->where('centerName', 'Wondercity')->first();
        if ($center !== null) {
            UserCenterAccess::firstOrCreate(
                ['userID' => $user->id, 'centerID' => $center->centerID],
                ['status' => 1],
            );
        }

        $this->command?->info(sprintf('Demo user ready: %s (role=Doctor)', $email));
    }
}