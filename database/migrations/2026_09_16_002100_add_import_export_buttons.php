<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Adds Import (6) and Export (7) button types to form_button_master,
 * allocates both to every existing form, and grants admin (role 1)
 * full permission on every new allocation.
 */
return new class extends Migration
{
    public function up(): void
    {
        $now = now();

        $buttons = [
            ['formButtonID' => 6, 'formButtonName' => 'Import', 'buttonIDName' => 'import'],
            ['formButtonID' => 7, 'formButtonName' => 'Export', 'buttonIDName' => 'export'],
        ];

        foreach ($buttons as $button) {
            DB::table('form_button_master')->insertOrIgnore($button + [
                'status' => 1,
                'createdUser' => 1,
                'createdDateTime' => $now,
            ]);
        }

        $formIDs = DB::table('form_master')->orderBy('formID')->pluck('formID');

        $allocations = [];

        foreach ($formIDs as $formID) {
            foreach ([6, 7] as $buttonID) {
                $allocations[] = [
                    'formID' => $formID,
                    'formButtonID' => $buttonID,
                    'status' => 1,
                    'createdUser' => 1,
                    'createdDateTime' => $now,
                ];
            }
        }

        DB::table('form_button_allocation')->insertOrIgnore($allocations);

        $allocationIDs = DB::table('form_button_allocation')
            ->whereIn('formButtonID', [6, 7])
            ->orderBy('formButtonAllocationID')
            ->pluck('formButtonAllocationID');

        $roleDetails = $allocationIDs->map(fn ($allocationID) => [
            'userRoleID' => 1,
            'formButtonAllocationID' => $allocationID,
            'status' => 1,
            'createdUser' => 1,
            'createdDateTime' => $now,
        ])->all();

        DB::table('user_role_details')->insertOrIgnore($roleDetails);
    }

    public function down(): void
    {
        DB::table('user_role_details')
            ->whereIn('formButtonAllocationID', function ($query) {
                $query->select('formButtonAllocationID')
                    ->from('form_button_allocation')
                    ->whereIn('formButtonID', [6, 7]);
            })
            ->delete();

        DB::table('form_button_allocation')
            ->whereIn('formButtonID', [6, 7])
            ->delete();

        DB::table('form_button_master')
            ->whereIn('formButtonID', [6, 7])
            ->delete();
    }
};
