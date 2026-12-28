<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\User;
use App\Services\PermissionService;
use Database\Seeders\ChaitanyaMenuLayoutSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class ChaitanyaMenuLayoutSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_reparents_agency_master_and_disables_template_roots(): void
    {
        $this->insertMenuTree();

        $this->seed(ChaitanyaMenuLayoutSeeder::class);

        $this->assertDatabaseHas('menu_master', [
            'menuID' => 93,
            'menuName' => 'Agency Master',
            'parentMenuID' => 2,
            'indexNo' => 31,
            'status' => 1,
        ]);
        $this->assertDatabaseHas('menu_master', [
            'menuID' => 97,
            'menuName' => 'Payroll Master Files',
            'parentMenuID' => 101,
        ]);
        $this->assertDatabaseHas('menu_master', ['menuID' => 145, 'status' => 0]);
        $this->assertDatabaseHas('menu_master', ['menuID' => 212, 'status' => 0]);
        $this->assertDatabaseHas('menu_master', ['menuID' => 217, 'status' => 0]);
    }

    public function test_admin_sidebar_uses_canonical_order_and_shows_agency_master_under_masters(): void
    {
        $this->seed(RoleSeeder::class);
        $this->insertMenuTree();
        $this->seed(ChaitanyaMenuLayoutSeeder::class);

        $admin = User::factory()->create([
            'status' => 1,
            'role_id' => Role::query()->where('userRoleName', 'Admin')->firstOrFail()->userRoleID,
        ]);

        $payload = app(PermissionService::class)->forUser($admin);
        $menus = collect($payload['menus']);

        $this->assertSame([
            'Dashboard',
            'Masters',
            'Patient Management',
            'Office',
            'Salary',
            'Inventory Management',
            'Payroll',
            'Advances',
            'Salary Reports',
            'Patient Management Reports',
            'Backup Master',
        ], $menus->pluck('menuName')->all());

        $masters = $menus->firstWhere('menuName', 'Masters');
        $this->assertNotNull($masters);

        $agency = collect($masters['children'])->firstWhere('menuName', 'Agency Master');
        $this->assertNotNull($agency);
        $this->assertSame('agencymasterform', $agency['hrefAction']);

        $payroll = $menus->firstWhere('menuName', 'Payroll');
        $payrollMasters = collect($payroll['children'] ?? [])->firstWhere('menuName', 'Payroll Master Files');
        $this->assertNotNull($payrollMasters);
        $this->assertNotContains('Agency Master', array_column($payrollMasters['children'] ?? [], 'menuName'));
    }

    /**
     * Inserts the legacy layout defects: roots ordered by stale index numbers,
     * Agency Master under Payroll Master Files, and active demo roots.
     */
    private function insertMenuTree(): void
    {
        DB::table('menu_master')->insert([
            $this->menuRow(1, 'Dashboard', null, 99),
            $this->menuRow(2, 'Masters', null, 99),
            $this->menuRow(227, 'Patient Management', null, 99),
            $this->menuRow(74, 'Office', null, 99),
            $this->menuRow(4, 'Salary', null, 99),
            $this->menuRow(65, 'Inventory Management', null, 99),
            $this->menuRow(101, 'Payroll', null, 99),
            $this->menuRow(99, 'Advances', null, 99),
            $this->menuRow(59, 'Salary Reports', null, 99),
            $this->menuRow(100, 'Patient Management Reports', null, 99),
            $this->menuRow(84, 'Backup Master', null, 99),
            $this->menuRow(97, 'Payroll Master Files', 101, 1, 'payrollmasterfiles'),
            $this->menuRow(93, 'Agency Master', 97, 1, 'agencymasterform'),
            $this->menuRow(145, 'Pages', null, 1),
            $this->menuRow(155, 'UI Elements', null, 1),
            $this->menuRow(184, 'Forms & Tables', null, 1),
            $this->menuRow(209, 'Charts', null, 1),
            $this->menuRow(212, 'Office', null, 1),
            $this->menuRow(217, 'Center Master', 2, 1, 'centerMasterForm'),
            $this->menuRow(218, 'Others', null, 1),
            $this->menuRow(252, 'Messenger', null, 1),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function menuRow(int $menuId, string $menuName, ?int $parentMenuId, int $indexNo, string $hrefAction = ''): array
    {
        $timestamp = now();

        return [
            'menuID' => $menuId,
            'menuName' => $menuName,
            'parentMenuID' => $parentMenuId,
            'iconClass' => null,
            'hrefAction' => $hrefAction,
            'indexNo' => $indexNo,
            'status' => 1,
            'createdDateTime' => $timestamp,
            'modifiedDateTime' => $timestamp,
        ];
    }
}
