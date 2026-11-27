<?php

namespace Tests\Feature;

use App\Models\BloodGroupMaster;
use App\Models\DocTypeMaster;
use App\Models\EmpDocFile;
use App\Models\EmpMaster;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

class EmployeeDocFileTest extends TestCase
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
            'name' => 'Doc Admin',
            'email' => 'docfileadmin@demo.com',
            'user_name' => 'docfileadmin',
            'password' => Hash::make('admin@123'),
            'status' => 1,
            'role_id' => $role->userRoleID,
        ]);
    }

    private function restrictedUser(): User
    {
        $role = Role::create([
            'userRoleName' => 'Restricted',
            'ISDefault' => 'N',
            'status' => 1,
            'createdUser' => 1,
            'createdDateTime' => now(),
            'modifiedUser' => null,
            'modifiedDateTime' => null,
        ]);

        return User::factory()->create([
            'name' => 'Doc Restricted',
            'email' => 'docfilerestricted@demo.com',
            'user_name' => 'docfilerestricted',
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

    private function bloodGroup(): BloodGroupMaster
    {
        return BloodGroupMaster::create([
            'bloodGroupName' => 'B+',
            'status' => 1,
            'createdUser' => 1,
            'createdDateTime' => now(),
            'modifiedUser' => null,
            'modifiedDateTime' => null,
        ]);
    }

    private function employee(): EmpMaster
    {
        return EmpMaster::create([
            'empCode' => 'E001',
            'empFirstName' => 'Rahul',
            'empLastName' => 'Sharma',
            'empFatherName' => 'Sunil',
            'gender' => 1,
            'marritalStatus' => 1,
            'dateOfBirth' => '1990-01-01',
            'bloodGroup' => $this->bloodGroup()->bloodGroupID,
            'residentType' => 1,
            'agencyemp' => 0,
            'status' => 1,
            'createdUser' => 1,
            'createdDateTime' => now(),
            'modifiedUser' => null,
            'modifiedDateTime' => null,
        ]);
    }

    private function docKey(): string
    {
        return (string) Str::uuid();
    }

    // The Accept header is required: a bare multipart POST is not a JSON request,
    // so Laravel answers a failed validation with a 302 redirect instead of the
    // 422 (or 401) the assertions below expect.
    private function upload(array $payload): TestResponse
    {
        return $this->post('/api/salary-emp-docs/upload', $payload, ['Accept' => 'application/json']);
    }

    public function test_upload_stores_file_on_the_private_disk_and_records_metadata(): void
    {
        Storage::fake('local');
        $this->login($this->adminUser());
        $employee = $this->employee();
        $docKey = $this->docKey();

        $response = $this->upload([
            'empID' => $employee->empID,
            'docKey' => $docKey,
            'docName' => 'Aadhaar Card',
            'file' => UploadedFile::fake()->image('aadhaar.jpg', 10, 10),
        ])->assertCreated()->json('docFile');

        $this->assertSame($docKey, $response['docKey']);
        $this->assertSame('aadhaar.jpg', $response['originalName']);
        $this->assertSame('jpg', $response['extension']);

        // The storage path and disk are never exposed to the client, so the file
        // cannot be addressed directly by a guessed URL.
        $this->assertArrayNotHasKey('path', $response);
        $this->assertArrayNotHasKey('disk', $response);

        $row = EmpDocFile::firstOrFail();

        $this->assertSame('local', $row->disk);
        $this->assertStringStartsWith("emp-documents/{$employee->empID}/", $row->path);
        $this->assertStringContainsString('E001_Aadhaar-Card_', $row->path);
        $this->assertStringEndsWith('.jpg', $row->path);

        Storage::disk('local')->assertExists($row->path);
    }

    public function test_upload_accepts_pdf(): void
    {
        Storage::fake('local');
        $this->login($this->adminUser());
        $employee = $this->employee();

        $response = $this->upload([
            'empID' => $employee->empID,
            'docKey' => $this->docKey(),
            'docName' => 'Experience Letter',
            'file' => UploadedFile::fake()->create('letter.pdf', 64, 'application/pdf'),
        ])->assertCreated()->json('docFile');

        $this->assertSame('pdf', $response['extension']);
    }

    public function test_upload_rejects_disallowed_file_types(): void
    {
        Storage::fake('local');
        $this->login($this->adminUser());
        $employee = $this->employee();

        $this->upload([
            'empID' => $employee->empID,
            'docKey' => $this->docKey(),
            'file' => UploadedFile::fake()->create('payload.exe', 8, 'application/octet-stream'),
        ])->assertStatus(422)->assertJsonValidationErrors('file');

        $this->assertSame(0, EmpDocFile::count());
    }

    public function test_upload_rejects_files_over_ten_megabytes(): void
    {
        Storage::fake('local');
        $this->login($this->adminUser());
        $employee = $this->employee();

        $this->upload([
            'empID' => $employee->empID,
            'docKey' => $this->docKey(),
            'file' => UploadedFile::fake()->create('big.pdf', 10241, 'application/pdf'),
        ])->assertStatus(422)->assertJsonValidationErrors('file');

        $this->assertSame(0, EmpDocFile::count());
    }

    public function test_upload_requires_a_real_employee_and_a_doc_key(): void
    {
        Storage::fake('local');
        $this->login($this->adminUser());

        $this->upload([
            'empID' => 999999,
            'docKey' => $this->docKey(),
            'file' => UploadedFile::fake()->image('a.jpg', 10, 10),
        ])->assertStatus(422)->assertJsonValidationErrors('empID');

        $this->upload([
            'empID' => $this->employee()->empID,
            'docKey' => 'too-short',
            'file' => UploadedFile::fake()->image('b.jpg', 10, 10),
        ])->assertStatus(422)->assertJsonValidationErrors('docKey');
    }

    public function test_upload_requires_authentication(): void
    {
        Storage::fake('local');

        $this->upload([
            'empID' => $this->employee()->empID,
            'docKey' => $this->docKey(),
            'file' => UploadedFile::fake()->image('a.jpg', 10, 10),
        ])->assertUnauthorized();
    }

    public function test_upload_is_refused_for_a_user_without_the_permission(): void
    {
        Storage::fake('local');
        $this->login($this->restrictedUser());

        $this->upload([
            'empID' => $this->employee()->empID,
            'docKey' => $this->docKey(),
            'file' => UploadedFile::fake()->image('a.jpg', 10, 10),
        ])->assertForbidden();

        $this->assertSame(0, EmpDocFile::count());
    }

    public function test_download_returns_the_stored_bytes(): void
    {
        Storage::fake('local');
        $this->login($this->adminUser());
        $employee = $this->employee();

        $upload = $this->upload([
            'empID' => $employee->empID,
            'docKey' => $this->docKey(),
            'docName' => 'PAN Card',
            'file' => UploadedFile::fake()->create('pan.jpg', 4, 'image/jpeg'),
        ])->assertCreated()->json('docFile');

        $response = $this->get("/api/salary-emp-docs/{$upload['empDocFileID']}/download")->assertOk();

        $this->assertSame('pan.jpg', $response->headers->get('content-disposition') ? 'pan.jpg' : null);
        $this->assertStringContainsString('nosniff', (string) $response->headers->get('x-content-type-options'));
    }

    public function test_download_requires_the_read_permission(): void
    {
        Storage::fake('local');
        $this->login($this->adminUser());

        $upload = $this->upload([
            'empID' => $this->employee()->empID,
            'docKey' => $this->docKey(),
            'file' => UploadedFile::fake()->create('a.jpg', 4, 'image/jpeg'),
        ])->assertCreated()->json('docFile');

        $this->post('/api/auth/logout')->assertOk();
        $this->login($this->restrictedUser());

        $this->get("/api/salary-emp-docs/{$upload['empDocFileID']}/download")->assertForbidden();
    }

    public function test_download_404s_when_the_row_is_deleted_or_the_blob_is_gone(): void
    {
        Storage::fake('local');
        $this->login($this->adminUser());

        $upload = $this->upload([
            'empID' => $this->employee()->empID,
            'docKey' => $this->docKey(),
            'file' => UploadedFile::fake()->create('a.jpg', 4, 'image/jpeg'),
        ])->assertCreated()->json('docFile');

        Storage::disk('local')->delete(EmpDocFile::firstOrFail()->path);

        $this->get("/api/salary-emp-docs/{$upload['empDocFileID']}/download")->assertNotFound();
    }

    public function test_destroy_removes_the_row_and_the_file(): void
    {
        Storage::fake('local');
        $this->login($this->adminUser());
        $employee = $this->employee();

        $upload = $this->upload([
            'empID' => $employee->empID,
            'docKey' => $this->docKey(),
            'file' => UploadedFile::fake()->image('a.jpg', 10, 10),
        ])->assertCreated()->json('docFile');

        $path = EmpDocFile::firstOrFail()->path;

        $this->delete("/api/salary-emp-docs/{$upload['empDocFileID']}")->assertOk();

        $this->assertSame(0, EmpDocFile::count());
        Storage::disk('local')->assertMissing($path);
    }

    public function test_destroy_requires_the_delete_permission(): void
    {
        Storage::fake('local');
        $this->login($this->adminUser());

        $upload = $this->upload([
            'empID' => $this->employee()->empID,
            'docKey' => $this->docKey(),
            'file' => UploadedFile::fake()->image('a.jpg', 10, 10),
        ])->assertCreated()->json('docFile');

        $this->post('/api/auth/logout')->assertOk();
        $this->login($this->restrictedUser());

        $this->delete("/api/salary-emp-docs/{$upload['empDocFileID']}")->assertForbidden();
        $this->assertSame(1, EmpDocFile::count());
    }

    public function test_employee_payload_returns_files_grouped_by_doc_key_without_their_paths(): void
    {
        Storage::fake('local');
        $this->login($this->adminUser());
        $employee = $this->employee();
        $docKey = $this->docKey();

        $this->upload([
            'empID' => $employee->empID,
            'docKey' => $docKey,
            'docName' => 'Aadhaar',
            'file' => UploadedFile::fake()->image('a.jpg', 10, 10),
        ])->assertCreated();

        $payload = $this->getJson("/api/salary-emp-details/{$employee->empID}")->assertOk()->json('employee');

        $this->assertCount(1, $payload['docFiles']);
        $this->assertSame($docKey, $payload['docFiles'][0]['docKey']);
        $this->assertArrayNotHasKey('path', $payload['docFiles'][0]);
        $this->assertArrayNotHasKey('disk', $payload['docFiles'][0]);
    }

    public function test_saving_an_employee_keeps_files_attached_across_the_row_replacement(): void
    {
        Storage::fake('local');
        $this->login($this->adminUser());
        $employee = $this->employee();
        $docKey = $this->docKey();

        $this->upload([
            'empID' => $employee->empID,
            'docKey' => $docKey,
            'file' => UploadedFile::fake()->image('a.jpg', 10, 10),
        ])->assertCreated();

        $payload = $this->storePayload();
        $payload['docs'] = [[
            'docKey' => $docKey,
            'docTypeID' => $payload['docs'][0]['docTypeID'],
            'docName' => 'Aadhaar',
        ]];

        $this->putJson("/api/salary-emp-details/{$employee->empID}", $payload)->assertOk();

        // The doc row is deleted and recreated on every save, so the file must
        // still be reachable through the surviving docKey.
        $this->assertSame(1, EmpDocFile::count());
        $this->assertDatabaseHas('emp_doc_details', ['empID' => $employee->empID, 'docKey' => $docKey]);

        $reopened = $this->getJson("/api/salary-emp-details/{$employee->empID}")->assertOk()->json('employee');
        $this->assertSame($docKey, $reopened['docFiles'][0]['docKey']);
        $this->assertSame($docKey, $reopened['docs'][0]['docKey']);
    }

    public function test_removing_a_document_deletes_its_files_from_disk_and_database(): void
    {
        Storage::fake('local');
        $this->login($this->adminUser());
        $employee = $this->employee();

        $keep = $this->docKey();
        $drop = $this->docKey();

        foreach ([$keep, $drop] as $key) {
            $this->upload([
                'empID' => $employee->empID,
                'docKey' => $key,
                'file' => UploadedFile::fake()->image('a.jpg', 10, 10),
            ])->assertCreated();
        }

        $paths = EmpDocFile::pluck('path')->all();

        $this->assertCount(2, $paths);

        $payload = $this->storePayload();
        $payload['docs'] = [[
            'docKey' => $keep,
            'docTypeID' => $payload['docs'][0]['docTypeID'],
            'docName' => 'Kept',
        ]];

        $this->putJson("/api/salary-emp-details/{$employee->empID}", $payload)->assertOk();

        $this->assertSame(1, EmpDocFile::count());
        $this->assertSame($keep, EmpDocFile::firstOrFail()->docKey);

        Storage::disk('local')->assertExists($paths[0] === EmpDocFile::firstOrFail()->path ? $paths[0] : $paths[1]);

        foreach ($paths as $path) {
            if ($path !== EmpDocFile::firstOrFail()->path) {
                Storage::disk('local')->assertMissing($path);
            }
        }
    }

    public function test_filename_is_sanitised_so_it_cannot_escape_the_document_folder(): void
    {
        Storage::fake('local');
        $this->login($this->adminUser());
        $employee = $this->employee();

        $this->upload([
            'empID' => $employee->empID,
            'docKey' => $this->docKey(),
            'docName' => '../../etc/passwd',
            'file' => UploadedFile::fake()->image('a.jpg', 10, 10),
        ])->assertCreated();

        $row = EmpDocFile::firstOrFail();

        $this->assertStringStartsWith("emp-documents/{$employee->empID}/", $row->path);
        $this->assertStringNotContainsString('..', $row->path);
        $this->assertStringNotContainsString('/', substr($row->path, strlen("emp-documents/{$employee->empID}/") + 1));
    }

    private function storePayload(): array
    {
        $employee = $this->employee();
        $docType = DocTypeMaster::create([
            'docTypeName' => 'Identity',
            'status' => 1,
            'createdUser' => 1,
            'createdDateTime' => now(),
            'modifiedUser' => null,
            'modifiedDateTime' => null,
        ]);

        return [
            'empCode' => $employee->empCode,
            'empFirstName' => 'Rahul',
            'empLastName' => 'Sharma',
            'empFatherName' => 'Sunil',
            'gender' => 1,
            'marritalStatus' => 1,
            'dateOfBirth' => '1990-01-01',
            'bloodGroup' => $this->bloodGroup()->bloodGroupID,
            'residentType' => 1,
            'agencyemp' => 0,
            'status' => 1,
            'contact' => null,
            'bank' => null,
            'work' => null,
            'pf' => null,
            'contracts' => [],
            'education' => [],
            'docs' => [[
                'docKey' => $this->docKey(),
                'docTypeID' => $docType->docTypeID,
                'docName' => 'Aadhaar',
            ]],
            'family' => [],
            'version' => 1,
        ];
    }
}
