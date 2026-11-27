<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\SupplierMaster;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class SupplierMasterTest extends TestCase
{
    use RefreshDatabase;

    private function adminUser(): User
    {
        $role = Role::create([
            'userRoleName' => 'Super Admin',
            'ISDefault' => 'Y',
            'status' => 1,
            'createdUser' => 1,
            'createdDateTime' => now(),
            'modifiedUser' => null,
            'modifiedDateTime' => null,
        ]);

        return User::factory()->create([
            'name' => 'Administrator',
            'email' => 'supplieradmin@demo.com',
            'user_name' => 'supplieradmin',
            'password' => Hash::make('admin@123'),
            'status' => 1,
            'role_id' => $role->userRoleID,
        ]);
    }

    private function restrictedUser(): User
    {
        return User::factory()->create([
            'name' => 'Restricted',
            'email' => 'supplierrestricted@demo.com',
            'user_name' => 'supplierrestricted',
            'password' => Hash::make('admin@123'),
            'status' => 1,
            'role_id' => null,
        ]);
    }

    private function login(User $user): void
    {
        $this->postJson('/api/auth/login', [
            'login' => $user->email,
            'password' => 'admin@123',
        ])->assertOk();
    }

    public function test_suppliers_require_authentication(): void
    {
        $this->getJson('/api/suppliers')->assertStatus(401);
        $this->postJson('/api/suppliers', ['SupplierName' => 'Sunrise Distributors'])->assertStatus(401);
    }

    public function test_audit_fields_default_to_admin_when_no_user_is_logged_in(): void
    {
        $admin = $this->adminUser();

        $supplier = SupplierMaster::create([
            'SupplierName' => 'Sunrise Distributors',
            'SupplierAddress' => '12 Harbour Road',
            'City' => 'Port Blair',
            'Pincode' => 744101,
            'ContactPersonName' => 'Ramesh Kumar',
            'ContactPersonDesignation' => 'Sales Manager',
            'ContactPersonPhone1' => '94342009301',
            'ContactPersonPhone2' => '03192233449',
            'ContactPersonEmail' => 'ramesh@sunrise.com',
        ]);

        $this->assertSame($admin->id, (int) $supplier->createdUser);
        $this->assertSame($admin->id, (int) $supplier->modifiedUser);
        $this->assertNotNull($supplier->createdDateTime);
        $this->assertNotNull($supplier->modifiedDateTime);

        $supplier->update(['SupplierName' => 'Sunrise Pharma']);

        $this->assertSame($admin->id, (int) $supplier->fresh()->createdUser);
        $this->assertSame($admin->id, (int) $supplier->fresh()->modifiedUser);
    }

    public function test_store_stamps_the_logged_in_user(): void
    {
        $admin = $this->adminUser();
        $this->login($admin);

        $supplier = [
            'SupplierName' => 'Sunrise Distributors',
            'SupplierAddress' => '12 Harbour Road',
            'City' => 'Port Blair',
            'Pincode' => 744101,
            'ContactPersonName' => 'Ramesh Kumar',
            'ContactPersonDesignation' => 'Sales Manager',
            'ContactPersonPhone1' => '94342009301',
            'ContactPersonPhone2' => '03192233449',
            'ContactPersonEmail' => 'ramesh@sunrise.com',
        ];

        $this->postJson('/api/suppliers', $supplier)
            ->assertStatus(201)
            ->assertJsonPath('supplier.SupplierName', 'Sunrise Distributors')
            ->assertJsonPath('supplier.createdUser', $admin->id)
            ->assertJsonPath('supplier.modifiedUser', $admin->id);
    }

    public function test_full_crud_lifecycle_for_admin(): void
    {
        $admin = $this->adminUser();
        $this->login($admin);

        $list = $this->getJson('/api/suppliers')
            ->assertOk()
            ->assertJsonStructure(['data', 'meta' => ['mode', 'total', 'has_more', 'next_cursor', 'query_id']])
            ->json();

        $this->assertSame('local', $list['meta']['mode']);

        $supplierPayload = [
            'SupplierName' => 'Sunrise Distributors',
            'SupplierAddress' => '12 Harbour Road',
            'City' => 'Port Blair',
            'Pincode' => 744101,
            'ContactPersonName' => 'Ramesh Kumar',
            'ContactPersonDesignation' => 'Sales Manager',
            'ContactPersonPhone1' => '94342009301',
            'ContactPersonPhone2' => '03192233449',
            'ContactPersonEmail' => 'ramesh@sunrise.com',
            'bankName' => 'State Bank of India',
            'branchname' => 'Andheri West',
            'accno' => '12345678901',
            'ifsccode' => 'SBIN0001234',
            'panno' => 'ABCDE1234F',
            'adharno' => '123456789012',
            'status' => 1,
        ];

        $create = $this->postJson('/api/suppliers', $supplierPayload)
            ->assertStatus(201)
            ->assertJsonPath('supplier.SupplierName', 'Sunrise Distributors')
            ->assertJsonPath('supplier.City', 'Port Blair')
            ->assertJsonPath('supplier.Pincode', 744101)
            ->assertJsonPath('supplier.bankName', 'State Bank of India')
            ->assertJsonPath('supplier.status', 1)
            ->assertJsonPath('supplier.createdUser', $admin->id)
            ->assertJsonPath('supplier.modifiedUser', $admin->id)
            ->json('supplier');

        $this->assertSame(1, $create['version']);

        $listRow = collect($this->getJson('/api/suppliers')->assertOk()->json('data'))
            ->firstWhere('SupplierID', $create['SupplierID']);
        $this->assertSame($admin->user_name, $listRow['modified_by']['user_name'] ?? null);

        $this->assertDatabaseHas('supplier_master', [
            'SupplierID' => $create['SupplierID'],
            'SupplierName' => 'Sunrise Distributors',
            'City' => 'Port Blair',
            'Pincode' => 744101,
            'ContactPersonEmail' => 'ramesh@sunrise.com',
            'bankName' => 'State Bank of India',
            'status' => 1,
            'version' => 1,
        ]);

        $dupe = $this->postJson('/api/suppliers', [...$supplierPayload, 'SupplierName' => 'Sunrise Distributors'])
            ->assertStatus(422)
            ->json();

        $this->assertArrayHasKey('SupplierName', $dupe['errors']);

        $badPincode = $this->postJson('/api/suppliers', [...$supplierPayload, 'SupplierName' => 'Second Distributor', 'Pincode' => 123])
            ->assertStatus(422)
            ->json();

        $this->assertArrayHasKey('Pincode', $badPincode['errors']);

        $badEmail = $this->postJson('/api/suppliers', [...$supplierPayload, 'SupplierName' => 'Third Distributor', 'ContactPersonEmail' => 'not-an-email'])
            ->assertStatus(422)
            ->json();

        $this->assertArrayHasKey('ContactPersonEmail', $badEmail['errors']);

        $this->getJson('/api/suppliers/'.$create['SupplierID'])->assertOk();

        $update = $this->putJson('/api/suppliers/'.$create['SupplierID'], [...$supplierPayload, 'SupplierName' => 'Sunrise Pharma', 'status' => 1, 'version' => $create['version']])
            ->assertOk()
            ->assertJsonPath('supplier.SupplierName', 'Sunrise Pharma')
            ->assertJsonPath('supplier.version', 2)
            ->json('supplier');

        $this->assertSame(2, $update['version']);

        $stale = $this->putJson('/api/suppliers/'.$create['SupplierID'], [...$supplierPayload, 'SupplierName' => 'Should Not Save', 'status' => 1, 'version' => $create['version']])
            ->assertStatus(409)
            ->assertJsonPath('supplier.SupplierName', 'Sunrise Pharma');

        $this->assertNotNull($stale['supplier']);

        $this->deleteJson('/api/suppliers/'.$create['SupplierID'])->assertOk();

        $this->assertDatabaseHas('supplier_master', [
            'SupplierID' => $create['SupplierID'],
            'status' => SupplierMaster::STATUS_INACTIVE,
        ]);

        $this->assertDatabaseHas('activity_logs', [
            'module' => 'SUPPLIER_MASTER',
            'action' => 'CREATE',
            'entity_id' => $create['SupplierID'],
        ]);
        $this->assertDatabaseHas('activity_logs', [
            'module' => 'SUPPLIER_MASTER',
            'action' => 'UPDATE',
            'entity_id' => $create['SupplierID'],
        ]);
        $this->assertDatabaseHas('activity_logs', [
            'module' => 'SUPPLIER_MASTER',
            'action' => 'DELETE',
            'entity_id' => $create['SupplierID'],
        ]);
    }

    public function test_only_name_address_and_city_are_mandatory(): void
    {
        $admin = $this->adminUser();
        $this->login($admin);

        $minimal = $this->postJson('/api/suppliers', [
            'SupplierName' => 'Minimal Supplier',
            'SupplierAddress' => '1 Test Lane',
            'City' => 'Chennai',
        ])->assertStatus(201)
            ->json('supplier');

        $this->assertSame('Minimal Supplier', $minimal['SupplierName']);
        $this->assertNull($minimal['Pincode']);
        $this->assertNull($minimal['bankName']);

        $this->assertDatabaseHas('supplier_master', [
            'SupplierID' => $minimal['SupplierID'],
            'SupplierName' => 'Minimal Supplier',
            'Pincode' => null,
            'bankName' => null,
        ]);

        $missingName = $this->postJson('/api/suppliers', [
            'SupplierAddress' => '1 Test Lane',
            'City' => 'Chennai',
        ])->assertStatus(422)
            ->json();

        $this->assertArrayHasKey('SupplierName', $missingName['errors']);
    }

    public function test_bank_fields_are_required_when_bank_name_is_provided(): void
    {
        $admin = $this->adminUser();
        $this->login($admin);

        $base = [
            'SupplierName' => 'Banked Supplier',
            'SupplierAddress' => '2 Test Lane',
            'City' => 'Kolkata',
        ];

        $missingBranch = $this->postJson('/api/suppliers', $base + ['bankName' => 'State Bank of India'])
            ->assertStatus(422)
            ->json();

        $this->assertArrayHasKey('branchname', $missingBranch['errors']);
        $this->assertArrayHasKey('accno', $missingBranch['errors']);
        $this->assertArrayHasKey('ifsccode', $missingBranch['errors']);

        $complete = $this->postJson('/api/suppliers', $base + [
            'bankName' => 'HDFC Bank',
            'branchname' => 'Salt Lake',
            'accno' => '50100012345678',
            'ifsccode' => 'HDFC0000001',
        ])->assertStatus(201)
            ->json('supplier');

        $this->assertSame('HDFC Bank', $complete['bankName']);
        $this->assertNull($complete['panno']);
        $this->assertNull($complete['adharno']);
    }

    public function test_user_without_permission_is_rejected(): void
    {
        $restricted = $this->restrictedUser();
        $this->login($restricted);

        $this->getJson('/api/suppliers')->assertStatus(403);
        $this->postJson('/api/suppliers', ['SupplierName' => 'Sunrise Distributors'])->assertStatus(403);
    }
}
