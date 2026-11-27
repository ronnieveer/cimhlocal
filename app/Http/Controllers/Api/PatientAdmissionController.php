<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\PatientAdmission;
use App\Models\PatientAdmissionMovement;
use App\Services\ActivityLogger;
use App\Services\CimhTableFilterFactory;
use App\Services\CimhTableList;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PatientAdmissionController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $builder = PatientAdmission::query()
            ->where('status', '!=', PatientAdmission::STATUS_DELETED)
            ->with(['patient' => fn ($q) => $q->select('patientID', 'firstName', 'middleName', 'surname'), 'center' => fn ($q) => $q->select('CenterID', 'CenterName'), 'modifiedBy' => fn ($q) => $q->select('id', 'user_name')]);

        $payload = CimhTableList::make($builder, [
            'primaryKey' => 'admissionID',
            'sortColumns' => [
                'admissionID' => 'admissionID',
                'patientID' => 'patientID',
                'centerID' => 'centerID',
                'admissionDate' => 'admissionDate',
                'status' => 'status',
                'createdDateTime' => 'createdDateTime',
                'modifiedDateTime' => 'modifiedDateTime',
                'modifiedUser' => 'modifiedUser',
            ],
            'defaultSort' => ['admissionID', 'desc'],
            'select' => [
                'admissionID',
                'patientID',
                'centerID',
                'empID',
                'referedBy',
                'doctorID',
                'referenceCharges',
                'dateForDischarge',
                'admissionDate',
                'dischargeDate',
                'admissionStatus',
                'status',
                'version',
                'createdUser',
                'createdDateTime',
                'modifiedUser',
                'modifiedDateTime',
            ],
            'searchable' => [],
            'filters' => CimhTableFilterFactory::make([
                'status' => ['type' => 'exact', 'column' => 'status'],
                'admissionID' => ['type' => 'text', 'column' => 'admissionID'],
                'modifiedUser' => ['type' => 'in', 'column' => 'modifiedUser'],
            ]),
        ])->respond($request);

        return response()->json($payload);
    }

    public function show(PatientAdmission $admission): JsonResponse
    {
        $admission->load(['movements.ward', 'movements.accomodationType', 'movements.center', 'patient', 'center', 'modifiedBy']);

        return response()->json(['admission' => $admission]);
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'patientID' => ['required', 'integer'],
            'centerID' => ['required', 'integer'],
            'empID' => ['nullable', 'integer'],
            'referedBy' => ['nullable', 'integer'],
            'doctorID' => ['nullable', 'integer'],
            'referenceCharges' => ['nullable', 'numeric'],
            'dateForDischarge' => ['nullable', 'date'],
            'admissionDate' => ['required', 'date'],
            'dischargeDate' => ['nullable', 'date'],
            'admissionStatus' => ['nullable', 'integer'],
            'status' => ['nullable', 'integer', 'in:0,1,2'],
            'movement' => ['nullable', 'array'],
            'movement.centerID' => ['nullable', 'integer'],
            'movement.wardID' => ['nullable', 'integer'],
            'movement.accomodationTypeID' => ['nullable', 'integer'],
            'movement.admissionMoveDate' => ['nullable', 'date'],
            'movement.monthlyFees' => ['nullable', 'numeric'],
            'movement.refundableDeposit' => ['nullable', 'numeric'],
            'movement.nursingCharges' => ['nullable', 'numeric'],
            'movement.admissionFees' => ['nullable', 'numeric'],
            'movement.discMonthlyFees' => ['nullable', 'numeric'],
            'movement.discRefundableDeposit' => ['nullable', 'numeric'],
            'movement.discNursingCharges' => ['nullable', 'numeric'],
            'movement.totalDiscount' => ['nullable', 'numeric'],
            'movement.totalFees' => ['nullable', 'numeric'],
            'movement.remarks' => ['nullable', 'string'],
        ]);

        $admission = PatientAdmission::create([
            'patientID' => $data['patientID'],
            'centerID' => $data['centerID'],
            'empID' => $data['empID'] ?? null,
            'referedBy' => $data['referedBy'] ?? null,
            'doctorID' => $data['doctorID'] ?? null,
            'referenceCharges' => $data['referenceCharges'] ?? 0,
            'dateForDischarge' => $data['dateForDischarge'] ?? null,
            'admissionDate' => $data['admissionDate'],
            'dischargeDate' => $data['dischargeDate'] ?? null,
            'admissionStatus' => $data['admissionStatus'] ?? 1,
            'status' => $data['status'] ?? 1,
            'createdUser' => $request->user()->id,
            'createdDateTime' => now(),
            'modifiedUser' => $request->user()->id,
            'modifiedDateTime' => now(),
        ]);

        if (! empty($data['movement'])) {
            $m = $data['movement'];
            PatientAdmissionMovement::create([
                'admissionID' => $admission->admissionID,
                'centerID' => $m['centerID'] ?? $data['centerID'],
                'wardID' => $m['wardID'] ?? null,
                'accomodationTypeID' => $m['accomodationTypeID'] ?? null,
                'admissionMoveDate' => $m['admissionMoveDate'] ?? $data['admissionDate'],
                'monthlyFees' => $m['monthlyFees'] ?? 0,
                'refundableDeposit' => $m['refundableDeposit'] ?? 0,
                'nursingCharges' => $m['nursingCharges'] ?? 0,
                'admissionFees' => $m['admissionFees'] ?? 0,
                'discMonthlyFees' => $m['discMonthlyFees'] ?? 0,
                'discRefundableDeposit' => $m['discRefundableDeposit'] ?? 0,
                'discNursingCharges' => $m['discNursingCharges'] ?? 0,
                'totalDiscount' => $m['totalDiscount'] ?? 0,
                'totalFees' => $m['totalFees'] ?? 0,
                'remarks' => $m['remarks'] ?? null,
                'status' => 1,
                'createdUser' => $request->user()->id,
                'createdDateTime' => now(),
                'modifiedUser' => $request->user()->id,
                'modifiedDateTime' => now(),
            ]);
        }

        ActivityLogger::record('CREATE', 'PATIENT_ADMISSION', $request->user()->id, 'patientAdmission', $admission->admissionID, 'Patient admission created.');

        $admission->refresh();
        $admission->load(['movements.ward', 'movements.accomodationType', 'movements.center', 'patient', 'center', 'modifiedBy']);

        return response()->json(['admission' => $admission], 201);
    }

    public function update(Request $request, PatientAdmission $admission): JsonResponse
    {
        $data = $request->validate([
            'patientID' => ['required', 'integer'],
            'centerID' => ['required', 'integer'],
            'empID' => ['nullable', 'integer'],
            'referedBy' => ['nullable', 'integer'],
            'doctorID' => ['nullable', 'integer'],
            'referenceCharges' => ['nullable', 'numeric'],
            'dateForDischarge' => ['nullable', 'date'],
            'admissionDate' => ['required', 'date'],
            'dischargeDate' => ['nullable', 'date'],
            'admissionStatus' => ['nullable', 'integer'],
            'status' => ['nullable', 'integer', 'in:0,1,2'],
            'version' => ['required', 'integer', 'min:1'],
            'movement' => ['nullable', 'array'],
            'movement.movementID' => ['nullable', 'integer'],
            'movement.centerID' => ['nullable', 'integer'],
            'movement.wardID' => ['nullable', 'integer'],
            'movement.accomodationTypeID' => ['nullable', 'integer'],
            'movement.admissionMoveDate' => ['nullable', 'date'],
            'movement.monthlyFees' => ['nullable', 'numeric'],
            'movement.refundableDeposit' => ['nullable', 'numeric'],
            'movement.nursingCharges' => ['nullable', 'numeric'],
            'movement.admissionFees' => ['nullable', 'numeric'],
            'movement.discMonthlyFees' => ['nullable', 'numeric'],
            'movement.discRefundableDeposit' => ['nullable', 'numeric'],
            'movement.discNursingCharges' => ['nullable', 'numeric'],
            'movement.totalDiscount' => ['nullable', 'numeric'],
            'movement.totalFees' => ['nullable', 'numeric'],
            'movement.remarks' => ['nullable', 'string'],
        ]);

        $admission->update([
            'patientID' => $data['patientID'],
            'centerID' => $data['centerID'],
            'empID' => $data['empID'] ?? $admission->empID,
            'referedBy' => $data['referedBy'] ?? $admission->referedBy,
            'doctorID' => $data['doctorID'] ?? $admission->doctorID,
            'referenceCharges' => $data['referenceCharges'] ?? $admission->referenceCharges,
            'dateForDischarge' => $data['dateForDischarge'] ?? $admission->dateForDischarge,
            'admissionDate' => $data['admissionDate'],
            'dischargeDate' => $data['dischargeDate'] ?? $admission->dischargeDate,
            'admissionStatus' => $data['admissionStatus'] ?? $admission->admissionStatus,
            'status' => $data['status'] ?? $admission->status,
            'modifiedUser' => $request->user()->id,
            'modifiedDateTime' => now(),
        ]);

        if (! empty($data['movement'])) {
            $m = $data['movement'];
            if (! empty($m['movementID'])) {
                PatientAdmissionMovement::where('movementID', $m['movementID'])->update([
                    'centerID' => $m['centerID'] ?? $admission->centerID,
                    'wardID' => $m['wardID'] ?? null,
                    'accomodationTypeID' => $m['accomodationTypeID'] ?? null,
                    'admissionMoveDate' => $m['admissionMoveDate'] ?? $admission->admissionDate,
                    'monthlyFees' => $m['monthlyFees'] ?? 0,
                    'refundableDeposit' => $m['refundableDeposit'] ?? 0,
                    'nursingCharges' => $m['nursingCharges'] ?? 0,
                    'admissionFees' => $m['admissionFees'] ?? 0,
                    'discMonthlyFees' => $m['discMonthlyFees'] ?? 0,
                    'discRefundableDeposit' => $m['discRefundableDeposit'] ?? 0,
                    'discNursingCharges' => $m['discNursingCharges'] ?? 0,
                    'totalDiscount' => $m['totalDiscount'] ?? 0,
                    'totalFees' => $m['totalFees'] ?? 0,
                    'remarks' => $m['remarks'] ?? null,
                    'modifiedUser' => $request->user()->id,
                    'modifiedDateTime' => now(),
                ]);
            } else {
                PatientAdmissionMovement::create([
                    'admissionID' => $admission->admissionID,
                    'centerID' => $m['centerID'] ?? $admission->centerID,
                    'wardID' => $m['wardID'] ?? null,
                    'accomodationTypeID' => $m['accomodationTypeID'] ?? null,
                    'admissionMoveDate' => $m['admissionMoveDate'] ?? $admission->admissionDate,
                    'monthlyFees' => $m['monthlyFees'] ?? 0,
                    'refundableDeposit' => $m['refundableDeposit'] ?? 0,
                    'nursingCharges' => $m['nursingCharges'] ?? 0,
                    'admissionFees' => $m['admissionFees'] ?? 0,
                    'discMonthlyFees' => $m['discMonthlyFees'] ?? 0,
                    'discRefundableDeposit' => $m['discRefundableDeposit'] ?? 0,
                    'discNursingCharges' => $m['discNursingCharges'] ?? 0,
                    'totalDiscount' => $m['totalDiscount'] ?? 0,
                    'totalFees' => $m['totalFees'] ?? 0,
                    'remarks' => $m['remarks'] ?? null,
                    'status' => 1,
                    'createdUser' => $request->user()->id,
                    'createdDateTime' => now(),
                    'modifiedUser' => $request->user()->id,
                    'modifiedDateTime' => now(),
                ]);
            }
        }

        ActivityLogger::record('UPDATE', 'PATIENT_ADMISSION', $request->user()->id, 'patientAdmission', $admission->admissionID, 'Patient admission updated.');

        $admission->refresh();
        $admission->load(['movements.ward', 'movements.accomodationType', 'movements.center', 'patient', 'center', 'modifiedBy']);

        return response()->json(['admission' => $admission]);
    }

    public function destroy(PatientAdmission $admission): JsonResponse
    {
        ActivityLogger::record('DELETE', 'PATIENT_ADMISSION', request()->user()->id, 'patientAdmission', $admission->admissionID, 'Patient admission soft-deleted.');

        $admission->update([
            'status' => PatientAdmission::STATUS_DELETED,
            'modifiedUser' => request()->user()->id,
            'modifiedDateTime' => now(),
        ]);

        PatientAdmissionMovement::where('admissionID', $admission->admissionID)->update([
            'status' => PatientAdmissionMovement::STATUS_INACTIVE,
        ]);

        return response()->json(['message' => 'Patient admission deleted.']);
    }
}
