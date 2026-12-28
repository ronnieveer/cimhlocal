<?php

namespace Database\Seeders;

use Database\Seeders\Concerns\SeedsDemoData;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class PatientDemoDataSeeder extends Seeder
{
    use SeedsDemoData;
    use WithoutModelEvents;

    public function run(): void
    {
        $this->seedAll();
    }

    /** @return array<string,int> */
    public function seedAll(): array
    {
        $results = [];
        foreach ($this->tableHandlers() as $key => $handler) {
            $results[$key] = $this->{$handler}();
        }

        return $results;
    }

    /** @return array<string,string> */
    public function tableHandlers(): array
    {
        return [
            'patient_master' => 'seedPatientMaster',
            'patient_family_details' => 'seedPatientFamilyDetails',
            'patient_psychiatric_details' => 'seedPatientPsychiatricDetails',
            'patient_nominee_details' => 'seedPatientNomineeDetails',
            'patient_admission' => 'seedPatientAdmission',
            'patient_admission_movement' => 'seedPatientAdmissionMovement',
            'patient_receipt_header' => 'seedPatientReceiptHeader',
            'patient_receipt_detail' => 'seedPatientReceiptDetail',
            'patient_voucher_master' => 'seedPatientVoucherMaster',
            'patient_voucher_detail' => 'seedPatientVoucherDetail',
            'patient_leaves' => 'seedPatientLeaves',
            'patient_discharge_summary' => 'seedPatientDischargeSummary',
        ];
    }

    private function context(): array
    {
        $now = now();

        return [
            'now' => $now,
            'today' => $now->toDateString(),
            'userId' => DB::table('users')->value('id') ?? 1,
            'centerId' => DB::table('center_master')->value('centerID') ?? 1,
        ];
    }

    public function seedPatientMaster(): int
    {
        $c = $this->context();

        return $this->upsertRows('patient_master', 'patientID', [[
            'patientID' => 1, 'AccountCenterID' => $c['centerId'], 'registrationNo' => 'DEMO-0001', 'srno' => 1,
            'firstAdmissionDate' => $c['today'], 'titlePrefix' => 'Mr.', 'firstName' => 'Demo', 'middleName' => 'Test', 'surname' => 'Patient',
            'patientDOB' => '1990-01-01', 'patientAge' => 36, 'patientGender' => 'Male', 'patientMarritalStatus' => 'Single',
            'currentCountry' => 'India', 'currentState' => 'Maharashtra', 'currentCity' => 'Pune', 'patientBloodGroup' => 'O+',
            'permanentAddress' => 'Demo Address', 'currentAddress' => 'Demo Address', 'permanentPincode' => 411001, 'currentPincode' => 411001,
            'permanentContactType1' => 'Mobile', 'permanentContact1' => '9000000001', 'patientEmailID' => 'demo.patient@example.com',
            'status' => 1, 'version' => 1,
        ]], $c['now']);
    }

    public function seedPatientFamilyDetails(): int
    {
        $c = $this->context();

        return $this->upsertRows('patient_family_details', 'patientFamilyDetailID', [[
            'patientFamilyDetailID' => 1, 'patientID' => 1, 'titlePrefix1' => 'Mr.', 'personName' => 'Demo Guardian', 'contactNo' => '9000000002',
            'contactPriority' => 1, 'famRelationID' => 20, 'famAddress' => 'Demo Address', 'famCity' => 'Pune', 'famPincode' => 411001,
            'famState' => 'Maharashtra', 'famCountry' => 'India', 'famMobileNo' => '9000000002', 'famFirstName' => 'Demo', 'famSurname' => 'Guardian',
            'famContactType1' => 'Mobile', 'famContactNo1' => '9000000002',
        ]], $c['now']);
    }

    public function seedPatientPsychiatricDetails(): int
    {
        $c = $this->context();

        return $this->upsertRows('patient_psychiatric_details', 'psychiatricDetailID', [[
            'psychiatricDetailID' => 1, 'psyDataPatientID' => 1, 'doctorName' => 'Dr. Demo Psychiatrist', 'durationOfIllness' => '6 months',
            'monthYear' => 'Months', 'currentSymptoms' => 'Demo symptoms', 'diagnosis' => 'Demo diagnosis', 'examinedDate' => $c['today'],
            'examinedTime' => '10:00:00', 'AMPM' => 'AM', 'psyDataRemarks' => 'Demo record',
        ]], $c['now']);
    }

    public function seedPatientNomineeDetails(): int
    {
        $c = $this->context();

        return $this->upsertRows('patient_nominee_details', 'nomineeDetailsID', [[
            'nomineeDetailsID' => 1, 'nomineePatientID' => 1, 'nomineeName' => 'Demo Nominee', 'relationID' => 20,
            'nomineeAddress' => 'Demo Address', 'nomineeMobNo' => '9000000003', 'nomineePriority' => 1, 'status' => 1,
        ]], $c['now']);
    }

    public function seedPatientAdmission(): int
    {
        $c = $this->context();

        return $this->upsertRows('patient_admission', 'admissionID', [[
            'admissionID' => 1, 'patientID' => 1, 'centerID' => $c['centerId'], 'empID' => 1, 'referedBy' => 'Self', 'doctorID' => 1,
            'referenceCharges' => 0, 'dateForDischarge' => null, 'admissionDate' => $c['today'], 'dischargeDate' => null, 'admissionStatus' => 1, 'status' => 1, 'version' => 1,
        ]], $c['now']);
    }

    public function seedPatientAdmissionMovement(): int
    {
        $c = $this->context();

        return $this->upsertRows('patient_admission_movement', 'movementID', [[
            'movementID' => 1, 'admissionID' => 1, 'centerID' => $c['centerId'], 'wardID' => 1, 'accomodationTypeID' => 1, 'admissionMoveDate' => $c['today'],
            'monthlyFees' => 10000, 'refundableDeposit' => 5000, 'nursingCharges' => 0, 'admissionFees' => 0, 'discMonthlyFees' => 0, 'discRefundableDeposit' => 0,
            'discNursingCharges' => 0, 'totalDiscount' => 0, 'totalFees' => 15000, 'remarks' => 'Demo admission', 'status' => 1, 'version' => 1,
        ]], $c['now']);
    }

    public function seedPatientReceiptHeader(): int
    {
        $c = $this->context();

        return $this->upsertRows('patient_receipt_header', 'receiptID', [[
            'receiptID' => 1, 'accountCenterID' => $c['centerId'], 'receiptSeq' => 1, 'receiptNo' => 'R-DEMO-0001', 'receiptDate' => $c['today'],
            'patientID' => 1, 'patientFamName' => 'Demo Patient', 'centerID' => $c['centerId'], 'billTypeFlag' => 1, 'paymentTypeID' => 1,
            'referenceNo' => 'DEMO-REF-001', 'referenceDate' => $c['today'], 'bankName' => 'Demo Bank', 'branchName' => 'Demo Branch', 'totalAmount' => 1000.00, 'status' => 1, 'version' => 1,
        ]], $c['now']);
    }

    public function seedPatientReceiptDetail(): int
    {
        $c = $this->context();

        return $this->upsertRows('patient_receipt_detail', 'receiptDetailID', [[
            'receiptDetailID' => 1, 'receiptID' => 1, 'receiptType' => 1, 'amount' => 1000.00, 'status' => 1, 'version' => 1,
        ]], $c['now']);
    }

    public function seedPatientVoucherMaster(): int
    {
        $c = $this->context();

        return $this->upsertRows('patient_voucher_master', 'voucherMasterID', [[
            'voucherMasterID' => 1, 'accountCenterID' => $c['centerId'], 'patientVoucherNo' => 'PV-DEMO-0001', 'singleMultiVoucherFlag' => 1,
            'accountMasterID' => 1, 'centerID' => $c['centerId'], 'voucherTypeID' => 1, 'voucherDate' => $c['today'], 'voucherTime' => '10:00:00',
            'patientID' => 1, 'payReceiveFlag' => 1, 'payReceiveAmt' => 500.00, 'TotalAmount' => 500.00, 'status' => 1, 'version' => 1,
        ]], $c['now']);
    }

    public function seedPatientVoucherDetail(): int
    {
        $c = $this->context();

        return $this->upsertRows('patient_voucher_detail', 'voucherDetailID', [[
            'voucherDetailID' => 1, 'voucherMasterID' => 1, 'voucherParticularID' => 1, 'voucherNarration' => 'Demo voucher', 'voucherAmount' => 500.00, 'status' => 1, 'version' => 1,
        ]], $c['now']);
    }

    public function seedPatientLeaves(): int
    {
        $c = $this->context();

        return $this->upsertRows('patient_leaves', 'patientLeaveID', [[
            'patientLeaveID' => 1, 'patientID' => 1, 'shiftTo' => 'Home', 'fromDate' => $c['today'], 'toDate' => $c['today'], 'remark' => 'Demo leave', 'status' => 1, 'version' => 1,
        ]], $c['now']);
    }

    public function seedPatientDischargeSummary(): int
    {
        $c = $this->context();

        return $this->upsertRows('patient_discharge_summary', 'dischargeSummaryID', [[
            'dischargeSummaryID' => 1, 'admissionID' => 1, 'RegNo' => 'DEMO-0001', 'patientID' => 1, 'admdate' => $c['today'], 'admTime' => '10:00:00',
            'dischargeSummaryDate' => $c['today'], 'dischargeTime' => '11:00:00', 'consultant' => 'Dr. Demo Physician', 'empID' => 1, 'patientAge' => 36,
            'symptoms' => 'Demo', 'finalDiagnosis' => 'Demo', 'treatmentGiven' => 'Demo', 'responseTowardsTreatment' => 'Improved',
            'axis1' => 'Demo', 'axis2' => 'Demo', 'axis3' => 'Demo', 'axis4' => 'Demo', 'axis5' => 'Demo', 'rxGiven' => 'Demo',
            'conditionAtTimeOfDcharge' => 'Stable', 'adviceOfDcharge' => 'Follow up', 'investigationReports' => 'N/A', 'drReference' => 'N/A', 'status' => 1, 'version' => 1,
        ]], $c['now']);
    }
}
