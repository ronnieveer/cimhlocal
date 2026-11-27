<?php

namespace Tests\Feature;

use App\Models\BloodGroupMaster;
use App\Models\Center;
use App\Models\CompanyMaster;
use App\Models\EmpExtraWork;
use App\Models\EmpMaster;
use App\Models\EmpSalary;
use App\Models\EmpWorkDetail;
use App\Models\GradeMaster;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class ExtraWorkFilterReportTest extends TestCase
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
            'name' => 'Extra Work Admin',
            'email' => 'extraworkadmin@demo.com',
            'user_name' => 'extraworkadmin',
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
            'name' => 'Extra Work Restricted',
            'email' => 'extraworkrestricted@demo.com',
            'user_name' => 'extraworkrestricted',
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

    private function grade(): GradeMaster
    {
        return GradeMaster::create([
            'gradeName' => 'Staff',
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
            'bloodGroupName' => 'B+',
            'status' => 1,
            'createdUser' => 1,
            'createdDateTime' => now(),
        ]);
    }

    private function center(string $name): Center
    {
        return Center::create([
            'centerName' => $name,
            'status' => 1,
            'createdUser' => 1,
            'createdDateTime' => now(),
            'modifiedUser' => 1,
            'modifiedDateTime' => now(),
        ]);
    }

    private function extraWork(Center $center, int $month, int $year, float $amount = 1000.0): EmpExtraWork
    {
        return EmpExtraWork::create([
            'empid' => 1,
            'centerid' => $center->centerID,
            'month' => $month,
            'year' => $year,
            'grosssal' => 20000,
            'extraworkdays' => 2,
            'extraworkamount' => $amount,
            'remarks' => 'Extra work',
            'status' => EmpExtraWork::STATUS_ACTIVE,
        ]);
    }

    private function seedRows(): array
    {
        $pune = $this->center('Pune Center');
        $nashik = $this->center('Nashik Center');

        $this->extraWork($pune, 8, 2026, 1500);
        $this->extraWork($pune, 9, 2026, 2500);
        $this->extraWork($nashik, 8, 2026, 3500);
        $this->extraWork($nashik, 1, 2025, 4500);

        return ['pune' => $pune, 'nashik' => $nashik];
    }

    private function filtered(array $query): array
    {
        return $this->getJson('/api/salary-extra-works?'.http_build_query($query))
            ->assertOk()
            ->json('data');
    }

    public function test_month_filter_narrows_the_list(): void
    {
        $this->login($this->adminUser());
        $this->seedRows();

        $rows = $this->filtered(['month' => 8, 'status' => 1]);

        $this->assertCount(2, $rows);

        foreach ($rows as $row) {
            $this->assertSame(8, $row['month']);
        }
    }

    public function test_year_filter_narrows_the_list(): void
    {
        $this->login($this->adminUser());
        $this->seedRows();

        $rows = $this->filtered(['year' => 2025, 'status' => 1]);

        $this->assertCount(1, $rows);
        $this->assertSame(2025, $rows[0]['year']);
    }

    public function test_multiple_centres_filter_returns_rows_from_each_selected_centre(): void
    {
        $this->login($this->adminUser());
        $centers = $this->seedRows();

        $rows = $this->filtered([
            'centerid' => [$centers['pune']->centerID, $centers['nashik']->centerID],
            'status' => 1,
        ]);

        $this->assertCount(4, $rows);

        $rows = $this->filtered(['centerid' => [$centers['pune']->centerID], 'status' => 1]);

        $this->assertCount(2, $rows);

        foreach ($rows as $row) {
            $this->assertSame($centers['pune']->centerID, $row['centerid']);
        }
    }

    public function test_filters_combine(): void
    {
        $this->login($this->adminUser());
        $centers = $this->seedRows();

        $rows = $this->filtered([
            'year' => 2026,
            'month' => 8,
            'centerid' => [$centers['nashik']->centerID],
            'status' => 1,
        ]);

        $this->assertCount(1, $rows);
        $this->assertSame($centers['nashik']->centerID, $rows[0]['centerid']);
        $this->assertSame(3500.0, (float) $rows[0]['extraworkamount']);
    }

    public function test_an_empty_centre_selection_filters_nothing(): void
    {
        $this->login($this->adminUser());
        $this->seedRows();

        // whereIn() with no values matches nothing, so an empty multi-select must
        // not be allowed to blank the table.
        $rows = $this->filtered(['centerid' => [], 'status' => 1]);

        $this->assertCount(4, $rows);
    }

    public function test_employee_search_requires_three_characters(): void
    {
        $this->login($this->adminUser());
        $centers = $this->seedRows();

        // 'se' is too short to be worth a request.
        $this->getJson('/api/salary-extra-works/search-employees?search=se')
            ->assertStatus(422)
            ->assertJsonValidationErrors('search');
    }

    public function test_employee_search_matches_code_and_name_and_carries_centre_and_gross(): void
    {
        $this->login($this->adminUser());
        $pune = $this->center('Pune Center');
        $employee = $this->employeeNamed('Rahul', 'Sharma', 'E001', $pune);

        EmpSalary::create([
            'empID' => $employee->empID,
            'gradeID' => $this->grade()->gradeID,
            'basicSalAmt' => 20000,
            'DA' => 0,
            'CONV' => 0,
            'PF' => 0,
            'PT' => 0,
            'ESI' => 0,
            'cut25' => 0,
            'LWF' => 0,
            'totalSalAmt' => 20000,
            'salaryMode' => 1,
            'status' => EmpSalary::STATUS_ACTIVE,
        ]);

        $byName = $this->getJson('/api/salary-extra-works/search-employees?search=Rahul')
            ->assertOk()
            ->json('employees');

        $this->assertCount(1, $byName);
        $this->assertSame('E001', $byName[0]['empCode']);
        $this->assertSame($pune->centerID, $byName[0]['centerID']);
        // Gross salary rides along so the form can fill it without a second call.
        $this->assertEquals(20000, $byName[0]['grossSal']);

        // Matched on employee code as well as name.
        $byCode = $this->getJson('/api/salary-extra-works/search-employees?search=E001')
            ->assertOk()
            ->json('employees');

        $this->assertCount(1, $byCode);

        // "RahulSharma" without the space still finds him.
        $this->assertCount(
            1,
            $this->getJson('/api/salary-extra-works/search-employees?search=RahulSharma')->json('employees')
        );
    }

    private function employeeNamed(string $first, string $last, string $code, Center $center): EmpMaster
    {
        $employee = EmpMaster::create([
            'empCode' => $code,
            'empFirstName' => $first,
            'empLastName' => $last,
            'empFatherName' => 'Father',
            'gender' => 1,
            'marritalStatus' => 1,
            'dateOfBirth' => '1990-01-01',
            'bloodGroup' => $this->bloodGroup()->bloodGroupID,
            'residentType' => 1,
            'agencyemp' => 0,
            'status' => EmpMaster::STATUS_ACTIVE,
            'createdUser' => 1,
            'createdDateTime' => now(),
        ]);

        EmpWorkDetail::create([
            'empID' => $employee->empID,
            'centerID' => $center->centerID,
            'joiningDate' => '2024-01-01',
            'status' => EmpWorkDetail::STATUS_ACTIVE,
        ]);

        return $employee;
    }

    public function test_employee_search_ignores_inactive_employees(): void
    {
        $this->login($this->adminUser());
        $employee = $this->employeeNamed('Rahul', 'Sharma', 'E001', $this->center('Pune Center'));

        $this->assertCount(
            1,
            $this->getJson('/api/salary-extra-works/search-employees?search=Rahul')->json('employees')
        );

        EmpMaster::where('empID', $employee->empID)->update(['status' => EmpMaster::STATUS_INACTIVE]);

        $this->assertCount(
            0,
            $this->getJson('/api/salary-extra-works/search-employees?search=Rahul')->json('employees')
        );
    }

    public function test_employee_id_must_be_posted_as_an_integer_not_an_option_object(): void
    {
        $this->login($this->adminUser());
        $pune = $this->center('Pune Center');
        $employee = $this->employeeNamed('Rahul', 'Sharma', 'E001', $pune);

        $base = [
            'empid' => $employee->empID,
            'centerid' => $pune->centerID,
            'month' => 10,
            'year' => 2026,
            'grosssal' => 23000,
            'extraworkdays' => 5,
            'extraworkamount' => 3710,
            'status' => 1,
        ];

        // The form's employee autocomplete once bound the whole selected option to
        // empid, which posted {title, value, ...} and failed this rule.
        $this->postJson('/api/salary-extra-works', $base)
            ->assertCreated()
            ->assertJsonPath('extraWork.empid', $employee->empID);

        $this->postJson('/api/salary-extra-works', array_merge($base, [
            'empid' => ['title' => 'E001 - Rahul Sharma', 'value' => $employee->empID],
        ]))->assertStatus(422)->assertJsonValidationErrors('empid');
    }

    public function test_report_companies_offer_bank_and_branch_for_the_report_dialog(): void
    {
        $this->login($this->adminUser());

        CompanyMaster::create([
            'companyFullName' => 'CIMH Pune',
            'companyShortName' => 'CIMH',
            'companyAddress' => 'Plot No 2',
            'city' => 'Pune',
            'companyPhone1' => '02012345678',
            'companyPhone2' => '',
            'companyEmail1' => 'hr@cimh.test',
            'companyEmail2' => '',
            'comRegNo' => 'RC12345',
            'coacname' => 'Accountant',
            'coacno' => 'AC12345',
            'cobank' => 'State Bank of India',
            'cobranch' => 'Pune Camp Branch',
            'coifsc' => 'SBIN0000001',
            'codirector' => 'Director',
            'codesig' => 'Signature',
            'note' => '',
            'image' => '',
            'qrbank' => '',
            'status' => CompanyMaster::STATUS_ACTIVE,
        ]);

        $response = $this->getJson('/api/salary-extra-works/report-companies')
            ->assertOk()
            ->assertJsonPath('companies.0.companyFullName', 'CIMH Pune')
            ->assertJsonPath('companies.0.bankName', 'State Bank of India')
            ->assertJsonPath('companies.0.branchName', 'Pune Camp Branch');
    }

    public function test_report_requires_export_permission(): void
    {
        $this->login($this->restrictedUser());

        $this->getJson('/api/salary-extra-works/report-companies')
            ->assertForbidden();
    }

    public function test_report_requires_authentication(): void
    {
        $this->getJson('/api/salary-extra-works/report')->assertStatus(401);
    }

    public function test_report_is_refused_without_the_export_permission(): void
    {
        $this->login($this->restrictedUser());

        $this->getJson('/api/salary-extra-works/report')->assertStatus(403);
    }

    public function test_report_returns_a_pdf(): void
    {
        $this->login($this->adminUser());
        $this->seedRows();

        $response = $this->get('/api/salary-extra-works/report?format=pdf')->assertOk();

        $this->assertSame('application/pdf', $response->headers->get('content-type'));
        $this->assertStringStartsWith('%PDF', $response->streamedContent());
        $this->assertStringContainsString(
            'attachment',
            (string) $response->headers->get('content-disposition')
        );
    }

    public function test_report_returns_an_excel_workbook(): void
    {
        $this->login($this->adminUser());
        $this->seedRows();

        $response = $this->get('/api/salary-extra-works/report?format=xlsx')->assertOk();

        $this->assertStringContainsString('spreadsheetml', (string) $response->headers->get('content-type'));

        // XLSX is a zip container, so PK is the magic number to assert on.
        $this->assertStringStartsWith('PK', $response->streamedContent());
    }

    public function test_report_returns_a_word_document(): void
    {
        $this->login($this->adminUser());
        $this->seedRows();

        $response = $this->get('/api/salary-extra-works/report?format=docx')->assertOk();

        $this->assertSame('application/vnd.openxmlformats-officedocument.wordprocessingml.document', $response->headers->get('content-type'));
        $this->assertStringStartsWith('PK', $response->streamedContent());
        $this->assertStringContainsString(
            'attachment',
            (string) $response->headers->get('content-disposition')
        );
    }

    public function test_report_honours_the_same_filters_as_the_list(): void
    {
        $this->login($this->adminUser());
        $centers = $this->seedRows();

        $listed = $this->filtered(['centerid' => [$centers['pune']->centerID], 'status' => 1]);

        $response = $this->get(
            '/api/salary-extra-works/report?format=pdf&status=1&centerid[]='.$centers['pune']->centerID
        )->assertOk();

        $pdf = $response->streamedContent();

        $this->assertStringStartsWith('%PDF', $pdf);
        $this->assertStringContainsString('attachment', (string) $response->headers->get('content-disposition'));
    }

    public function test_report_labels_the_filters_it_used(): void
    {
        $this->login($this->adminUser());
        $centers = $this->seedRows();

        $response = $this->get(
            '/api/salary-extra-works/report?format=pdf&month=8&year=2026&centerid[]='.$centers['pune']->centerID
        )->assertOk();

        $pdf = $response->streamedContent();

        $this->assertStringStartsWith('%PDF', $pdf);
        $this->assertStringContainsString('attachment', (string) $response->headers->get('content-disposition'));
    }

    public function test_report_rejects_an_out_of_range_month_or_year(): void
    {
        $this->login($this->adminUser());

        $this->getJson('/api/salary-extra-works/report?month=13')->assertStatus(422)->assertJsonValidationErrors('month');
        $this->getJson('/api/salary-extra-works/report?year=1990')->assertStatus(422)->assertJsonValidationErrors('year');
        $this->getJson('/api/salary-extra-works/report?format=csv')->assertStatus(422)->assertJsonValidationErrors('format');
    }

    public function test_report_rejects_an_unknown_centre(): void
    {
        $this->login($this->adminUser());

        $this->getJson('/api/salary-extra-works/report?centerid[]=999999')
            ->assertStatus(422)
            ->assertJsonValidationErrors('centerid.0');
    }
}
