<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class ChaitanyaLegacyAccessSeeder extends Seeder
{
    use WithoutModelEvents;

    private const LEGACY_SCHEMA = 'chaitanyadb';

    public function run(): void
    {
        if (app()->environment('testing') || ! $this->legacyTableExists('user')) {
            return;
        }

        DB::statement('SET FOREIGN_KEY_CHECKS=0');

        try {
            $this->copyCompanies();
            $this->copyCenters();
            $this->copyRoles();
            $this->copyMenus();
            $this->call(ChaitanyaMenuLayoutSeeder::class);
            $this->copyForms();
            $this->copyFormButtons();
            $this->copyFormButtonAllocations();
            $this->copyRoleDetails();
            $this->call(ChaitanyaUserSeeder::class);
            $this->copyUserCenterAccess();
            $this->syncUsersFromLegacy();
        } finally {
            DB::statement('SET FOREIGN_KEY_CHECKS=1');
        }

        $this->command?->info('Legacy access data synced from chaitanyadb.');
    }

    private function copyCompanies(): void
    {
        if (! $this->legacyTableExists('company_master') || ! Schema::hasTable('company_master')) {
            return;
        }

        $rows = DB::table(self::LEGACY_SCHEMA.'.company_master')
            ->select([
                'companyMasterID',
                'companyFullName',
                'companyShortName',
                'companyAddress',
                'city',
                'companyPhone1',
                'companyPhone2',
                'companyEmail1',
                'companyEmail2',
                'comRegNo',
                'coacname',
                'coacno',
                'cobank',
                'cobranch',
                'coifsc',
                'codirector',
                'codesig',
                'note',
                'image',
                'qrbank',
                'status',
                'createdUser',
                'createdDateTime',
                'modifiedUser',
                'modifiedDateTime',
            ])
            ->orderBy('companyMasterID')
            ->get();

        foreach ($rows as $row) {
            DB::table('company_master')->updateOrInsert(
                ['companyID' => (int) $row->companyMasterID],
                [
                    'companyFullName' => trim((string) $row->companyFullName),
                    'companyShortName' => trim((string) $row->companyShortName),
                    'companyAddress' => (string) $row->companyAddress,
                    'city' => (string) $row->city,
                    'companyPhone1' => (string) $row->companyPhone1,
                    'companyPhone2' => (string) $row->companyPhone2,
                    'companyEmail1' => (string) $row->companyEmail1,
                    'companyEmail2' => (string) $row->companyEmail2,
                    'comRegNo' => (string) $row->comRegNo,
                    'coacname' => (string) $row->coacname,
                    'coacno' => (string) $row->coacno,
                    'cobank' => (string) $row->cobank,
                    'cobranch' => (string) $row->cobranch,
                    'coifsc' => (string) $row->coifsc,
                    'codirector' => (string) $row->codirector,
                    'codesig' => (string) $row->codesig,
                    'note' => (string) $row->note,
                    'image' => (string) $row->image,
                    'qrbank' => (string) $row->qrbank,
                    'status' => (int) $row->status,
                    'version' => 1,
                    'createdUser' => $row->createdUser,
                    'createdDateTime' => $this->dateValue($row->createdDateTime),
                    'modifiedUser' => $row->modifiedUser,
                    'modifiedDateTime' => $this->dateValue($row->modifiedDateTime),
                ],
            );
        }
    }

    private function copyCenters(): void
    {
        if (! $this->legacyTableExists('center_master') || ! Schema::hasTable('center_master')) {
            return;
        }

        $rows = DB::table(self::LEGACY_SCHEMA.'.center_master')
            ->select(['centerID', 'centerName', 'locationID', 'companyMasterID', 'maxCapacity', 'centerAddr', 'centerPincode', 'status', 'createdUser', 'createdDateTime', 'modifiedUser', 'modifiedDateTime'])
            ->orderBy('centerID')
            ->get();

        foreach ($rows as $row) {
            DB::table('center_master')->updateOrInsert(
                ['centerID' => (int) $row->centerID],
                [
                    'centerName' => $row->centerName,
                    'locationID' => $row->locationID,
                    'companyMasterID' => $row->companyMasterID,
                    'maxCapacity' => $row->maxCapacity,
                    'centerAddr' => $row->centerAddr,
                    'centerPincode' => $row->centerPincode,
                    'status' => (int) $row->status,
                    'version' => 1,
                    'createdUser' => $row->createdUser,
                    'createdDateTime' => $this->dateValue($row->createdDateTime),
                    'modifiedUser' => $row->modifiedUser,
                    'modifiedDateTime' => $this->dateValue($row->modifiedDateTime),
                ],
            );
        }
    }

    private function copyRoles(): void
    {
        if (! $this->legacyTableExists('user_role_master')) {
            return;
        }

        $rows = DB::table(self::LEGACY_SCHEMA.'.user_role_master')
            ->select(['userRoleID', 'userRoleName', 'ISDefault', 'status', 'createdUser', 'createdDateTime', 'modifiedUser', 'modifiedDateTime'])
            ->orderBy('userRoleID')
            ->get();

        foreach ($rows as $row) {
            $isDefault = strcasecmp((string) $row->userRoleName, 'Admin') === 0 ? 'Y' : 'N';

            DB::table('user_role_master')->updateOrInsert(
                ['userRoleID' => (int) $row->userRoleID],
                [
                    'userRoleName' => $row->userRoleName,
                    'ISDefault' => $isDefault,
                    'status' => (int) $row->status,
                    'createdUser' => $row->createdUser,
                    'createdDateTime' => $this->dateValue($row->createdDateTime),
                    'modifiedUser' => $row->modifiedUser,
                    'modifiedDateTime' => $this->dateValue($row->modifiedDateTime),
                ],
            );
        }
    }

    private function copyMenus(): void
    {
        if (! $this->legacyTableExists('menu_master')) {
            return;
        }

        $rows = DB::table(self::LEGACY_SCHEMA.'.menu_master')
            ->select(['menuID', 'menuName', 'parentMenuId', 'iconClass', 'hrefAction', 'indexNo', 'status', 'createdUser', 'createdDateTime', 'modifiedUser', 'modifiedDatetime'])
            ->orderBy('menuID')
            ->get();

        foreach ($rows as $row) {
            DB::table('menu_master')->updateOrInsert(
                ['menuID' => (int) $row->menuID],
                [
                    'menuName' => $row->menuName,
                    'headingName' => null,
                    'parentMenuID' => $row->parentMenuId !== null ? (int) $row->parentMenuId : null,
                    'iconClass' => $row->iconClass,
                    'hrefAction' => $row->hrefAction ?? '',
                    'description' => null,
                    'indexNo' => $row->indexNo,
                    'status' => (int) $row->status,
                    'createdUser' => $row->createdUser,
                    'createdDateTime' => $this->dateValue($row->createdDateTime),
                    'modifiedUser' => $row->modifiedUser,
                    'modifiedDateTime' => $this->dateValue($row->modifiedDatetime),
                ],
            );
        }
    }

    private function copyForms(): void
    {
        if (! $this->legacyTableExists('form_master')) {
            return;
        }

        $rows = DB::table(self::LEGACY_SCHEMA.'.form_master')
            ->select(['formID', 'formName', 'menuID', 'status', 'createdUser', 'createdDateTime', 'modifiedUser', 'modifiedDateTime'])
            ->orderBy('formID')
            ->get();

        foreach ($rows as $row) {
            $menuId = (int) $row->menuID;

            if ($menuId <= 0 || ! DB::table('menu_master')->where('menuID', $menuId)->exists()) {
                continue;
            }

            DB::table('form_master')->updateOrInsert(
                ['formID' => (int) $row->formID],
                [
                    'formName' => $row->formName,
                    'menuID' => $menuId,
                    'status' => (int) $row->status,
                    'createdUser' => $row->createdUser,
                    'createdDateTime' => $this->dateValue($row->createdDateTime),
                    'modifiedUser' => $row->modifiedUser,
                    'modifiedDateTime' => $this->dateValue($row->modifiedDateTime),
                ],
            );
        }
    }

    private function copyFormButtons(): void
    {
        if (! $this->legacyTableExists('form_button_master')) {
            return;
        }

        $rows = DB::table(self::LEGACY_SCHEMA.'.form_button_master')
            ->select(['formButtonID', 'formButtonName', 'buttonIDName', 'status', 'createdUser', 'createdDateTime', 'modifiedUser', 'modifiedDateTime'])
            ->orderBy('formButtonID')
            ->get();

        foreach ($rows as $row) {
            DB::table('form_button_master')->updateOrInsert(
                ['formButtonID' => (int) $row->formButtonID],
                [
                    'formButtonName' => $row->formButtonName,
                    'buttonIDName' => $row->buttonIDName,
                    'status' => (int) $row->status,
                    'createdUser' => $row->createdUser,
                    'createdDateTime' => $this->dateValue($row->createdDateTime),
                    'modifiedUser' => $row->modifiedUser,
                    'modifiedDateTime' => $this->dateValue($row->modifiedDateTime),
                ],
            );
        }
    }

    private function copyFormButtonAllocations(): void
    {
        if (! $this->legacyTableExists('form_button_allocation')) {
            return;
        }

        $rows = DB::table(self::LEGACY_SCHEMA.'.form_button_allocation')
            ->select(['formButtonAllocationID', 'formID', 'formButtonID', 'status', 'createdUser', 'createdDateTime', 'modifiedUser', 'modifiedDateTime'])
            ->orderBy('formButtonAllocationID')
            ->get();

        foreach ($rows as $row) {
            $formId = (int) $row->formID;
            $buttonId = (int) $row->formButtonID;

            if (! DB::table('form_master')->where('formID', $formId)->exists()) {
                continue;
            }

            if (! DB::table('form_button_master')->where('formButtonID', $buttonId)->exists()) {
                continue;
            }

            DB::table('form_button_allocation')->updateOrInsert(
                ['formButtonAllocationID' => (int) $row->formButtonAllocationID],
                [
                    'formID' => $formId,
                    'formButtonID' => $buttonId,
                    'status' => (int) $row->status,
                    'createdUser' => $row->createdUser,
                    'createdDateTime' => $this->dateValue($row->createdDateTime),
                    'modifiedUser' => $row->modifiedUser,
                    'modifiedDateTime' => $this->dateValue($row->modifiedDateTime),
                ],
            );
        }
    }

    private function copyRoleDetails(): void
    {
        if (! $this->legacyTableExists('user_role_details')) {
            return;
        }

        $rows = DB::table(self::LEGACY_SCHEMA.'.user_role_details')
            ->select(['userRoleDetailID', 'userRoleID', 'formButtonAllocationID', 'status', 'createdUser', 'createdDateTime', 'modifiedUser', 'modifiedDateTime'])
            ->orderBy('userRoleDetailID')
            ->get();

        foreach ($rows as $row) {
            $roleId = (int) $row->userRoleID;
            $allocationId = (int) $row->formButtonAllocationID;

            if ($roleId <= 0 || $allocationId <= 0) {
                continue;
            }

            if (! DB::table('user_role_master')->where('userRoleID', $roleId)->exists()) {
                continue;
            }

            if (! DB::table('form_button_allocation')->where('formButtonAllocationID', $allocationId)->exists()) {
                continue;
            }

            DB::table('user_role_details')->updateOrInsert(
                ['userRoleDetailID' => (int) $row->userRoleDetailID],
                [
                    'userRoleID' => $roleId,
                    'formButtonAllocationID' => $allocationId,
                    'status' => (int) $row->status,
                    'createdUser' => $row->createdUser,
                    'createdDateTime' => $this->dateValue($row->createdDateTime),
                    'modifiedUser' => $row->modifiedUser,
                    'modifiedDateTime' => $this->dateValue($row->modifiedDateTime),
                ],
            );
        }
    }

    private function copyUserCenterAccess(): void
    {
        if (! $this->legacyTableExists('user_center_access_details') || ! Schema::hasTable('user_center_access_details')) {
            return;
        }

        $rows = DB::table(self::LEGACY_SCHEMA.'.user_center_access_details')
            ->select(['CenterAccessID', 'userID', 'centerID', 'status', 'createdUser', 'createdDateTime', 'modifiedUser', 'modifiedDateTime'])
            ->orderBy('userID')
            ->orderByRaw('status desc')
            ->orderByDesc('CenterAccessID')
            ->get();

        $seen = [];

        foreach ($rows as $row) {
            $userId = (int) $row->userID;
            $centerId = (int) $row->centerID;
            $key = $userId.':'.$centerId;

            if ($userId <= 0 || $centerId <= 0 || isset($seen[$key])) {
                continue;
            }

            $seen[$key] = true;
            $this->upsertCenterAccess($userId, $centerId, (int) $row->status, $row->createdUser, $row->createdDateTime, $row->modifiedUser, $row->modifiedDateTime);
        }

        $legacyUsers = DB::table(self::LEGACY_SCHEMA.'.user')
            ->select(['user_id', 'centerID', 'status'])
            ->where('user_id', '>', 0)
            ->orderBy('user_id')
            ->get();

        foreach ($legacyUsers as $legacyUser) {
            $userId = (int) $legacyUser->user_id;
            $centerId = (int) $legacyUser->centerID;

            if ($userId <= 0 || $centerId <= 0) {
                continue;
            }

            $key = $userId.':'.$centerId;
            if (isset($seen[$key])) {
                continue;
            }

            $this->upsertCenterAccess($userId, $centerId, 1, $userId, now(), $userId, now());
            $seen[$key] = true;
        }
    }

    private function syncUsersFromLegacy(): void
    {
        $rows = DB::table(self::LEGACY_SCHEMA.'.user')
            ->select(['user_id', 'userRoleID', 'centerID', 'status'])
            ->where('user_id', '>', 0)
            ->orderBy('user_id')
            ->get();

        foreach ($rows as $row) {
            $userId = (int) $row->user_id;
            $roleId = $this->existingId('user_role_master', 'userRoleID', $row->userRoleID);
            $centerId = $this->existingId('center_master', 'centerID', $row->centerID);

            $updates = [
                'role_id' => $roleId,
                'status' => (int) $row->status === 1 ? 1 : 0,
            ];

            if ($centerId !== null) {
                $updates['main_center_id'] = $centerId;
                $this->upsertCenterAccess($userId, $centerId, 1, $userId, now(), $userId, now());
            }

            DB::table('users')->where('id', $userId)->update($updates);
        }

        $this->grantAllCentersToAdminUsers();
    }

    private function grantAllCentersToAdminUsers(): void
    {
        $adminRoleIds = DB::table('user_role_master')
            ->where(function ($query) {
                $query->where('ISDefault', 'Y')
                    ->orWhereRaw('LOWER(userRoleName) = ?', ['admin']);
            })
            ->pluck('userRoleID')
            ->map(fn ($id) => (int) $id)
            ->all();

        if ($adminRoleIds === []) {
            return;
        }

        $adminUserIds = DB::table('users')
            ->whereIn('role_id', $adminRoleIds)
            ->where('id', '>', 0)
            ->pluck('id')
            ->map(fn ($id) => (int) $id)
            ->all();

        $centerIds = DB::table('center_master')
            ->where('status', 1)
            ->pluck('centerID')
            ->map(fn ($id) => (int) $id)
            ->all();

        foreach ($adminUserIds as $userId) {
            foreach ($centerIds as $centerId) {
                $this->upsertCenterAccess($userId, $centerId, 1, $userId, now(), $userId, now());
            }

            $hasMainCenter = DB::table('users')->where('id', $userId)->whereNotNull('main_center_id')->exists();
            if (! $hasMainCenter && $centerIds !== []) {
                DB::table('users')->where('id', $userId)->update(['main_center_id' => $centerIds[0]]);
            }
        }
    }

    private function upsertCenterAccess(int $userId, int $centerId, int $status, mixed $createdUser, mixed $createdDateTime, mixed $modifiedUser, mixed $modifiedDateTime): void
    {
        if (! DB::table('users')->where('id', $userId)->exists()) {
            return;
        }

        if (! DB::table('center_master')->where('centerID', $centerId)->exists()) {
            return;
        }

        DB::table('user_center_access_details')->updateOrInsert(
            ['userID' => $userId, 'centerID' => $centerId],
            [
                'status' => $status === 1 ? 1 : 0,
                'createdUser' => $createdUser,
                'createdDateTime' => $this->dateValue($createdDateTime),
                'modifiedUser' => $modifiedUser,
                'modifiedDateTime' => $this->dateValue($modifiedDateTime),
            ],
        );
    }

    private function existingId(string $table, string $column, mixed $value): ?int
    {
        $id = (int) $value;

        if ($id <= 0 || ! Schema::hasTable($table)) {
            return null;
        }

        return DB::table($table)->where($column, $id)->exists() ? $id : null;
    }

    private function dateValue(mixed $value): mixed
    {
        if ($value === null) {
            return null;
        }

        $string = trim((string) $value);

        if ($string === '' || str_starts_with($string, '0000-00-00')) {
            return null;
        }

        return $string;
    }

    private function legacyTableExists(string $table): bool
    {
        return DB::table('information_schema.TABLES')
            ->where('TABLE_SCHEMA', self::LEGACY_SCHEMA)
            ->where('TABLE_NAME', $table)
            ->exists();
    }
}
