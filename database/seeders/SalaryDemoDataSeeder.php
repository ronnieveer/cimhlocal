<?php

namespace Database\Seeders;

use App\Models\EmpAttendance;
use App\Models\EmpBankDetail;
use App\Models\EmpContactDetail;
use App\Models\EmpContractDetail;
use App\Models\EmpDocDetail;
use App\Models\EmpEducationDetail;
use App\Models\EmpExtraWork;
use App\Models\EmpFamilyDetail;
use App\Models\EmpMaster;
use App\Models\EmpOtherDeduction;
use App\Models\EmpPfdDetail;
use App\Models\EmpSalary;
use App\Models\EmpSalaryRemark;
use App\Models\EmpSeperation;
use App\Models\EmpWorkDetail;
use App\Models\LeaveApplicationDetail;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Demo payroll data so every Salary screen has realistic rows immediately:
 * four employees (full master + sub-detail tabs) plus sample extra-work,
 * salary, attendance, deduction, remark, leave, separation and monthly salary
 * entries referencing the seeded employees. Idempotent per employee code.
 */
class SalaryDemoDataSeeder extends Seeder
{
    use WithoutModelEvents;

    public function run(): void
    {
        foreach ($this->employees() as $employee) {
            $this->seedEmployee($employee);
        }

        $this->command?->info('Salary demo data seeded.');
    }

    private function employees(): array
    {
        return [
            [
                'empCode' => 'DM0001',
                'empFirstName' => 'Ramesh',
                'empLastName' => 'Kumar',
                'empFatherName' => 'Suresh',
                'empMotherName' => 'Kamla',
                'gender' => 1,
                'marritalStatus' => 2,
                'dateOfBirth' => '1985-06-15',
                'dateOfMarriage' => '2010-02-01',
                'spouseName' => 'Sunita',
                'bloodGroup' => '7',
                'adharNo' => '1234-5678-9012',
                'panNo' => 'ABCDE1234F',
                'qualification' => 4,
                'drivingLicenseNo' => 'MH12-2008-4567',
                'residentType' => 1,
                'agencyemp' => 0,
                'contact' => [
                    'mobNo1' => 9822011223,
                    'mobNo2' => 9822011224,
                    'residenceNo1' => 20112233,
                    'emailID1' => 'ramesh.kumar@cimh.local',
                    'stateID' => 21,
                    'city' => 'Pune',
                    'currentAddress' => 'Flat 12, Shanti Apartments, Kothrud',
                    'permanentAddress' => 'House 45, Shivaji Nagar',
                    'currentPincode' => 411038,
                    'permanentPincode' => 411005,
                ],
                'bank' => [
                    'bankName' => 1,
                    'bankBranch' => 'Kothrud',
                    'IFSCCode' => 'HDFC0000123',
                    'bankAccNo' => '50200012345678',
                ],
                'work' => [
                    'centerID' => 2,
                    'companyMasterID' => 1,
                    'agencyID' => null,
                    'gradeID' => 3,
                    'departmentID' => 5,
                    'designationID' => 9,
                    'joiningDate' => '2018-07-01',
                ],
                'pf' => [
                    'UANNo' => '101234567890',
                    'PFEnrollmentDate' => '2018-08-01',
                ],
                'contracts' => [
                    [
                        'contractDate' => '2018-07-01',
                        'contractType' => 1,
                        'contractStartDate' => '2018-07-01',
                        'contractEndDate' => '2020-06-30',
                        'incrementDate' => '2019-07-01',
                        'isIncrement' => 1,
                        'probationPeriod' => 6,
                        'monthYear' => 7,
                        'remark' => 'Initial contract',
                        'addCLflag' => 1,
                        'allowCL' => 1,
                        'isContinueContract' => 1,
                    ],
                    [
                        'contractDate' => '2020-07-01',
                        'contractType' => 2,
                        'contractStartDate' => '2020-07-01',
                        'contractEndDate' => '2024-06-30',
                        'isIncrement' => 1,
                        'addCLflag' => 1,
                        'allowCL' => 1,
                        'isContinueContract' => 1,
                    ],
                ],
                'education' => [
                    ['educationTypeID' => 4, 'instituteName' => 'University of Pune', 'location' => 'Pune'],
                    ['educationTypeID' => 5, 'instituteName' => 'ICMAI', 'location' => 'Pune'],
                ],
                'docs' => [
                    ['docTypeID' => 1, 'docName' => 'Aadhaar Card'],
                    ['docTypeID' => 4, 'docName' => 'PAN Card'],
                ],
                'family' => [
                    ['personFullName' => 'Kamla Kumari', 'relationID' => 20, 'address' => 'Shivaji Nagar, Pune', 'mobileNo' => 9823011223],
                    ['personFullName' => 'Priya Kumar', 'relationID' => 34, 'address' => 'Kothrud, Pune', 'mobileNo' => 9823011224],
                ],
            ],
            [
                'empCode' => 'DM0002',
                'empFirstName' => 'Sunita',
                'empLastName' => 'Patil',
                'empFatherName' => 'Digambar',
                'empMotherName' => 'Shanta',
                'gender' => 2,
                'marritalStatus' => 2,
                'dateOfBirth' => '1990-03-22',
                'dateOfMarriage' => '2015-05-20',
                'spouseName' => 'Vijay',
                'bloodGroup' => '1',
                'adharNo' => '2345-6789-0123',
                'panNo' => 'FGHIJ5678K',
                'qualification' => 2,
                'residentType' => 2,
                'agencyemp' => 1,
                'contact' => [
                    'mobNo1' => 9922334455,
                    'emailID1' => 'sunita.patil@cimh.local',
                    'stateID' => 21,
                    'city' => 'Warje',
                    'currentAddress' => 'Sector 3, Warje',
                    'permanentAddress' => 'Village Kolhewadi',
                    'currentPincode' => 411058,
                    'permanentPincode' => 412207,
                ],
                'bank' => [
                    'bankName' => 4,
                    'bankBranch' => 'Warje',
                    'IFSCCode' => 'UBIN0551234',
                    'bankAccNo' => '43102011223344',
                ],
                'work' => [
                    'centerID' => 3,
                    'companyMasterID' => 1,
                    'agencyID' => 1,
                    'gradeID' => 2,
                    'departmentID' => 3,
                    'designationID' => 4,
                    'joiningDate' => '2019-02-11',
                ],
                'pf' => [
                    'UANNo' => '101345678901',
                    'PFEnrollmentDate' => '2019-03-01',
                ],
                'contracts' => [
                    [
                        'contractDate' => '2019-02-11',
                        'contractType' => 1,
                        'contractStartDate' => '2019-02-11',
                        'contractEndDate' => '2023-02-10',
                        'isIncrement' => 1,
                        'probationPeriod' => 3,
                        'monthYear' => 2,
                        'remark' => 'Agency placement',
                        'addCLflag' => 1,
                        'allowCL' => 1,
                        'isContinueContract' => 1,
                    ],
                ],
                'education' => [
                    ['educationTypeID' => 2, 'instituteName' => 'Maharashtra Board', 'location' => 'Pune'],
                ],
                'docs' => [
                    ['docTypeID' => 1, 'docName' => 'Aadhaar Card'],
                ],
                'family' => [
                    ['personFullName' => 'Shanta Patil', 'relationID' => 20, 'address' => 'Kolhewadi', 'mobileNo' => 9923445566],
                ],
            ],
            [
                'empCode' => 'DM0003',
                'empFirstName' => 'Vijay',
                'empLastName' => 'Deshmukh',
                'empFatherName' => 'Ramrao',
                'empMotherName' => 'Asha',
                'gender' => 1,
                'marritalStatus' => 1,
                'dateOfBirth' => '1995-11-08',
                'bloodGroup' => '3',
                'adharNo' => '3456-7890-1234',
                'panNo' => 'KLMNO9012L',
                'qualification' => 3,
                'residentType' => 1,
                'agencyemp' => 0,
                'contact' => [
                    'mobNo1' => 9811112233,
                    'emailID1' => 'vijay.deshmukh@cimh.local',
                    'stateID' => 21,
                    'city' => 'Yewalewadi',
                    'currentAddress' => 'Staff Quarters, Yewalewadi',
                    'currentPincode' => 412308,
                ],
                'work' => [
                    'centerID' => 7,
                    'companyMasterID' => 1,
                    'gradeID' => 2,
                    'departmentID' => 8,
                    'designationID' => 7,
                    'joiningDate' => '2021-04-12',
                ],
                'education' => [
                    ['educationTypeID' => 3, 'instituteName' => 'MSBTE', 'location' => 'Pune'],
                ],
            ],
            [
                'empCode' => 'DM0004',
                'empFirstName' => 'Kavita',
                'empLastName' => 'Nair',
                'empFatherName' => 'Gopalan',
                'empMotherName' => 'Lakshmi',
                'gender' => 2,
                'marritalStatus' => 3,
                'dateOfBirth' => '1980-01-30',
                'bloodGroup' => '5',
                'adharNo' => '4567-8901-2345',
                'panNo' => 'PQRST3456M',
                'qualification' => 5,
                'residentType' => 2,
                'agencyemp' => 0,
                'contact' => [
                    'mobNo1' => 9899887766,
                    'emailID1' => 'kavita.nair@cimh.local',
                    'stateID' => 11,
                    'city' => 'Margao',
                    'currentAddress' => 'House 8, Fatorda',
                    'permanentAddress' => 'House 8, Fatorda',
                    'currentPincode' => 403602,
                    'permanentPincode' => 403602,
                ],
                'bank' => [
                    'bankName' => 2,
                    'bankBranch' => 'Margao',
                    'IFSCCode' => 'FDRL0001234',
                    'bankAccNo' => '11223344556',
                ],
                'work' => [
                    'centerID' => 4,
                    'companyMasterID' => 1,
                    'gradeID' => 3,
                    'departmentID' => 1,
                    'designationID' => 5,
                    'joiningDate' => '2016-09-01',
                ],
                'pf' => [
                    'UANNo' => '101456789012',
                    'PFEnrollmentDate' => '2016-10-01',
                ],
                'contracts' => [
                    [
                        'contractDate' => '2016-09-01',
                        'contractType' => 2,
                        'contractStartDate' => '2016-09-01',
                        'contractEndDate' => '2025-08-31',
                        'isIncrement' => 1,
                        'addCLflag' => 1,
                        'allowCL' => 1,
                        'isContinueContract' => 1,
                    ],
                ],
                'education' => [
                    ['educationTypeID' => 5, 'instituteName' => 'University of Goa', 'location' => 'Goa'],
                ],
                'docs' => [
                    ['docTypeID' => 5, 'docName' => 'Voter ID'],
                    ['docTypeID' => 2, 'docName' => 'Passport'],
                ],
                'family' => [
                    ['personFullName' => 'Lakshmi Amma', 'relationID' => 20, 'address' => 'Margao', 'mobileNo' => 9899776655],
                ],
            ],
        ];
    }

    private function seedEmployee(array $data): void
    {
        if (EmpMaster::query()->where('empCode', $data['empCode'])->exists()) {
            return;
        }

        $employee = EmpMaster::create([
            'empCode' => $data['empCode'],
            'empFirstName' => $data['empFirstName'],
            'empLastName' => $data['empLastName'],
            'empFatherName' => $data['empFatherName'],
            'empMotherName' => $data['empMotherName'] ?? null,
            'gender' => $data['gender'],
            'marritalStatus' => $data['marritalStatus'],
            'dateOfBirth' => $data['dateOfBirth'],
            'dateOfMarriage' => $data['dateOfMarriage'] ?? null,
            'spouseName' => $data['spouseName'] ?? null,
            'bloodGroup' => (string) $data['bloodGroup'],
            'adharNo' => $data['adharNo'],
            'panNo' => $data['panNo'] ?? null,
            'qualification' => $data['qualification'] ?? null,
            'drivingLicenseNo' => $data['drivingLicenseNo'] ?? null,
            'residentType' => $data['residentType'],
            'agencyemp' => $data['agencyemp'],
            'status' => EmpMaster::STATUS_ACTIVE,
            'createdUser' => 1,
            'modifiedUser' => 1,
        ]);

        if (isset($data['contact'])) {
            EmpContactDetail::create($data['contact'] + ['empID' => $employee->empID, 'status' => 1, 'createdUser' => 1, 'modifiedUser' => 1]);
        }

        if (isset($data['bank'])) {
            EmpBankDetail::create($data['bank'] + ['empID' => $employee->empID, 'status' => 1, 'createdUser' => 1, 'modifiedUser' => 1]);
        }

        if (isset($data['work'])) {
            EmpWorkDetail::create($data['work'] + ['empID' => $employee->empID, 'status' => 1, 'createdUser' => 1, 'modifiedUser' => 1]);
        }

        if (isset($data['pf'])) {
            EmpPfdDetail::create($data['pf'] + ['empID' => $employee->empID, 'status' => 1, 'createdUser' => 1, 'modifiedUser' => 1]);
        }

        foreach ($data['contracts'] ?? [] as $contract) {
            EmpContractDetail::create($contract + ['empID' => $employee->empID, 'status' => 1, 'createdUser' => 1, 'modifiedUser' => 1]);
        }

        foreach ($data['education'] ?? [] as $row) {
            EmpEducationDetail::create($row + ['empID' => $employee->empID, 'status' => 1, 'createdUser' => 1, 'modifiedUser' => 1]);
        }

        foreach ($data['docs'] ?? [] as $row) {
            EmpDocDetail::create($row + ['empID' => $employee->empID, 'status' => 1, 'createdUser' => 1, 'modifiedUser' => 1]);
        }

        foreach ($data['family'] ?? [] as $row) {
            EmpFamilyDetail::create($row + ['empID' => $employee->empID, 'status' => 1, 'createdUser' => 1, 'modifiedUser' => 1]);
        }

        $this->seedSalaryForms($employee->empID, $data['empCode']);
    }

    private function seedSalaryForms(int $empID, string $empCode): void
    {
        $gradeID = EmpWorkDetail::query()->where('empID', $empID)->value('gradeID') ?? 2;
        $contractID = EmpContractDetail::query()->where('empID', $empID)->orderBy('empContractDetailID')->value('empContractDetailID') ?? null;

        if (EmpSalary::query()->where('empID', $empID)->doesntExist()) {
            $salary = EmpSalary::create([
                'empID' => $empID,
                'gradeID' => $gradeID,
                'basicSalAmt' => 18000.00,
                'DA' => 9000.00,
                'CONV' => 1200.00,
                'PF' => 1800,
                'PT' => 200,
                'ESI' => 0,
                'cut25' => 0,
                'LWF' => 0,
                'totalSalAmt' => 28200.00,
                'salaryMode' => 1,
                'status' => 1,
                'createdUser' => 1,
                'modifiedUser' => 1,
            ]);
        } else {
            $salary = EmpSalary::query()->where('empID', $empID)->first();
        }

        if (EmpExtraWork::query()->where('empid', $empID)->doesntExist()) {
            EmpExtraWork::create([
                'empid' => $empID,
                'centerid' => 2,
                'month' => 8,
                'year' => 2026,
                'grosssal' => 28000.00,
                'extraworkdays' => 2.00,
                'extraworkamount' => 2000.00,
                'remarks' => "Extra work days for $empCode",
                'status' => 1,
                'createdUser' => 1,
                'modifiedUser' => 1,
            ]);
        }

        if (EmpAttendance::query()->where('empID', $empID)->doesntExist()) {
            $attendance = EmpAttendance::create([
                'empID' => $empID,
                'fromDate' => '2026-08-01',
                'lateMarks' => 1,
                'remark' => "August attendance for $empCode",
                'status' => 1,
                'createdUser' => 1,
                'modifiedUser' => 1,
            ]);

            DB::table('emp_attendance_details')->insert([
                ['empID' => $empID, 'date' => '2026-08-01', 'InTime' => '09:15', 'OutTime' => '17:30', 'isLate' => 1, 'status' => 1, 'createdUser' => 1, 'createdDateTime' => now(), 'modifiedUser' => 1, 'modifiedDateTime' => now()],
                ['empID' => $empID, 'date' => '2026-08-02', 'InTime' => '09:00', 'OutTime' => '17:15', 'isLate' => 0, 'status' => 1, 'createdUser' => 1, 'createdDateTime' => now(), 'modifiedUser' => 1, 'modifiedDateTime' => now()],
            ]);
        }

        if (EmpOtherDeduction::query()->where('empID', $empID)->doesntExist()) {
            EmpOtherDeduction::create([
                'empID' => $empID,
                'deductionDate' => '2026-08-15',
                'amount' => 500.00,
                'remark' => 'Advance recovery',
                'status' => 1,
                'createdUser' => 1,
                'modifiedUser' => 1,
            ]);
        }

        if (EmpSalaryRemark::query()->where('empID', $empID)->doesntExist()) {
            EmpSalaryRemark::create([
                'empID' => $empID,
                'date' => '2026-08-31',
                'month' => '08',
                'year' => '2026',
                'remarks' => 'Salary processed with increment for August 2026',
                'status' => 1,
                'createdUser' => 1,
                'modifiedUser' => 1,
            ]);
        }

        if (LeaveApplicationDetail::query()->where('empID', $empID)->doesntExist()) {
            $leaveApp = LeaveApplicationDetail::create([
                'empID' => $empID,
                'leaveTypeID' => 2,
                'fromDate' => '2026-09-10',
                'toDate' => '2026-09-12',
                'totalLeaves' => 3,
                'leaveDays' => 3.0,
                'pendingCL' => 8.0,
                'clGiven' => 3.0,
                'noOfDays' => 3.0,
                'remark' => 'Family function',
                'status' => 1,
                'createdUser' => 1,
                'modifiedUser' => 1,
            ]);

            DB::table('leave_details')->insert([
                ['leaveAppID' => $leaveApp->leaveAppID, 'empID' => $empID, 'leaveTypeID' => 2, 'leaveDate' => '2026-09-10', 'leaveDay' => 1.0, 'CLGiven' => 1.0, 'noOfDay' => 1.0, 'status' => 1, 'createdUser' => 1, 'createdDateTime' => now(), 'modifiedUser' => 1, 'modifiedDateTime' => now()],
                ['leaveAppID' => $leaveApp->leaveAppID, 'empID' => $empID, 'leaveTypeID' => 2, 'leaveDate' => '2026-09-11', 'leaveDay' => 1.0, 'CLGiven' => 1.0, 'noOfDay' => 1.0, 'status' => 1, 'createdUser' => 1, 'createdDateTime' => now(), 'modifiedUser' => 1, 'modifiedDateTime' => now()],
                ['leaveAppID' => $leaveApp->leaveAppID, 'empID' => $empID, 'leaveTypeID' => 2, 'leaveDate' => '2026-09-12', 'leaveDay' => 1.0, 'CLGiven' => 1.0, 'noOfDay' => 1.0, 'status' => 1, 'createdUser' => 1, 'createdDateTime' => now(), 'modifiedUser' => 1, 'modifiedDateTime' => now()],
            ]);
        }

        if (EmpSeperation::query()->where('empID', $empID)->doesntExist() && $contractID !== null) {
            EmpSeperation::create([
                'empID' => $empID,
                'contractDetailD' => $contractID,
                'totalSalary' => 28000.00,
                'percentage' => 5.0,
                'amountCharged' => 1400.00,
                'isSettled' => 0,
                'remarks' => 'Notice period as per contract',
                'status' => 1,
                'createdUser' => 1,
                'modifiedUser' => 1,
            ]);
        }

        if (DB::table('monthly_salary_transaction_master')->where('empID', $empID)->doesntExist()) {
            DB::table('monthly_salary_transaction_master')->insert([
                'empID' => $empID,
                'empSalMasterID' => $salary->empSalMasterID,
                'month' => 8,
                'year' => 2026,
                'salaryDate' => '2026-08-31',
                'salCreatedDate' => '2026-08-31',
                'monthDays' => 31,
                'basicSalAmt' => 18000.00,
                'DA' => 9000.00,
                'CONV' => 1200.00,
                'totalLeaves' => 0.00,
                'clGiven' => 0.0,
                'workingDays' => 29.0,
                'leaveDeduction' => 0.0,
                'totalLateMarks' => 1,
                'lateMarksDeduction' => 100.00,
                'grossSal' => 28200.00,
                'PFAmt' => 1800.00,
                'PTAmt' => 200.00,
                'esic' => 0.00,
                'AdvCuttingAmt' => 0.00,
                'AutoAdvCuttingAmt' => 0.00,
                'otherDeduction' => 0.00,
                'LWF' => 0,
                'remainingCLAdd' => 0.0,
                'CLDaySal' => 0.00,
                'extraCash' => 0.00,
                'netSal' => 26100.00,
                'salarystatus' => 1,
                'salaryRemaks' => 'August 2026 salary',
                'remarkStatus' => 1,
                'status' => 1,
                'createdUser' => 1,
                'createdDateTime' => now(),
                'modifiedUser' => 1,
                'modifiedDateTime' => now(),
            ]);
        }
    }
}
