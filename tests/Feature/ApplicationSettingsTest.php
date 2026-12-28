<?php

namespace Tests\Feature;

use App\Models\ApplicationSetting;
use App\Models\BloodGroupMaster;
use App\Models\EmpContactDetail;
use App\Models\EmpMaster;
use App\Models\Role;
use App\Models\User;
use App\Services\AI\BackupService;
use App\Services\AppSettings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class ApplicationSettingsTest extends TestCase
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
            'email' => 'settingsadmin@demo.com',
            'user_name' => 'settingsadmin',
            'password' => Hash::make('admin@123'),
            'status' => 1,
            'role_id' => $role->userRoleID,
        ]);
    }

    /** A signed-in user on a non-default role: no application-settings grant. */
    private function nonAdminUser(): User
    {
        $role = Role::create([
            'userRoleName' => 'Front Desk',
            'ISDefault' => 'N',
            'status' => 1,
            'createdUser' => 1,
            'createdDateTime' => now(),
            'modifiedUser' => null,
            'modifiedDateTime' => null,
        ]);

        return User::factory()->create([
            'name' => 'Front Desk',
            'email' => 'settingsfrontdesk@demo.com',
            'user_name' => 'settingsfrontdesk',
            'password' => Hash::make('admin@123'),
            'status' => 1,
            'role_id' => $role->userRoleID,
        ]);
    }

    private function login(User $user): void
    {
        $this->postJson('/api/auth/login', [
            'login' => $user->email,
            'password' => 'admin@123',
        ])->assertOk();
    }

    public function test_application_settings_requires_authentication(): void
    {
        $this->getJson('/api/application-settings')->assertStatus(401);
        $this->putJson('/api/application-settings', [])->assertStatus(401);
    }

    public function test_non_admin_is_rejected(): void
    {
        $this->login($this->nonAdminUser());

        $this->getJson('/api/application-settings')->assertStatus(403);

        $this->putJson('/api/application-settings', [
            'empInitialCode' => 'HACK',
            'version' => 1,
        ])->assertStatus(403);
    }

    public function test_admin_reads_the_default_settings(): void
    {
        $this->login($this->adminUser());

        $settings = $this->getJson('/api/application-settings')->assertOk()->json('settings');

        $this->assertSame('CIMH', $settings['empInitialCode']);
        $this->assertNull($settings['backupFolderPath']);
        $this->assertSame(1, $settings['version']);
    }

    public function test_admin_updates_both_settings(): void
    {
        $admin = $this->adminUser();
        $this->login($admin);

        $folder = $this->writableFolder();

        $this->putJson('/api/application-settings', [
            'empInitialCode' => 'cimh',
            'backupFolderPath' => $folder,
            'version' => 1,
        ])->assertOk();

        $this->assertDatabaseHas('application_settings', [
            // Stored upper-cased so generated codes are always upper case.
            'empInitialCode' => 'CIMH',
            'backupFolderPath' => $folder,
        ]);

        // The optimistic-lock version advanced and the change is audited.
        $this->assertSame(2, ApplicationSetting::query()->first()->version);
        $this->assertDatabaseHas('activity_logs', [
            'module' => 'APPLICATION_SETTINGS',
            'action' => 'UPDATE',
        ]);
    }

    public function test_settings_validation_rejects_a_bad_prefix(): void
    {
        $this->login($this->adminUser());

        $this->putJson('/api/application-settings', ['empInitialCode' => 'has space', 'version' => 1])
            ->assertStatus(422)
            ->assertJsonValidationErrors('empInitialCode');

        $this->putJson('/api/application-settings', ['empInitialCode' => 'bad-dash', 'version' => 1])
            ->assertStatus(422)
            ->assertJsonValidationErrors('empInitialCode');

        $this->putJson('/api/application-settings', ['empInitialCode' => str_repeat('A', 11), 'version' => 1])
            ->assertStatus(422)
            ->assertJsonValidationErrors('empInitialCode');

        $this->putJson('/api/application-settings', ['version' => 1])
            ->assertStatus(422)
            ->assertJsonValidationErrors('empInitialCode');
    }

    /**
     * The backup folder is a server filesystem destination, so anything that is
     * not a plain writable absolute directory has to be refused.
     */
    public function test_settings_validation_rejects_an_unsafe_backup_folder(): void
    {
        $this->login($this->adminUser());

        $file = $this->writableFolder().'/not-a-folder.txt';
        File::put($file, 'x');

        $unsafe = [
            'relative/path' => 'must be absolute',
            '/var/../etc/passwd' => 'traversal',
            'php://filter/resource=backup' => 'stream wrapper',
            'phar://backup.zip' => 'phar wrapper',
            $file => 'a file, not a folder',
            "C:\\backups\0evil" => 'null byte',
        ];

        foreach ($unsafe as $path => $label) {
            $this->putJson('/api/application-settings', [
                'empInitialCode' => 'CIMH',
                'backupFolderPath' => $path,
                'version' => 1,
            ])->assertJsonValidationErrors('backupFolderPath');
        }

        // None of the rejected attempts persisted anything: the validation runs
        // before the settings row is ever read or written, so the column stays
        // unset (and no row is created at all if the settings were never opened).
        $this->assertNull(ApplicationSetting::query()->value('backupFolderPath'));
    }

    public function test_settings_update_conflicts_on_a_stale_version(): void
    {
        $this->login($this->adminUser());

        // A real change is required to reach the version check: the updater
        // short-circuits on "nothing to save" before comparing versions.
        $this->putJson('/api/application-settings', ['empInitialCode' => 'ZZZZ', 'version' => 999])
            ->assertStatus(409);

        $this->assertDatabaseMissing('application_settings', ['empInitialCode' => 'ZZZZ']);
    }

    public function test_employee_code_is_generated_from_the_configured_prefix(): void
    {
        $this->login($this->adminUser());

        $this->putJson('/api/application-settings', [
            'empInitialCode' => 'CIMH',
            'backupFolderPath' => null,
            'version' => 1,
        ])->assertOk();

        $settings = app(AppSettings::class);

        // Exactly the documented shape: prefix + zero-padded id.
        $this->assertSame('CIMH0000003', $settings->employeeCode(3));
        $this->assertSame('CIMH0000042', $settings->employeeCode(42));
        $this->assertSame('CIMH1234567', $settings->employeeCode(1234567));
    }

    public function test_backup_service_writes_into_the_configured_folder(): void
    {
        $admin = $this->adminUser();
        $folder = $this->writableFolder();

        $this->login($admin);

        $this->putJson('/api/application-settings', [
            'empInitialCode' => 'CIMH',
            'backupFolderPath' => $folder,
            'version' => 1,
        ])->assertOk();

        $download = app(BackupService::class)->create($admin);

        // An empty disk marks the record as holding an absolute path.
        $this->assertSame('', $download->disk);
        $this->assertStringStartsWith($folder, $download->path);
        $this->assertFileExists($download->path);
    }

    public function test_backup_service_falls_back_to_the_private_disk_when_unset(): void
    {
        $admin = $this->adminUser();

        $download = app(BackupService::class)->create($admin);

        $this->assertSame('local', $download->disk);
        $this->assertStringStartsWith('ai-backups/'.$admin->id.'/', $download->path);
    }

    /**
     * End-to-end through the real endpoint: the stored code is always
     * prefix + zero-padded empID, a client-supplied empCode is ignored on create,
     * and an empCode sent on update cannot change it.
     */
    public function test_employee_code_is_generated_on_create_and_cannot_be_overwritten(): void
    {
        $this->login($this->adminUser());

        $bloodGroup = BloodGroupMaster::create([
            'bloodGroupName' => 'B+',
            'status' => 1,
            'createdUser' => 1,
            'createdDateTime' => now(),
            'modifiedUser' => null,
            'modifiedDateTime' => null,
        ]);

        $payload = [
            'empFirstName' => 'Generated',
            'empLastName' => 'Code',
            'empFatherName' => 'Father',
            'gender' => 1,
            'marritalStatus' => 1,
            'dateOfBirth' => '1990-01-01',
            'bloodGroup' => $bloodGroup->bloodGroupID,
            'residentType' => 1,
            // These four are `present` + nullable on the API.
            'contracts' => null,
            'education' => null,
            'docs' => null,
            'family' => null,
        ];

        $created = $this->postJson('/api/salary-emp-details', array_merge($payload, [
            // A client value that must be ignored entirely.
            'empCode' => 'HACKED01',
        ]))->assertStatus(201)->json('employee');

        $expected = 'CIMH'.str_pad((string) $created['empID'], 7, '0', STR_PAD_LEFT);

        $this->assertSame($expected, $created['empCode']);
        $this->assertNotSame('HACKED01', $created['empCode']);

        // No temporary placeholder survives the insert.
        $this->assertStringStartsNotWith('TMP', $created['empCode']);
        $this->assertDatabaseHas('emp_master', [
            'empID' => $created['empID'],
            'empCode' => $expected,
        ]);

        // An empCode sent on update cannot change it.
        $this->putJson('/api/salary-emp-details/'.$created['empID'], array_merge($payload, [
            'empCode' => 'HACKED02',
            'empFirstName' => 'Renamed',
            'version' => $created['version'],
        ]))->assertOk();

        $show = $this->getJson('/api/salary-emp-details/'.$created['empID'])->assertOk()->json('employee');

        $this->assertSame($expected, $show['empCode']);
        $this->assertSame('Renamed', $show['empFirstName']);
    }

    public function test_admin_toggles_the_wrap_table_text_preference(): void
    {
        $this->login($this->adminUser());

        // Compact single-line rows are the default, so existing tables are
        // unchanged until an administrator opts in.
        $this->getJson('/api/application-settings')
            ->assertOk()
            ->assertJsonPath('settings.wrapTableText', false);

        $this->putJson('/api/application-settings', [
            'empInitialCode' => 'CIMH',
            'wrapTableText' => true,
            'version' => 1,
        ])->assertOk()
            ->assertJsonPath('settings.wrapTableText', true);

        $this->assertDatabaseHas('application_settings', ['wrapTableText' => true]);
        $this->assertTrue(app(AppSettings::class)->wrapTableText());

        // A client that does not know about the setting (omits it) must not reset
        // it - the flag only changes when it is actually sent.
        $this->putJson('/api/application-settings', [
            'empInitialCode' => 'CIMH',
            'version' => 2,
        ])->assertOk();

        $this->assertTrue(app(AppSettings::class)->wrapTableText());
    }

    public function test_wrap_table_text_rejects_a_non_boolean_value(): void
    {
        $this->login($this->adminUser());

        $this->putJson('/api/application-settings', [
            'empInitialCode' => 'CIMH',
            'wrapTableText' => 'yes',
            'version' => 1,
        ])->assertStatus(422)->assertJsonValidationErrors('wrapTableText');
    }

    /**
     * The preference drives every native table, so non-admin users must also
     * receive it - but without access to the settings endpoint itself.
     */
    public function test_every_authenticated_user_receives_the_wrap_table_text_ui_setting(): void
    {
        $this->login($this->adminUser());

        $this->putJson('/api/application-settings', [
            'empInitialCode' => 'CIMH',
            'wrapTableText' => true,
            'version' => 1,
        ])->assertOk();

        $this->postJson('/api/auth/logout')->assertOk();

        $this->login($this->nonAdminUser());

        $this->getJson('/api/auth/me')
            ->assertOk()
            ->assertJsonPath('uiSettings.wrapTableText', true);
    }

    public function test_employee_name_detail_defaults_to_code_and_accepts_one_selection(): void
    {
        $this->login($this->adminUser());

        $this->getJson('/api/application-settings')
            ->assertOk()
            ->assertJsonPath('settings.empNameDetail', 'code');

        $this->getJson('/api/auth/me')
            ->assertOk()
            ->assertJsonPath('uiSettings.employeeNameDetail', 'code');

        $this->putJson('/api/application-settings', [
            'empInitialCode' => 'CIMH',
            'empNameDetail' => 'email',
            'version' => 1,
        ])->assertOk()
            ->assertJsonPath('settings.empNameDetail', 'email');

        $this->getJson('/api/auth/me')
            ->assertOk()
            ->assertJsonPath('uiSettings.employeeNameDetail', 'email');

        $this->putJson('/api/application-settings', [
            'empInitialCode' => 'CIMH',
            'empNameDetail' => 'mobile',
            'version' => 2,
        ])->assertOk()
            ->assertJsonPath('settings.empNameDetail', 'mobile');

        // "None" shows nothing under the employee name.
        $this->putJson('/api/application-settings', [
            'empInitialCode' => 'CIMH',
            'empNameDetail' => 'none',
            'version' => 3,
        ])->assertOk()
            ->assertJsonPath('settings.empNameDetail', 'none');
    }

    public function test_employee_name_detail_rejects_invalid_values(): void
    {
        $this->login($this->adminUser());

        $this->putJson('/api/application-settings', [
            'empInitialCode' => 'CIMH',
            'empNameDetail' => 'all',
            'version' => 1,
        ])->assertStatus(422)->assertJsonValidationErrors('empNameDetail');

        $this->putJson('/api/application-settings', [
            'empInitialCode' => 'CIMH',
            'empNameDetail' => ['code', 'email'],
            'version' => 1,
        ])->assertStatus(422)->assertJsonValidationErrors('empNameDetail');
    }

    public function test_employee_list_includes_contact_details_for_name_sublines(): void
    {
        $this->login($this->adminUser());

        $employee = EmpMaster::create([
            'empCode' => 'CIMH0000123',
            'empFirstName' => 'Anita',
            'empLastName' => 'Rao',
            'empFatherName' => 'Ramesh',
            'gender' => 2,
            'marritalStatus' => 1,
            'dateOfBirth' => '1991-04-05',
            'bloodGroup' => 1,
            'residentType' => 1,
            'agencyemp' => 0,
            'status' => 1,
            'createdUser' => 1,
            'createdDateTime' => now(),
            'modifiedUser' => 1,
            'modifiedDateTime' => now(),
        ]);

        EmpContactDetail::create([
            'empID' => $employee->empID,
            'emailID1' => 'anita.rao@hospital.com',
            'mobNo1' => 9876543210,
            'status' => 1,
            'createdUser' => 1,
            'createdDateTime' => now(),
        ]);

        $response = $this->getJson('/api/salary-emp-details')->assertOk()->json();
        $row = collect($response['data'])->firstWhere('empID', $employee->empID);

        $this->assertNotNull($row);
        $this->assertSame('anita.rao@hospital.com', $row['contact_details'][0]['emailID1']);
        $this->assertSame(9876543210, $row['contact_details'][0]['mobNo1']);
    }

    private function writableFolder(): string
    {
        $path = storage_path('app/testing-backup-folder-'.uniqid());
        File::ensureDirectoryExists($path, 0755, true);

        return $path;
    }
}
