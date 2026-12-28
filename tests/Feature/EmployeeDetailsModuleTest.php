<?php

namespace Tests\Feature;

use App\Models\AgencyMaster;
use App\Models\BankMaster;
use App\Models\BloodGroupMaster;
use App\Models\Center;
use App\Models\CityMaster;
use App\Models\CompanyMaster;
use App\Models\CountryMaster;
use App\Models\DepartmentMaster;
use App\Models\DesignationMaster;
use App\Models\DocTypeMaster;
use App\Models\EducationTypeMaster;
use App\Models\EmpContractDetail;
use App\Models\EmpMaster;
use App\Models\EmpWorkDetail;
use App\Models\GradeMaster;
use App\Models\RelationMaster;
use App\Models\Role;
use App\Models\StateMaster;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class EmployeeDetailsModuleTest extends TestCase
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
            'email' => 'empdetailsadmin@demo.com',
            'user_name' => 'empdetailsadmin',
            'password' => Hash::make('admin@123'),
            'status' => 1,
            'role_id' => $role->userRoleID,
        ]);
    }

    private function restrictedUser(): User
    {
        return User::factory()->create([
            'name' => 'Restricted',
            'email' => 'empdetailsrestricted@demo.com',
            'user_name' => 'empdetailsrestricted',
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
            'modifiedUser' => 1,
            'modifiedDateTime' => now(),
        ]);
    }

    private function bloodGroup(): BloodGroupMaster
    {
        return BloodGroupMaster::create([
            'bloodGroupName' => 'O+',
            'status' => 1,
            'createdUser' => 1,
            'modifiedUser' => 1,
        ]);
    }

    private function state(): StateMaster
    {
        return StateMaster::create([
            'stateName' => 'Maharashtra',
            'status' => 1,
            'createdUser' => 1,
            'modifiedUser' => 1,
        ]);
    }

    private function city(): CityMaster
    {
        return CityMaster::create([
            'cityName' => 'Mumbai',
            'status' => 1,
            'createdUser' => 1,
            'modifiedUser' => 1,
        ]);
    }

    private function country(): CountryMaster
    {
        // country_master has a unique index on countryName, so this has to be
        // idempotent: the store fixture and the assertions below both need the
        // same row rather than a second "India".
        return CountryMaster::firstOrCreate(
            ['countryName' => 'India'],
            ['status' => 1, 'createdUser' => 1, 'modifiedDateTime' => now()],
        );
    }

    private function bank(): BankMaster
    {
        return BankMaster::create([
            'bankName' => 'HDFC Bank',
            'status' => 1,
            'createdUser' => 1,
            'modifiedUser' => 1,
        ]);
    }

    private function educationType(): EducationTypeMaster
    {
        return EducationTypeMaster::create([
            'educationTypeName' => 'Degree',
            'status' => 1,
            'createdUser' => 1,
            'modifiedUser' => 1,
        ]);
    }

    private function docType(): DocTypeMaster
    {
        return DocTypeMaster::create([
            'docTypeName' => 'Aadhaar',
            'status' => 1,
            'createdUser' => 1,
            'modifiedUser' => 1,
        ]);
    }

    private function relation(): RelationMaster
    {
        return RelationMaster::create([
            'relationName' => 'Mother',
            'status' => 1,
            'createdUser' => 1,
            'modifiedUser' => 1,
        ]);
    }

    private function center(): Center
    {
        return Center::create([
            'centerName' => 'Main Center',
            'status' => 1,
            'createdUser' => 1,
            'modifiedUser' => 1,
        ]);
    }

    private function grade(): GradeMaster
    {
        return GradeMaster::create([
            'gradeName' => 'Grade A',
            'status' => 1,
            'createdUser' => 1,
            'modifiedUser' => 1,
        ]);
    }

    private function department(): DepartmentMaster
    {
        return DepartmentMaster::create([
            'departmentName' => 'Administration',
            'status' => 1,
            'createdUser' => 1,
            'modifiedUser' => 1,
        ]);
    }

    private function designation(): DesignationMaster
    {
        return DesignationMaster::create([
            'designationName' => 'Clerk',
            'departmentID' => $this->department()->departmentID,
            'status' => 1,
            'createdUser' => 1,
            'modifiedUser' => 1,
        ]);
    }

    private function company(): CompanyMaster
    {
        return CompanyMaster::create([
            'companyFullName' => 'CIMH Private Limited',
            'companyShortName' => 'CIMH',
            'companyAddress' => 'Main Street, Mumbai',
            'city' => 'Mumbai',
            'companyPhone1' => '02212345678',
            'companyPhone2' => '02212345679',
            'companyEmail1' => 'cimh@example.com',
            'companyEmail2' => '',
            'comRegNo' => 'REG001',
            'coacname' => '',
            'coacno' => '',
            'cobank' => 'HDFC Bank',
            'cobranch' => 'Mumbai Main',
            'coifsc' => 'HDFC0000001',
            'codirector' => 'Director',
            'codesig' => 'Signature',
            'note' => '',
            'image' => '',
            'qrbank' => '',
            'status' => 1,
            'createdUser' => 1,
            'modifiedUser' => 1,
        ]);
    }

    private function agency(): AgencyMaster
    {
        return AgencyMaster::create([
            'agencyName' => 'Staffing Agency',
            'agencyAddress' => 'Pune Road, Pune',
            'city' => 'Pune',
            'contactPersonName' => 'Contact Person',
            'contactPersonDesignation' => 'Manager',
            'status' => 1,
            'createdUser' => 1,
            'modifiedUser' => 1,
        ]);
    }

    private function storePayload(array $overrides = []): array
    {
        $bloodGroup = $this->bloodGroup();
        $state = $this->state();
        $country = $this->country();
        $bank = $this->bank();
        $education = $this->educationType();
        $docType = $this->docType();
        $relation = $this->relation();
        $center = $this->center();
        $grade = $this->grade();
        $department = $this->department();
        $designation = $this->designation();
        $company = $this->company();
        $agency = $this->agency();

        return array_merge([
            'empCode' => 'E002',
            'empFirstName' => 'Priya',
            'empLastName' => 'Patil',
            'empFatherName' => 'Ramesh',
            'empMotherName' => 'Sunita',
            'gender' => 2,
            'marritalStatus' => 2,
            'dateOfBirth' => '1992-06-15',
            'dateOfMarriage' => '2018-11-20',
            'spouseName' => 'Amit',
            'bloodGroup' => $bloodGroup->bloodGroupID,
            'adharNo' => '123412341234',
            'panNo' => 'ABCDE1234F',
            'qualification' => $education->educationTypeID,
            'drivingLicenseNo' => 'MH-00-2011-001',
            'residentType' => 2,
            'agencyemp' => 0,
            'status' => 1,
            'contact' => [
                'mobNo1' => 9988776655,
                'mobNo2' => 8877665544,
                'residenceNo1' => 2244556677,
                'emailID1' => 'priya@example.com',
                'countryID' => $country->countryID,
                'stateID' => $state->stateID,
                'city' => 'Pune',
                'currentAddress' => 'Kothrud, Pune',
                'permanentAddress' => 'Satara, Maharashtra',
                'currentPincode' => 411038,
                'permanentPincode' => 415001,
            ],
            'bank' => [
                'bankName' => $bank->bankID,
                'bankBranch' => 'Pune Camp',
                'IFSCCode' => 'HDFC0001234',
                'bankAccNo' => '50100123456789',
            ],
            'work' => [
                'centerID' => $center->centerID,
                'companyMasterID' => $company->companyID,
                'agencyID' => $agency->agencyID,
                'gradeID' => $grade->gradeID,
                'departmentID' => $department->departmentID,
                'designationID' => $designation->designationID,
                'joiningDate' => '2020-03-01',
                'addCLflag' => 1,
            ],
            'pf' => [
                'UANNo' => '101234567890',
                'PFEnrollmentDate' => '2020-04-15',
            ],
            'contracts' => [
                [
                    'contractDate' => '2020-03-01',
                    'contractType' => 2,
                    'contractStartDate' => '2020-03-01',
                    'contractYear' => 2,
                    'contractEndDate' => '2022-02-28',
                    'incrementDate' => '2021-03-01',
                    'isIncrement' => 1,
                    'contractRenewalDate' => '2022-02-27',
                    'probationPeriod' => 6,
                    'monthYear' => 4,
                    'remark' => 'First contract',
                    'addCLflag' => 1,
                    'allowCL' => 1,
                    'lastWorkingDate' => '2022-02-28',
                    'isContinueContract' => 1,
                ],
            ],
            'education' => [
                [
                    'educationTypeID' => $education->educationTypeID,
                    'instituteName' => 'SP Pune University',
                    'location' => 'Pune',
                ],
            ],
            'docs' => [
                [
                    'docTypeID' => $docType->docTypeID,
                    'docName' => 'Aadhaar Card',
                ],
            ],
            'family' => [
                [
                    'personFullName' => 'Sunita Patil',
                    'relationID' => $relation->relationID,
                    'address' => 'Satara',
                    'mobileNo' => 9988771122,
                ],
            ],
        ], $overrides);
    }

    public function test_last_name_and_father_name_are_optional(): void
    {
        $this->login($this->adminUser());

        // Blank strings must save cleanly rather than tripping a required rule.
        $this->postJson('/api/salary-emp-details', $this->storePayload([
            'empLastName' => '',
            'empFatherName' => '',
        ]))->assertStatus(201);

        // Omitting the keys entirely must not raise an undefined-index error,
        // because the underlying columns are NOT NULL.
        $payload = $this->storePayload();
        unset($payload['empLastName'], $payload['empFatherName']);

        $created = $this->postJson('/api/salary-emp-details', $payload)->assertStatus(201);

        $employee = EmpMaster::find($created->json('data.empID') ?? EmpMaster::latest('empID')->value('empID'));
        $this->assertSame('', $employee->empLastName);
        $this->assertSame('', $employee->empFatherName);
    }

    public function test_employee_details_requires_authentication(): void
    {
        $this->getJson('/api/salary-emp-details')->assertStatus(401);
        $this->getJson('/api/salary-emp-details/dependencies')->assertStatus(401);
        $this->postJson('/api/salary-emp-details', [])->assertStatus(401);
        $this->getJson('/api/salary-emp-details/1')->assertStatus(401);
        $this->putJson('/api/salary-emp-details/1', [])->assertStatus(401);
        $this->deleteJson('/api/salary-emp-details/1')->assertStatus(401);
    }

    public function test_user_without_permission_is_rejected(): void
    {
        $restricted = $this->restrictedUser();
        // Use the real id: auto-increment values are not reset between test
        // classes, so hard-coding /1 would 404 as soon as any earlier test
        // inserts an employee.
        $employee = $this->employee();
        $this->login($restricted);

        $this->getJson('/api/salary-emp-details')->assertStatus(403);
        $this->getJson('/api/salary-emp-details/dependencies')->assertStatus(403);
        $this->postJson('/api/salary-emp-details', [])->assertStatus(403);
        $this->getJson('/api/salary-emp-details/'.$employee->empID)->assertStatus(403);
        $this->putJson('/api/salary-emp-details/'.$employee->empID, [])->assertStatus(403);
        $this->deleteJson('/api/salary-emp-details/'.$employee->empID)->assertStatus(403);
    }

    public function test_dependencies_returns_master_lookups(): void
    {
        $admin = $this->adminUser();
        $center = $this->center();
        $grade = $this->grade();
        $state = $this->state();
        $city = $this->city();
        $country = $this->country();
        $company = $this->company();
        $agency = $this->agency();
        $department = $this->department();
        $designation = $this->designation();
        $bank = $this->bank();
        $bloodGroup = $this->bloodGroup();
        $education = $this->educationType();
        $docType = $this->docType();
        $relation = $this->relation();
        $this->login($admin);

        $payload = $this->getJson('/api/salary-emp-details/dependencies')->assertOk()->json();

        $this->assertTrue(collect($payload['centers'])->contains('centerID', $center->centerID));
        $this->assertTrue(collect($payload['grades'])->contains('gradeID', $grade->gradeID));
        $this->assertTrue(collect($payload['states'])->contains('stateID', $state->stateID));
        $this->assertTrue(collect($payload['countries'])->contains('countryID', $country->countryID));
        $this->assertTrue(collect($payload['cities'])->contains('cityID', $city->cityID));
        $this->assertTrue(collect($payload['companies'])->contains('companyID', $company->companyID));
        $this->assertTrue(collect($payload['agencies'])->contains('agencyID', $agency->agencyID));
        $this->assertTrue(collect($payload['departments'])->contains('departmentID', $department->departmentID));
        $this->assertTrue(collect($payload['designations'])->contains('designationID', $designation->designationID));
        $this->assertTrue(collect($payload['banks'])->contains('bankID', $bank->bankID));
        $this->assertTrue(collect($payload['bloodGroups'])->contains('bloodGroupID', $bloodGroup->bloodGroupID));
        $this->assertTrue(collect($payload['qualifications'])->contains('educationTypeID', $education->educationTypeID));
        $this->assertTrue(collect($payload['educationTypes'])->contains('educationTypeID', $education->educationTypeID));
        $this->assertTrue(collect($payload['docTypes'])->contains('docTypeID', $docType->docTypeID));
        $this->assertTrue(collect($payload['relations'])->contains('relationID', $relation->relationID));
    }

    public function test_dependencies_can_skip_unused_cities(): void
    {
        $this->login($this->adminUser());

        $payload = $this->getJson('/api/salary-emp-details/dependencies?skip_cities=1')->assertOk()->json();

        $this->assertArrayNotHasKey('cities', $payload);
        $this->assertArrayHasKey('centers', $payload);
        $this->assertArrayHasKey('educationTypes', $payload);
    }

    public function test_dependencies_payload_survives_serialized_cache(): void
    {
        $this->login($this->adminUser());

        config([
            'cache.stores.array.serialize' => true,
            'cache.stores.array.serializable_classes' => false,
        ]);
        cache()->forgetDriver('array');

        $first = $this->getJson('/api/salary-emp-details/dependencies?skip_cities=1')->assertOk()->json();
        $cached = $this->getJson('/api/salary-emp-details/dependencies?skip_cities=1')->assertOk()->json();

        $this->assertSame($first, $cached);
        $this->assertIsArray($cached['bloodGroups']);
        $this->assertIsArray($cached['qualifications']);
        $this->assertArrayNotHasKey('__PHP_Incomplete_Class_Name', $cached['bloodGroups']);
    }

    public function test_dependencies_expose_center_company_and_designation_department_links(): void
    {
        $company = $this->company();
        $department = $this->department();

        $center = Center::create([
            'centerName' => 'Linked Center',
            'companyMasterID' => $company->companyID,
            'centerAddr' => '12 Center Road',
            'centerPincode' => 400001,
            'status' => 1,
            'createdUser' => 1,
            'modifiedUser' => 1,
        ]);

        $designation = DesignationMaster::create([
            'designationName' => 'Linked Clerk',
            'departmentID' => $department->departmentID,
            'status' => 1,
            'createdUser' => 1,
            'modifiedUser' => 1,
        ]);

        $this->login($this->adminUser());

        $payload = $this->getJson('/api/salary-emp-details/dependencies')->assertOk()->json();

        // The Work tab auto-selects company from center and department from
        // designation, which is only possible if these links are returned.
        $centerRow = collect($payload['centers'])->firstWhere('centerID', $center->centerID);
        $this->assertSame($company->companyID, $centerRow['companyMasterID']);

        // The Contact tab's "Same As Center Address" helper copies these through
        // without making a second request.
        $this->assertSame('12 Center Road', $centerRow['centerAddr']);
        $this->assertSame(400001, $centerRow['centerPincode']);

        $designationRow = collect($payload['designations'])->firstWhere('designationID', $designation->designationID);
        $this->assertSame($department->departmentID, $designationRow['departmentID']);
    }

    public function test_dependencies_expose_the_designation_add_cl_flag(): void
    {
        $department = $this->department();

        $designation = DesignationMaster::create([
            'designationName' => 'Clerk With CL',
            'departmentID' => $department->departmentID,
            'addCLflag' => 1,
            'status' => 1,
            'createdUser' => 1,
            'modifiedUser' => 1,
        ]);

        $this->login($this->adminUser());

        $payload = $this->getJson('/api/salary-emp-details/dependencies')->assertOk()->json();

        // The Work tab pre-fills the employee-level "Add CL" switch from this
        // value whenever the designation is picked.
        $designationRow = collect($payload['designations'])->firstWhere('designationID', $designation->designationID);
        $this->assertSame(1, $designationRow['addCLflag']);
    }

    public function test_full_crud_lifecycle_for_employee_details(): void
    {
        $admin = $this->adminUser();
        $this->login($admin);

        $list = $this->getJson('/api/salary-emp-details')
            ->assertOk()
            ->assertJsonStructure(['data', 'meta' => ['mode', 'total', 'has_more', 'next_cursor', 'query_id']])
            ->json();

        $this->assertSame('local', $list['meta']['mode']);

        $created = $this->postJson('/api/salary-emp-details', $this->storePayload())
            ->assertStatus(201)
            ->assertJsonPath('employee.empFirstName', 'Priya')
            ->assertJsonPath('employee.createdUser', $admin->id)
            ->json('employee');

        $this->assertSame(1, $created['version']);
        $empID = $created['empID'];

        // The list's Department column reads the related work row, so the API has
        // to include departmentID in its limited eager-load select. Eager-loaded
        // relations are serialised in snake_case.
        $listRow = collect($this->getJson('/api/salary-emp-details')->json('data'))
            ->firstWhere('empID', $empID);
        $this->assertSame($created['work']['departmentID'], $listRow['work_details'][0]['departmentID']);

        // gender and residentType are dropdown values (1 = Male, 1 = Residential).
        // They must arrive as JSON numbers: a string would not match the numeric
        // dropdown options and the select would show the raw stored value.
        $this->assertSame(2, $created['gender']);
        $this->assertSame(2, $created['residentType']);

        // empCode is generated from the Application Settings prefix + the empID,
        // never from the client value ('E002') the payload still carries.
        $expectedCode = 'CIMH'.str_pad((string) $empID, 7, '0', STR_PAD_LEFT);
        $this->assertSame($expectedCode, $created['empCode']);
        $this->assertNotSame('E002', $created['empCode']);

        $this->assertDatabaseHas('emp_master', [
            'empID' => $empID,
            'empCode' => $expectedCode,
            'gender' => '2',
            'bloodGroup' => $created['bloodGroup'],
        ]);

        $this->assertDatabaseHas('emp_contact_details', [
            'empID' => $empID,
            'mobNo1' => 9988776655,
            'emailID1' => 'priya@example.com',
        ]);

        $this->assertDatabaseHas('emp_contact_details', [
            'empID' => $empID,
            'countryID' => $this->country()->countryID,
        ]);

        $this->assertDatabaseHas('emp_bank_details', [
            'empID' => $empID,
            'bankBranch' => 'Pune Camp',
            'IFSCCode' => 'HDFC0001234',
        ]);

        $this->assertDatabaseHas('emp_work_details', [
            'empID' => $empID,
            'joiningDate' => '2020-03-01',
            'addCLflag' => 1,
        ]);

        // The Work tab switch must round-trip so reopening the record keeps its state.
        $reopened = $this->getJson("/api/salary-emp-details/{$empID}")->assertOk()->json('employee');
        $this->assertSame(1, $reopened['work']['addCLflag']);

        $this->assertDatabaseHas('emp_pf_details', [
            'empID' => $empID,
            'UANNo' => '101234567890',
        ]);

        $this->assertDatabaseHas('emp_contract_details', [
            'empID' => $empID,
            'contractType' => 2,
            'remark' => 'First contract',
        ]);

        // The contract year round-trips so the Year dropdown keeps its selection.
        $reopenedContracts = $this->getJson("/api/salary-emp-details/{$empID}")->assertOk()->json('employee.contracts');
        $this->assertSame(2, $reopenedContracts[0]['contractYear']);

        $this->assertDatabaseHas('emp_education_details', [
            'empID' => $empID,
            'instituteName' => 'SP Pune University',
        ]);

        $this->assertDatabaseHas('emp_doc_details', [
            'empID' => $empID,
            'docName' => 'Aadhaar Card',
        ]);

        $this->assertDatabaseHas('emp_family_details', [
            'empID' => $empID,
            'personFullName' => 'Sunita Patil',
        ]);

        $this->assertDatabaseHas('activity_logs', [
            'module' => 'EMP_MASTER',
            'action' => 'CREATE',
            'entity_id' => $empID,
        ]);

        $badGender = $this->postJson('/api/salary-emp-details', $this->storePayload([
            'empCode' => 'E003',
            'gender' => 3,
        ]))->assertStatus(422)->json();

        $this->assertArrayHasKey('gender', $badGender['errors']);

        // 4 is Widowed in the legacy employee master; the current UI used to
        // collapse it into 3, so an existing record with 4 could not be saved.
        $widowed = $this->postJson('/api/salary-emp-details', $this->storePayload([
            'empCode' => 'E004',
            'marritalStatus' => 4,
        ]))->assertStatus(201)->json('employee');
        $this->assertSame(4, $widowed['marritalStatus']);

        $badMaritalStatus = $this->postJson('/api/salary-emp-details', $this->storePayload([
            'empCode' => 'E005',
            'marritalStatus' => 5,
        ]))->assertStatus(422)->json();
        $this->assertArrayHasKey('marritalStatus', $badMaritalStatus['errors']);

        $badBloodGroup = $this->postJson('/api/salary-emp-details', $this->storePayload([
            'empCode' => 'E003',
            'bloodGroup' => 99999,
        ]))->assertStatus(422)->json();

        $this->assertArrayHasKey('bloodGroup', $badBloodGroup['errors']);

        $badCountry = $this->postJson('/api/salary-emp-details', $this->storePayload([
            'empCode' => 'E003',
            'contact' => ['countryID' => 99999],
        ]))->assertStatus(422)->json();

        $this->assertArrayHasKey('contact.countryID', $badCountry['errors']);

        $invertedContract = $this->postJson('/api/salary-emp-details', $this->storePayload([
            'empCode' => 'E003',
            'contracts' => [
                [
                    'contractDate' => '2020-03-01',
                    'contractStartDate' => '2020-03-01',
                    'contractEndDate' => '2019-12-31',
                ],
            ],
        ]))->assertStatus(422)->json();

        $this->assertArrayHasKey('contracts.0.contractEndDate', $invertedContract['errors']);

        $missingName = $this->postJson('/api/salary-emp-details', $this->storePayload([
            'empCode' => 'E003',
            'family' => [
                [
                    'relationID' => $this->relation()->relationID,
                ],
            ],
        ]))->assertStatus(422)->json();

        $this->assertArrayHasKey('family.0.personFullName', $missingName['errors']);

        $show = $this->getJson('/api/salary-emp-details/'.$empID)->assertOk()->json('employee');

        $this->assertSame($expectedCode, $show['empCode']);
        $this->assertSame('priya@example.com', $show['contact']['emailID1']);
        $this->assertSame($this->country()->countryID, $show['contact']['countryID']);
        $this->assertSame('Satara, Maharashtra', $show['contact']['permanentAddress']);
        $this->assertSame(415001, $show['contact']['permanentPincode']);
        $this->assertSame('HDFC0001234', $show['bank']['IFSCCode']);
        $this->assertCount(1, $show['contracts']);
        $this->assertCount(1, $show['family']);

        $updated = $this->putJson('/api/salary-emp-details/'.$empID, $this->storePayload([
            'empFirstName' => 'Priyanka',
            'contracts' => [
                [
                    'contractDate' => '2022-03-01',
                    'contractType' => 2,
                    'contractStartDate' => '2022-03-01',
                    'contractYear' => 2,
                    'contractEndDate' => '2024-02-29',
                    'incrementDate' => '2023-03-01',
                    'contractRenewalDate' => '2024-02-28',
                    'lastWorkingDate' => '2024-02-29',
                    'remark' => 'Renewed contract',
                ],
            ],
            'version' => $created['version'],
        ]))->assertOk()
            ->assertJsonPath('employee.empFirstName', 'Priyanka')
            ->assertJsonPath('employee.version', 2)
            ->json('employee');

        $this->assertSame(2, $updated['version']);
        $this->assertCount(1, $updated['contracts']);
        $this->assertSame('Renewed contract', $updated['contracts'][0]['remark']);

        $this->assertDatabaseHas('emp_contract_details', [
            'empID' => $empID,
            'remark' => 'Renewed contract',
        ]);
        $this->assertSame(1, DB::table('emp_contract_details')->where('empID', $empID)->count());

        $stale = $this->putJson('/api/salary-emp-details/'.$empID, $this->storePayload([
            'empFirstName' => 'Stale Edit',
            'version' => 1,
        ]))->assertStatus(409)
            ->assertJsonPath('employee.empFirstName', 'Priyanka')
            ->assertJsonPath('employee.version', 2)
            ->json();

        $this->assertSame('Priyanka', $stale['employee']['empFirstName']);

        $this->deleteJson('/api/salary-emp-details/'.$empID)->assertOk();

        $this->assertDatabaseHas('emp_master', [
            'empID' => $empID,
            'status' => EmpMaster::STATUS_INACTIVE,
        ]);

        $this->assertDatabaseHas('activity_logs', [
            'module' => 'EMP_MASTER',
            'action' => 'UPDATE',
            'entity_id' => $empID,
        ]);
        $this->assertDatabaseHas('activity_logs', [
            'module' => 'EMP_MASTER',
            'action' => 'DELETE',
            'entity_id' => $empID,
        ]);
    }

    public function test_employee_creation_adds_an_account_master_row_for_the_work_center(): void
    {
        $admin = $this->adminUser();
        $this->login($admin);

        $payload = $this->storePayload();

        $created = $this->postJson('/api/salary-emp-details', $payload)
            ->assertStatus(201)
            ->json('employee');

        $this->assertDatabaseHas('account_master', [
            'masterGrp' => 'E',
            'masterID' => $created['empID'],
            'AccountCenterID' => $payload['work']['centerID'],
            'status' => 1,
            'createdUser' => $admin->id,
        ]);

        $this->assertSame(1, DB::table('account_master')
            ->where('masterGrp', 'E')
            ->where('masterID', $created['empID'])
            ->count());
    }

    public function test_employee_update_syncs_the_account_center_without_rewriting_ledger_audit_fields(): void
    {
        $this->login($this->adminUser());

        $created = $this->postJson('/api/salary-emp-details', $this->storePayload())
            ->assertStatus(201)
            ->json('employee');

        $ledger = DB::table('account_master')
            ->where('masterGrp', 'E')
            ->where('masterID', $created['empID'])
            ->firstOrFail();

        // Pin the audit columns so an accidental Eloquent timestamp update would
        // be visible rather than merely producing a slightly later now().
        DB::table('account_master')
            ->where('accountMasterID', $ledger->accountMasterID)
            ->update([
                'createdUser' => 91,
                'createdDateTime' => '2020-01-02 03:04:05.000000',
                'modifiedUser' => 92,
                'modifiedDateTime' => '2020-02-03 04:05:06',
            ]);

        $before = DB::table('account_master')
            ->where('accountMasterID', $ledger->accountMasterID)
            ->firstOrFail();

        $newCenter = $this->center();
        $payload = $this->storePayload(['version' => $created['version']]);
        $payload['work']['centerID'] = $newCenter->centerID;

        $this->putJson('/api/salary-emp-details/'.$created['empID'], $payload)->assertOk();

        $after = DB::table('account_master')
            ->where('accountMasterID', $ledger->accountMasterID)
            ->firstOrFail();

        $this->assertSame($newCenter->centerID, (int) $after->AccountCenterID);

        foreach (['createdUser', 'createdDateTime', 'modifiedUser', 'modifiedDateTime'] as $field) {
            $this->assertSame($before->{$field}, $after->{$field}, $field);
        }
    }

    public function test_stale_version_on_update_returns_conflict(): void
    {
        $admin = $this->adminUser();
        $this->login($admin);

        $created = $this->postJson('/api/salary-emp-details', $this->storePayload())
            ->assertStatus(201)
            ->json('employee');

        $this->putJson('/api/salary-emp-details/'.$created['empID'], $this->storePayload([
            'version' => 999,
        ]))->assertStatus(409);
    }

    public function test_master_validation_rejects_invalid_versions(): void
    {
        $admin = $this->adminUser();
        $this->login($admin);

        // empCode is not part of the contract any more: a client value (even null)
        // is ignored rather than rejected, and the stored code is always the
        // generated one.
        $created = $this->postJson('/api/salary-emp-details', $this->storePayload(['empCode' => null]))
            ->assertStatus(201)
            ->json('employee');

        $this->assertSame(
            'CIMH'.str_pad((string) $created['empID'], 7, '0', STR_PAD_LEFT),
            $created['empCode']
        );

        $missingBirth = $this->postJson('/api/salary-emp-details', $this->storePayload(['dateOfBirth' => null]))
            ->assertStatus(422)->json();

        $this->assertArrayHasKey('dateOfBirth', $missingBirth['errors']);

        $bankMissingName = $this->postJson('/api/salary-emp-details', $this->storePayload([
            'empCode' => 'E004',
            'bank' => ['bankBranch' => 'Branch'],
        ]))->assertStatus(422)->json();

        $this->assertArrayHasKey('bank.bankName', $bankMissingName['errors']);
    }

    /**
     * The database declares these NOT NULL with a default while the API accepts
     * them as nullable, so a null used to reach the INSERT and MySQL answered with
     * "Column 'x' cannot be null" - a 500 from a form the user had filled in.
     * monthYear is the field that actually failed in the Work tab's contract grid.
     */
    public function test_null_not_null_columns_fall_back_to_their_database_default(): void
    {
        $this->login($this->adminUser());

        $payload = $this->storePayload();

        // Every nullable-in-the-API / NOT NULL-in-the-DB column, nulled out at once.
        $payload['agencyemp'] = null;
        $payload['status'] = null;
        $payload['work']['addCLflag'] = null;
        $payload['contracts'][0]['monthYear'] = null;
        $payload['contracts'][0]['probationPeriod'] = null;
        $payload['contracts'][0]['isIncrement'] = null;
        $payload['contracts'][0]['addCLflag'] = null;
        $payload['contracts'][0]['allowCL'] = null;
        $payload['contracts'][0]['isContinueContract'] = null;

        $employee = $this->postJson('/api/salary-emp-details', $payload)
            ->assertStatus(201)
            ->json('employee');

        $this->assertSame(0, EmpMaster::query()->find($employee['empID'])->agencyemp);
        $this->assertSame(1, EmpMaster::query()->find($employee['empID'])->status);

        $contract = EmpContractDetail::query()
            ->where('empID', $employee['empID'])
            ->firstOrFail();

        $this->assertSame(0, $contract->monthYear);
        $this->assertSame(0, $contract->probationPeriod);
        $this->assertSame(0, $contract->isIncrement);
        $this->assertSame(0, $contract->addCLflag);
        $this->assertSame(0, $contract->allowCL);
        $this->assertSame(0, $contract->isContinueContract);

        // Nothing was silently dropped: the contract itself is still there.
        $this->assertSame(1, EmpContractDetail::query()->where('empID', $employee['empID'])->count());
    }

    /**
     * A value that IS supplied must be stored as given - the fallback only ever
     * fills genuine gaps and never overrides real input.
     */
    public function test_supplied_not_null_values_are_stored_unchanged(): void
    {
        $this->login($this->adminUser());

        $payload = $this->storePayload();
        $payload['contracts'][0]['monthYear'] = 7;
        $payload['contracts'][0]['probationPeriod'] = 3;
        $payload['contracts'][0]['isIncrement'] = 1;
        $payload['contracts'][0]['isContinueContract'] = 1;

        $employee = $this->postJson('/api/salary-emp-details', $payload)
            ->assertStatus(201)
            ->json('employee');

        $contract = EmpContractDetail::query()
            ->where('empID', $employee['empID'])
            ->firstOrFail();

        $this->assertSame(7, (int) $contract->monthYear);
        $this->assertSame(3, (int) $contract->probationPeriod);
        $this->assertSame(1, (int) $contract->isIncrement);
        $this->assertSame(1, (int) $contract->isContinueContract);
    }

    /**
     * The Work tab is optional as a whole - an employee with no work details stays
     * saveable - but once any one of the six fields is supplied the record must be
     * complete, on the server and in the form (workRules()).
     */
    public function test_work_record_must_be_complete_once_any_field_is_supplied(): void
    {
        $this->login($this->adminUser());

        // Whole tab empty: still fine, no work row created.
        $payload = $this->storePayload(['work' => null]);

        $created = $this->postJson('/api/salary-emp-details', $payload)
            ->assertStatus(201)
            ->json('employee');

        $this->assertSame(0, EmpWorkDetail::query()->where('empID', $created['empID'])->count());

        // One field alone is not enough.
        foreach ([
            'work.centerID', 'work.companyMasterID', 'work.gradeID',
            'work.departmentID', 'work.designationID', 'work.joiningDate',
        ] as $field) {
            $work = ['centerID' => $this->center()->centerID, 'joiningDate' => '2020-03-01'];
            $key = explode('.', $field)[1];

            // Start from a complete record, then blank exactly the field under test.
            $this->storePayload([
                'work' => $work + [
                    'companyMasterID' => $this->company()->companyID,
                    'gradeID' => $this->grade()->gradeID,
                    'departmentID' => $this->department()->departmentID,
                    'designationID' => $this->designation()->designationID,
                ],
            ]);
            unset($work[$key]);

            $this->postJson('/api/salary-emp-details', $this->storePayload(['work' => $work]))
                ->assertStatus(422)
                ->assertJsonValidationErrors($field);
        }
    }

    /**
     * A contract row is all-or-nothing apart from the remark: once any field is
     * present the rest are compulsory. Mirrors contractRules() in the Vue form.
     */
    public function test_contract_row_is_complete_once_any_field_is_supplied(): void
    {
        $this->login($this->adminUser());

        $complete = $this->storePayload()['contracts'][0];

        foreach ([
            'incrementDate', 'contractRenewalDate',
        ] as $field) {
            $partial = $complete;
            unset($partial[$field]);

            $this->postJson('/api/salary-emp-details', $this->storePayload([
                'contracts' => [$partial],
            ]))
                ->assertStatus(422)
                ->assertJsonValidationErrors('contracts.0.'.$field);
        }

        // The remark and the Last Working Date are the two optional fields.
        foreach (['remark', 'lastWorkingDate'] as $optional) {
            $partial = $complete;
            unset($partial[$optional]);

            $this->postJson('/api/salary-emp-details', $this->storePayload([
                'contracts' => [$partial],
            ]))->assertStatus(201);
        }
    }

    /**
     * monthYear has no field in the contract grid, so the form always posts the
     * column default of 0. The rule used to be between:1,12 and rejected that very
     * default, failing every save with "must be between 1 and 12".
     */
    public function test_month_year_accepts_the_column_default(): void
    {
        $this->login($this->adminUser());

        $contract = $this->storePayload()['contracts'][0];

        // 0 - the default the grid always posts - must be accepted.
        $contract['monthYear'] = 0;

        $created = $this->postJson('/api/salary-emp-details', $this->storePayload([
            'contracts' => [$contract],
        ]))->assertStatus(201)->json('employee');

        $this->assertSame(0, (int) EmpContractDetail::query()
            ->where('empID', $created['empID'])
            ->value('monthYear'));

        // A real month is still accepted, and nonsense is still rejected.
        $contract['monthYear'] = 7;
        $this->postJson('/api/salary-emp-details', $this->storePayload([
            'contracts' => [$contract],
        ]))->assertStatus(201);

        $contract['monthYear'] = 13;
        $this->postJson('/api/salary-emp-details', $this->storePayload([
            'contracts' => [$contract],
        ]))
            ->assertStatus(422)
            ->assertJsonValidationErrors('contracts.0.monthYear');
    }

    /**
     * The always-present blank placeholder row must never block a save: an
     * employee with no contract at all still saves.
     */
    public function test_an_employee_with_no_contracts_still_saves(): void
    {
        $this->login($this->adminUser());

        $this->postJson('/api/salary-emp-details', $this->storePayload([
            'contracts' => [],
        ]))
            ->assertStatus(201)
            ->assertJsonMissingValidationErrors('contracts.0.contractDate');
    }

    /**
     * A contract row is not compulsory until BOTH the contract date and the start
     * date identify it. Mirrors isContractInProgress() in the Vue form.
     */
    public function test_a_contract_row_is_only_compulsory_once_both_dates_are_given(): void
    {
        $this->login($this->adminUser());

        // Neither date: the blank placeholder row the Work tab always shows.
        $this->postJson('/api/salary-emp-details', $this->storePayload([
            'contracts' => [[]],
        ]))->assertStatus(201);

        $complete = $this->storePayload()['contracts'][0];

        // Both dates present but nothing else: every other field is then compulsory.
        foreach (['contractEndDate', 'incrementDate', 'contractRenewalDate'] as $field) {
            $partial = $complete;
            unset($partial[$field]);

            $this->postJson('/api/salary-emp-details', $this->storePayload([
                'contracts' => [$partial],
            ]))
                ->assertStatus(422)
                ->assertJsonValidationErrors('contracts.0.'.$field);
        }

        // Half a contract is reported rather than reaching a NOT NULL column.
        foreach (['contractDate', 'contractStartDate'] as $field) {
            $half = $complete;
            unset($half[$field]);

            $this->postJson('/api/salary-emp-details', $this->storePayload([
                'contracts' => [$half],
            ]))
                ->assertStatus(422)
                ->assertJsonValidationErrors('contracts.0.'.$field);
        }

        // The complete row saves.
        $this->postJson('/api/salary-emp-details', $this->storePayload([
            'contracts' => [$complete],
        ]))->assertStatus(201);
    }

    /**
     * A row carrying only one of the two dates must be reported, never silently
     * dropped: the form filters the save payload on the same "is this a contract"
     * test, so an incomplete row that reached the server as a 500 on a NOT NULL
     * column - or that disappeared from the payload altogether - both lose the
     * user's work.
     */
    public function test_a_contract_row_with_only_one_date_is_rejected_not_dropped(): void
    {
        $this->login($this->adminUser());

        $complete = $this->storePayload()['contracts'][0];

        // Only a start date.
        $onlyStart = $complete;
        unset($onlyStart['contractDate']);

        $this->postJson('/api/salary-emp-details', $this->storePayload([
            'contracts' => [$onlyStart],
        ]))
            ->assertStatus(422)
            ->assertJsonValidationErrors('contracts.0.contractDate');

        // Only a contract date.
        $onlyContractDate = $complete;
        unset($onlyContractDate['contractStartDate']);

        $this->postJson('/api/salary-emp-details', $this->storePayload([
            'contracts' => [$onlyContractDate],
        ]))
            ->assertStatus(422)
            ->assertJsonValidationErrors('contracts.0.contractStartDate');
    }

    public function test_contract_year_is_limited_to_one_or_two(): void
    {
        $this->login($this->adminUser());

        $payload = $this->storePayload();
        $payload['contracts'][0]['contractYear'] = 3;

        $this->postJson('/api/salary-emp-details', $payload)
            ->assertStatus(422)
            ->assertJsonValidationErrors('contracts.0.contractYear');
    }

    /**
     * Either year column is enough. The legacy form posted the dropdown as
     * cntYear/contractType, while older clients of this module posted
     * contractYear. Both are mirrored so the Year select keeps its value.
     */
    public function test_contract_year_is_accepted_from_either_column_and_mirrored(): void
    {
        $this->login($this->adminUser());

        $legacy = $this->storePayload();
        unset($legacy['contracts'][0]['contractYear']);
        $legacy['contracts'][0]['contractType'] = 2;

        $legacyCreated = $this->postJson('/api/salary-emp-details', $legacy)
            ->assertStatus(201)
            ->json('employee');

        $this->assertSame(2, $legacyCreated['contracts'][0]['contractType']);
        $this->assertSame(2, $legacyCreated['contracts'][0]['contractYear']);

        $older = $this->storePayload();
        unset($older['contracts'][0]['contractType']);
        $older['contracts'][0]['contractYear'] = 1;

        $olderCreated = $this->postJson('/api/salary-emp-details', $older)
            ->assertStatus(201)
            ->json('employee');

        $this->assertSame(1, $olderCreated['contracts'][0]['contractType']);
        $this->assertSame(1, $olderCreated['contracts'][0]['contractYear']);
    }

    /**
     * Rows saved before the dropdown was rebound have contractYear as the
     * real selection and contractType at its default. A conflicting pair must
     * resolve to contractYear rather than silently shortening the contract.
     */
    public function test_contract_year_columns_are_reconciled_when_they_disagree(): void
    {
        $this->login($this->adminUser());

        $payload = $this->storePayload();
        $payload['contracts'][0]['contractType'] = 2;
        $payload['contracts'][0]['contractYear'] = 1;

        $created = $this->postJson('/api/salary-emp-details', $payload)
            ->assertStatus(201)
            ->json('employee');

        $this->assertSame(1, $created['contracts'][0]['contractType']);
        $this->assertSame(1, $created['contracts'][0]['contractYear']);

        $row = EmpContractDetail::query()->findOrFail($created['contracts'][0]['empContractDetailID']);

        $this->assertSame(1, $row->contractType);
        $this->assertSame(1, $row->contractYear);
    }

    /**
     * The grid adds new contracts at the top, so array order is not a reliable
     * signal of which one is current. The legacy hidden status is derived from
     * the start date and never accepted from the client.
     */
    public function test_contract_with_latest_start_date_is_active_when_listed_first(): void
    {
        $this->login($this->adminUser());

        $older = $this->storePayload()['contracts'][0];
        $newest = $older;
        $newest['contractDate'] = '2022-03-01';
        $newest['contractStartDate'] = '2022-03-01';
        $newest['contractEndDate'] = '2024-02-29';
        $newest['incrementDate'] = '2023-03-01';
        $newest['contractRenewalDate'] = '2024-03-01';
        $newest['remark'] = 'Renewal';

        $created = $this->postJson('/api/salary-emp-details', $this->storePayload([
            'contracts' => [$newest, $older],
        ]))->assertStatus(201)->json('employee');

        $this->assertSame(1, $created['contracts'][0]['status']);
        $this->assertSame(0, $created['contracts'][1]['status']);

        $this->assertDatabaseHas('emp_contract_details', [
            'empID' => $created['empID'],
            'remark' => 'Renewal',
            'status' => 1,
        ]);
        $this->assertDatabaseHas('emp_contract_details', [
            'empID' => $created['empID'],
            'remark' => 'First contract',
            'status' => 0,
        ]);
    }

    public function test_last_row_wins_when_contract_start_dates_are_equal(): void
    {
        $this->login($this->adminUser());

        $first = $this->storePayload()['contracts'][0];
        $second = $first;
        $second['remark'] = 'Renewal';

        $created = $this->postJson('/api/salary-emp-details', $this->storePayload([
            'contracts' => [$first, $second],
        ]))->assertStatus(201)->json('employee');

        $this->assertSame(0, $created['contracts'][0]['status']);
        $this->assertSame(1, $created['contracts'][1]['status']);

        $this->assertDatabaseHas('emp_contract_details', [
            'empID' => $created['empID'],
            'remark' => 'First contract',
            'status' => 0,
        ]);
        $this->assertDatabaseHas('emp_contract_details', [
            'empID' => $created['empID'],
            'remark' => 'Renewal',
            'status' => 1,
        ]);
    }

    /**
     * The grid's remark box is a click target for the multi-line popup, so the
     * Vue field no longer carries maxlength="255". emp_contract_details.remark is
     * a TEXT column and the API validates it as nullable|string with no max, so a
     * long remark has to survive the round trip intact - this pins both halves.
     */
    public function test_contract_remark_accepts_long_text(): void
    {
        $this->login($this->adminUser());

        // Well past the old 255 limit, with the line breaks the popup produces.
        // No trailing whitespace: MySQL strips trailing padding from a TEXT
        // column, which would make the stored value differ from the sent one.
        $remark = implode("\n", array_fill(0, 40, 'This renewal was approved by the board.'));

        $this->assertGreaterThan(1000, strlen($remark));

        $payload = $this->storePayload();
        $payload['contracts'][0]['remark'] = $remark;

        $created = $this->postJson('/api/salary-emp-details', $payload)
            ->assertStatus(201)
            ->json('employee');

        $contractId = $created['contracts'][0]['empContractDetailID']
            ?? $created['contracts'][0]['contractID']
            ?? null;

        $this->assertNotNull($contractId, 'Saved contract did not return its id.');

        // Read the column back through the model rather than assertDatabaseHas:
        // MySQL's "=" on a TEXT column ignores trailing padding, so a value ending
        // in a newline is not reliably matched by a WHERE clause.
        $saved = EmpContractDetail::query()->findOrFail($contractId);

        $this->assertSame($remark, $saved->remark);

        // And it comes back out of the detail endpoint byte for byte.
        $show = $this->getJson('/api/salary-emp-details/'.$created['empID'])
            ->assertOk()
            ->json('employee');

        $this->assertSame($remark, $show['contracts'][0]['remark']);
    }
}
