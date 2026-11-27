<?php

namespace Tests\Feature;

use App\Models\CompanyMaster;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class CompanyMasterTest extends TestCase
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
            'email' => 'companyadmin@demo.com',
            'user_name' => 'companyadmin',
            'password' => Hash::make('admin@123'),
            'status' => 1,
            'role_id' => $role->userRoleID,
        ]);
    }

    private function restrictedUser(): User
    {
        return User::factory()->create([
            'name' => 'Restricted',
            'email' => 'companyrestricted@demo.com',
            'user_name' => 'restricted',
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

    private function companyPayload(string $name = 'Sunrise Pharma Pvt Ltd'): array
    {
        return [
            'companyFullName' => $name,
            'companyShortName' => 'Sunrise',
            'companyAddress' => '12, Marine Drive',
            'city' => 'Mumbai',
            'companyPhone1' => '022-12345678',
            'companyPhone2' => '+91 98765 43210',
            'companyEmail1' => 'info@sunrisepharma.com',
            'companyEmail2' => 'accounts@sunrisepharma.com',
            'comRegNo' => 'U74990MH2000PTC',
            'coacname' => 'Sunrise Pharma',
            'coacno' => '12345678901',
            'cobank' => 'State Bank of India',
            'cobranch' => 'Andheri West',
            'coifsc' => 'SBIN0001234',
            'codirector' => 'Rajesh Kumar',
            'codesig' => 'Managing Director',
            'note' => 'Primary distribution company',
            'image' => '',
            'qrbank' => 'sunrise@upi',
            'status' => 1,
        ];
    }

    public function test_companies_require_authentication(): void
    {
        $this->getJson('/api/companies')->assertStatus(401);
        $this->postJson('/api/companies', $this->companyPayload())->assertStatus(401);
    }

    public function test_audit_fields_default_to_admin_when_no_user_is_logged_in(): void
    {
        $admin = $this->adminUser();

        $company = CompanyMaster::create($this->companyPayload());

        $this->assertSame($admin->id, (int) $company->createdUser);
        $this->assertSame($admin->id, (int) $company->modifiedUser);
        $this->assertNotNull($company->createdDateTime);
        $this->assertNotNull($company->modifiedDateTime);

        $company->update(['city' => 'Delhi']);

        $this->assertSame($admin->id, (int) $company->fresh()->createdUser);
        $this->assertSame($admin->id, (int) $company->fresh()->modifiedUser);
    }

    public function test_store_stamps_the_logged_in_user(): void
    {
        $admin = $this->adminUser();
        $this->login($admin);

        $this->postJson('/api/companies', $this->companyPayload())
            ->assertStatus(201)
            ->assertJsonPath('company.createdUser', $admin->id)
            ->assertJsonPath('company.modifiedUser', $admin->id);
    }

    public function test_full_crud_lifecycle_for_admin(): void
    {
        $admin = $this->adminUser();
        $this->login($admin);

        $list = $this->getJson('/api/companies')
            ->assertOk()
            ->assertJsonStructure(['data', 'meta' => ['mode', 'total', 'has_more', 'next_cursor', 'query_id']])
            ->json();

        $this->assertSame('local', $list['meta']['mode']);

        $create = $this->postJson('/api/companies', $this->companyPayload())
            ->assertStatus(201)
            ->assertJsonPath('company.companyFullName', 'Sunrise Pharma Pvt Ltd')
            ->assertJsonPath('company.companyShortName', 'Sunrise')
            ->assertJsonPath('company.city', 'Mumbai')
            ->assertJsonPath('company.status', 1)
            ->assertJsonPath('company.coifsc', 'SBIN0001234')
            ->assertJsonPath('company.createdUser', $admin->id)
            ->assertJsonPath('company.modifiedUser', $admin->id)
            ->json('company');

        $this->assertSame(1, $create['version']);

        $listRow = collect($this->getJson('/api/companies')->assertOk()->json('data'))
            ->firstWhere('companyID', $create['companyID']);
        $this->assertSame($admin->user_name, $listRow['modified_by']['user_name'] ?? null);

        $this->assertDatabaseHas('company_master', [
            'companyID' => $create['companyID'],
            'companyFullName' => 'Sunrise Pharma Pvt Ltd',
            'city' => 'Mumbai',
            'status' => 1,
            'version' => 1,
        ]);

        $dupe = $this->postJson('/api/companies', $this->companyPayload())
            ->assertStatus(422)
            ->json();

        $this->assertArrayHasKey('companyFullName', $dupe['errors']);

        $this->getJson('/api/companies/'.$create['companyID'])->assertOk();

        $update = $this->putJson('/api/companies/'.$create['companyID'], [
            ...$this->companyPayload('Sunrise Pharma Pvt Ltd'),
            'city' => 'Delhi',
            'version' => $create['version'],
        ])->assertOk()
            ->assertJsonPath('company.city', 'Delhi')
            ->assertJsonPath('company.companyFullName', 'Sunrise Pharma Pvt Ltd')
            ->assertJsonPath('company.version', 2)
            ->json('company');

        $this->assertSame(2, $update['version']);

        $stale = $this->putJson('/api/companies/'.$create['companyID'], [
            ...$this->companyPayload(),
            'city' => 'Should Not Save',
            'version' => $create['version'],
        ])->assertStatus(409)
            ->assertJsonPath('company.city', 'Delhi');

        $this->assertNotNull($stale['company']);

        $this->deleteJson('/api/companies/'.$create['companyID'])->assertOk();

        $this->assertDatabaseHas('company_master', [
            'companyID' => $create['companyID'],
            'status' => CompanyMaster::STATUS_INACTIVE,
        ]);

        $this->assertDatabaseHas('activity_logs', [
            'module' => 'COMPANY_MASTER',
            'action' => 'CREATE',
            'entity_id' => $create['companyID'],
        ]);
        $this->assertDatabaseHas('activity_logs', [
            'module' => 'COMPANY_MASTER',
            'action' => 'UPDATE',
            'entity_id' => $create['companyID'],
        ]);
        $this->assertDatabaseHas('activity_logs', [
            'module' => 'COMPANY_MASTER',
            'action' => 'DELETE',
            'entity_id' => $create['companyID'],
        ]);
    }

    public function test_invalid_payload_is_rejected(): void
    {
        $admin = $this->adminUser();
        $this->login($admin);

        $missing = $this->postJson('/api/companies', [
            'companyShortName' => 'Sunrise',
        ])->assertStatus(422)->json();

        foreach (['companyFullName', 'companyAddress', 'city', 'companyPhone1', 'companyEmail1', 'comRegNo'] as $field) {
            $this->assertArrayHasKey($field, $missing['errors']);
        }

        $badEmail = $this->postJson('/api/companies', [
            ...$this->companyPayload(),
            'companyEmail1' => 'not-an-email',
        ])->assertStatus(422)->json();

        $this->assertArrayHasKey('companyEmail1', $badEmail['errors']);

        $badPhone = $this->postJson('/api/companies', [
            ...$this->companyPayload(),
            'companyPhone1' => 'abc',
        ])->assertStatus(422)->json();

        $this->assertArrayHasKey('companyPhone1', $badPhone['errors']);
    }

    public function test_user_without_permission_is_rejected(): void
    {
        $restricted = $this->restrictedUser();
        $this->login($restricted);

        $this->getJson('/api/companies')->assertStatus(403);
        $this->postJson('/api/companies', $this->companyPayload())->assertStatus(403);
        $this->postJson('/api/companies/image', ['image' => UploadedFile::fake()->image('logo.png')])->assertStatus(403);
    }

    public function test_image_upload_stores_file_and_returns_public_path(): void
    {
        Storage::fake('public');

        $admin = $this->adminUser();
        $this->login($admin);

        $response = $this->postJson('/api/companies/image', [
            'image' => UploadedFile::fake()->image('logo.png', 10, 10),
        ])->assertStatus(201)
            ->json();

        $this->assertMatchesRegularExpression('#^/storage/company-images/[A-Za-z0-9/_-]+\.png$#', $response['image']);

        Storage::disk('public')->assertExists(str_replace('/storage/', '', $response['image']));
    }

    public function test_image_upload_rejects_non_image_files(): void
    {
        Storage::fake('public');

        $admin = $this->adminUser();
        $this->login($admin);

        $this->postJson('/api/companies/image', [
            'image' => UploadedFile::fake()->create('notes.txt', 10),
        ])->assertStatus(422);
    }

    public function test_update_preserves_existing_image_when_no_new_image_is_sent(): void
    {
        $admin = $this->adminUser();
        $this->login($admin);

        $create = $this->postJson('/api/companies', [
            ...$this->companyPayload(),
            'image' => '/storage/company-images/abc.png',
        ])->assertStatus(201)->json('company');

        $this->assertSame('/storage/company-images/abc.png', $create['image']);

        $updated = $this->putJson('/api/companies/'.$create['companyID'], [
            ...$this->companyPayload(),
            'city' => 'Pune',
            'version' => $create['version'],
        ])->assertOk()->json('company');

        $this->assertSame('Pune', $updated['city']);
        $this->assertSame('/storage/company-images/abc.png', $updated['image']);
    }
}
