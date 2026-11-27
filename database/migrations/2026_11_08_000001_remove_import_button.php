<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Removes the Import (6) button type that was introduced by
 * 2026_09_16_002100_add_import_export_buttons.php (the Export (7) button stays).
 *
 * The CSV-import feature was retired: the per-page Import CSV buttons and the
 * shared useImportCsv composable were removed, so the access-center resources
 * for it must go as well - role grants (user_role_details), the per-form
 * allocations (form_button_allocation) and the button catalogue row itself
 * (form_button_master) so no ACL screen still offers the permission.
 *
 * Foreign keys on form_button_allocation.formButtonID and
 * user_role_details.formButtonAllocationID cascade, but the grants are
 * deleted explicitly (mirroring the add-migration's down()) to keep the
 * cleanup self-documenting.
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::table('user_role_details')
            ->whereIn('formButtonAllocationID', function ($query) {
                $query->select('formButtonAllocationID')
                    ->from('form_button_allocation')
                    ->where('formButtonID', 6);
            })
            ->delete();

        DB::table('form_button_allocation')
            ->where('formButtonID', 6)
            ->delete();

        DB::table('form_button_master')
            ->where('formButtonID', 6)
            ->delete();
    }

    public function down(): void
    {
        // Restore the exact state the retired import feature relied on:
        // button row + an allocation per form + admin role grants.
        $now = now();

        DB::table('form_button_master')->insertOrIgnore([
            'formButtonID' => 6,
            'formButtonName' => 'Import',
            'buttonIDName' => 'import',
            'status' => 1,
            'createdUser' => 1,
            'createdDateTime' => $now,
        ]);

        $formIDs = DB::table('form_master')->orderBy('formID')->pluck('formID');

        $existing = DB::table('form_button_allocation')
            ->where('formButtonID', 6)
            ->pluck('formID')
            ->flip();

        $allocations = $formIDs
            ->filter(fn ($formID) => ! $existing->has($formID))
            ->map(fn ($formID) => [
                'formID' => $formID,
                'formButtonID' => 6,
                'status' => 1,
                'createdUser' => 1,
                'createdDateTime' => $now,
            ])
            ->values()
            ->all();

        if ($allocations !== []) {
            DB::table('form_button_allocation')->insertOrIgnore($allocations);
        }

        $allocationIDs = DB::table('form_button_allocation')
            ->where('formButtonID', 6)
            ->pluck('formButtonAllocationID');

        $roleDetails = $allocationIDs
            ->map(fn ($allocationID) => [
                'userRoleID' => 1,
                'formButtonAllocationID' => $allocationID,
                'status' => 1,
                'createdUser' => 1,
                'createdDateTime' => $now,
            ])
            ->all();

        DB::table('user_role_details')->insertOrIgnore($roleDetails);
    }
};
