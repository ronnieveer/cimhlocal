<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\PatientDischargeSummary;
use App\Services\ActivityLogger;
use App\Services\CimhTableFilterFactory;
use App\Services\CimhTableList;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class PatientDischargeSummaryController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $builder = PatientDischargeSummary::query()
            ->where('status', '!=', PatientDischargeSummary::STATUS_DELETED)
            ->with(['patient' => fn ($q) => $q->select('patientID', 'firstName', 'middleName', 'surname'), 'modifiedBy' => fn ($q) => $q->select('id', 'user_name')]);

        $payload = CimhTableList::make($builder, [
            'primaryKey' => 'dischargeSummaryID',
            'sortColumns' => [
                'dischargeSummaryID' => 'dischargeSummaryID',
                'patientID' => 'patientID',
                'admissionID' => 'admissionID',
                'dischargeSummaryDate' => 'dischargeSummaryDate',
                'status' => 'status',
                'createdDateTime' => 'createdDateTime',
                'modifiedDateTime' => 'modifiedDateTime',
                'modifiedUser' => 'modifiedUser',
            ],
            'defaultSort' => ['dischargeSummaryID', 'desc'],
            'select' => [
                'dischargeSummaryID',
                'admissionID',
                'RegNo',
                'patientID',
                'admdate',
                'admTime',
                'dischargeSummaryDate',
                'dischargeTime',
                'consultant',
                'empID',
                'patientAge',
                'symptoms',
                'finalDiagnosis',
                'treatmentGiven',
                'responseTowardsTreatment',
                'axis1',
                'axis2',
                'axis3',
                'axis4',
                'axis5',
                'rxGiven',
                'conditionAtTimeOfDcharge',
                'adviceOfDcharge',
                'investigationReports',
                'drReference',
                'status',
                'version',
                'createdUser',
                'createdDateTime',
                'modifiedUser',
                'modifiedDateTime',
            ],
            'searchable' => ['RegNo'],
            'filters' => CimhTableFilterFactory::make([
                'status' => ['type' => 'exact', 'column' => 'status'],
                'dischargeSummaryID' => ['type' => 'text', 'column' => 'dischargeSummaryID'],
                'modifiedUser' => ['type' => 'in', 'column' => 'modifiedUser'],
            ]),
        ])->respond($request);

        return response()->json($payload);
    }

    public function show(PatientDischargeSummary $summary): JsonResponse
    {
        $summary->load(['patient', 'admission', 'consultantDoctor', 'employee', 'modifiedBy']);

        return response()->json(['summary' => $summary]);
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'admissionID' => ['required', 'integer'],
            'patientID' => ['required', 'integer'],
            'RegNo' => ['nullable', 'string', 'max:20'],
            'admdate' => ['nullable', 'date'],
            'admTime' => ['nullable', 'string'],
            'dischargeSummaryDate' => ['required', 'date'],
            'dischargeTime' => ['nullable', 'string'],
            'consultant' => ['nullable', 'integer'],
            'empID' => ['nullable', 'integer'],
            'patientAge' => ['nullable', 'integer'],
            'symptoms' => ['nullable', 'string'],
            'finalDiagnosis' => ['nullable', 'string'],
            'treatmentGiven' => ['nullable', 'string'],
            'responseTowardsTreatment' => ['nullable', 'string'],
            'axis1' => ['nullable', 'string'],
            'axis2' => ['nullable', 'string'],
            'axis3' => ['nullable', 'string'],
            'axis4' => ['nullable', 'string'],
            'axis5' => ['nullable', 'string'],
            'rxGiven' => ['nullable', 'string'],
            'conditionAtTimeOfDcharge' => ['nullable', 'string'],
            'adviceOfDcharge' => ['nullable', 'string'],
            'investigationReports' => ['nullable', 'string'],
            'drReference' => ['nullable', 'string'],
            'status' => ['nullable', 'integer', 'in:0,1,2'],
        ]);

        $summary = PatientDischargeSummary::create($data + [
            'status' => $data['status'] ?? 1,
            'createdUser' => $request->user()->id,
            'createdDateTime' => now(),
            'modifiedUser' => $request->user()->id,
            'modifiedDateTime' => now(),
        ]);

        ActivityLogger::record('CREATE', 'PATIENT_DISCHARGE_SUMMARY', $request->user()->id, 'patientDischargeSummary', $summary->dischargeSummaryID, 'Discharge summary created.');

        $summary->refresh();
        $summary->load(['patient', 'admission', 'consultantDoctor', 'employee', 'modifiedBy']);

        return response()->json(['summary' => $summary], 201);
    }

    public function update(Request $request, PatientDischargeSummary $summary): JsonResponse
    {
        $data = $request->validate([
            'admissionID' => ['required', 'integer'],
            'patientID' => ['required', 'integer'],
            'RegNo' => ['nullable', 'string', 'max:20'],
            'admdate' => ['nullable', 'date'],
            'admTime' => ['nullable', 'string'],
            'dischargeSummaryDate' => ['required', 'date'],
            'dischargeTime' => ['nullable', 'string'],
            'consultant' => ['nullable', 'integer'],
            'empID' => ['nullable', 'integer'],
            'patientAge' => ['nullable', 'integer'],
            'symptoms' => ['nullable', 'string'],
            'finalDiagnosis' => ['nullable', 'string'],
            'treatmentGiven' => ['nullable', 'string'],
            'responseTowardsTreatment' => ['nullable', 'string'],
            'axis1' => ['nullable', 'string'],
            'axis2' => ['nullable', 'string'],
            'axis3' => ['nullable', 'string'],
            'axis4' => ['nullable', 'string'],
            'axis5' => ['nullable', 'string'],
            'rxGiven' => ['nullable', 'string'],
            'conditionAtTimeOfDcharge' => ['nullable', 'string'],
            'adviceOfDcharge' => ['nullable', 'string'],
            'investigationReports' => ['nullable', 'string'],
            'drReference' => ['nullable', 'string'],
            'status' => ['nullable', 'integer', 'in:0,1,2'],
            'version' => ['required', 'integer', 'min:1'],
        ]);

        $summary->update($data + [
            'modifiedUser' => $request->user()->id,
            'modifiedDateTime' => now(),
        ]);

        ActivityLogger::record('UPDATE', 'PATIENT_DISCHARGE_SUMMARY', $request->user()->id, 'patientDischargeSummary', $summary->dischargeSummaryID, 'Discharge summary updated.');

        return response()->json(['summary' => $summary->fresh(['patient', 'admission', 'consultantDoctor', 'employee', 'modifiedBy'])]);
    }

    public function destroy(PatientDischargeSummary $summary): JsonResponse
    {
        ActivityLogger::record('DELETE', 'PATIENT_DISCHARGE_SUMMARY', request()->user()->id, 'patientDischargeSummary', $summary->dischargeSummaryID, 'Discharge summary soft-deleted.');

        $summary->update([
            'status' => PatientDischargeSummary::STATUS_DELETED,
            'modifiedUser' => request()->user()->id,
            'modifiedDateTime' => now(),
        ]);

        return response()->json(['message' => 'Discharge summary deleted.']);
    }

    public function pdf(PatientDischargeSummary $summary): Response
    {
        $summary->load(['patient', 'admission', 'consultantDoctor', 'employee', 'modifiedBy']);

        $pdf = Pdf::loadView('pdf.discharge_summary', ['summary' => $summary]);

        return $pdf->download('discharge-summary-'.$summary->dischargeSummaryID.'.pdf');
    }
}
