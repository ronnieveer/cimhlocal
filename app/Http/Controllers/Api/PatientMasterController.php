<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\BloodGroupMaster;
use App\Models\Center;
use App\Models\CityMaster;
use App\Models\ContactTypeMaster;
use App\Models\CountryMaster;
use App\Models\EducationTypeMaster;
use App\Models\PatientFamilyDetail;
use App\Models\PatientMaster;
use App\Models\PatientNomineeDetail;
use App\Models\PatientPsychiatricDetail;
use App\Models\RelationMaster;
use App\Models\StateMaster;
use App\Models\TitlePrefixMaster;
use App\Services\ActivityLogger;
use App\Services\CimhTableFilterFactory;
use App\Services\CimhTableList;
use App\Services\OptimisticRecordUpdater;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PatientMasterController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $builder = PatientMaster::query()
            ->where('status', '!=', PatientMaster::STATUS_DELETED)
            ->with([
                'modifiedBy' => fn ($q) => $q->select('id', 'user_name'),
                'center' => fn ($q) => $q->select('centerID', 'centerName'),
                'familyDetails' => fn ($q) => $q->with(['relation' => fn ($r) => $r->select('relationID', 'relationName')])->orderBy('patientFamilyDetailID'),
            ]);

        $payload = CimhTableList::make($builder, [
            'primaryKey' => 'patientID',
            'sortColumns' => [
                'patientID' => 'patientID',
                'registrationNo' => 'registrationNo',
                'firstName' => 'firstName',
                'surname' => 'surname',
                'patientGender' => 'patientGender',
                'currentCity' => 'currentCity',
                'status' => 'status',
                'createdDateTime' => 'createdDateTime',
                'modifiedDateTime' => 'modifiedDateTime',
                'modifiedUser' => 'modifiedUser',
            ],
            'defaultSort' => ['patientID', 'desc'],
            'select' => [
                'patientID',
                'AccountCenterID',
                'registrationNo',
                'srno',
                'hospNo',
                'firstAdmissionDate',
                'titlePrefix',
                'firstName',
                'middleName',
                'surname',
                'patientDOB',
                'patientAge',
                'patientGender',
                'patientMarritalStatus',
                'currentCountry',
                'currentState',
                'currentCity',
                'patientBloodGroup',
                'permanentPincode',
                'currentPincode',
                'patientEmailID',
                'contactMethod',
                'patientEduQualification',
                'patientOccupation',
                'patientFlag',
                'flagRemarks',
                'status',
                'version',
                'createdUser',
                'createdDateTime',
                'modifiedUser',
                'modifiedDateTime',
            ],
            'searchable' => ['firstName', 'middleName', 'surname', 'hospNo', 'registrationNo', 'currentCity'],
            'filters' => CimhTableFilterFactory::make([
                'status' => ['type' => 'in', 'column' => 'status'],
                'patientID' => ['type' => 'text', 'column' => 'patientID'],
                'patientName' => ['type' => 'text', 'columns' => ['firstName', 'middleName', 'surname']],
                'patientGender' => ['type' => 'text', 'column' => 'patientGender'],
                'AccountCenterID' => ['type' => 'in', 'column' => 'AccountCenterID'],
                'modifiedUser' => ['type' => 'in', 'column' => 'modifiedUser'],
                'createdFrom' => ['type' => 'dateFrom', 'column' => 'createdDateTime'],
                'createdTo' => ['type' => 'dateTo', 'column' => 'createdDateTime'],
                'modifiedFrom' => ['type' => 'dateFrom', 'column' => 'modifiedDateTime'],
                'modifiedTo' => ['type' => 'dateTo', 'column' => 'modifiedDateTime'],
            ]),
        ])->respond($request);

        return response()->json($payload);
    }

    public function show(PatientMaster $patient): JsonResponse
    {
        $patient->load(['familyDetails', 'psychiatricDetails', 'nomineeDetails']);

        return response()->json(['patient' => $patient]);
    }

    public function store(Request $request): JsonResponse
    {
        $data = $this->validatePatient($request);

        $patient = PatientMaster::create($data + [
            'status' => $data['status'] ?? 1,
            'createdUser' => $request->user()->id,
            'createdDateTime' => now(),
            'modifiedUser' => $request->user()->id,
            'modifiedDateTime' => now(),
            'version' => 1,
        ]);

        ActivityLogger::record('CREATE', 'PATIENT_MASTER', $request->user()->id, 'patient', $patient->patientID, 'Patient created: '.$patient->firstName.' '.$patient->surname);

        $patient->refresh();

        return response()->json(['patient' => $patient], 201);
    }

    public function update(Request $request, PatientMaster $patient): JsonResponse
    {
        $data = $this->validatePatient($request, true);

        $result = app(OptimisticRecordUpdater::class)->update(
            $patient,
            [
                'AccountCenterID' => $data['AccountCenterID'] ?? $patient->AccountCenterID,
                'registrationNo' => $data['registrationNo'] ?? $patient->registrationNo,
                'srno' => $data['srno'] ?? $patient->srno,
                'hospNo' => $data['hospNo'] ?? $patient->hospNo,
                'firstAdmissionDate' => $data['firstAdmissionDate'] ?? $patient->firstAdmissionDate,
                'titlePrefix' => $data['titlePrefix'] ?? $patient->titlePrefix,
                'firstName' => $data['firstName'],
                'middleName' => $data['middleName'] ?? $patient->middleName,
                'surname' => $data['surname'],
                'patientDOB' => $data['patientDOB'] ?? $patient->patientDOB,
                'patientAge' => $data['patientAge'] ?? $patient->patientAge,
                'patientGender' => $data['patientGender'],
                'patientMarritalStatus' => $data['patientMarritalStatus'] ?? $patient->patientMarritalStatus,
                'currentCountry' => $data['currentCountry'] ?? $patient->currentCountry,
                'currentState' => $data['currentState'] ?? $patient->currentState,
                'currentCity' => $data['currentCity'] ?? $patient->currentCity,
                'patientBloodGroup' => $data['patientBloodGroup'] ?? $patient->patientBloodGroup,
                'permanentAddress' => $data['permanentAddress'] ?? $patient->permanentAddress,
                'currentAddress' => $data['currentAddress'] ?? $patient->currentAddress,
                'permanentPincode' => $data['permanentPincode'] ?? $patient->permanentPincode,
                'currentPincode' => $data['currentPincode'] ?? $patient->currentPincode,
                'permanentContactType1' => $data['permanentContactType1'] ?? $patient->permanentContactType1,
                'permanentContact1' => $data['permanentContact1'] ?? $patient->permanentContact1,
                'permanentContactType2' => $data['permanentContactType2'] ?? $patient->permanentContactType2,
                'permanentContact2' => $data['permanentContact2'] ?? $patient->permanentContact2,
                'patientEmailID' => $data['patientEmailID'] ?? $patient->patientEmailID,
                'contactMethod' => $data['contactMethod'] ?? $patient->contactMethod,
                'patientEduQualification' => $data['patientEduQualification'] ?? $patient->patientEduQualification,
                'patientOccupation' => $data['patientOccupation'] ?? $patient->patientOccupation,
                'patientFlag' => $data['patientFlag'] ?? $patient->patientFlag,
                'flagRemarks' => $data['flagRemarks'] ?? $patient->flagRemarks,
                'status' => $data['status'] ?? $patient->status,
            ],
            array_values(array_diff(array_keys($data), ['version'])),
            (int) $data['version'],
            $request->user()->id,
        );

        if ($result['conflict']) {
            return response()->json([
                'message' => 'This record was modified by another user while you were editing it. Your changes were not saved.',
                'patient' => $patient->fresh(),
            ], 409);
        }

        if (! $result['changed']) {
            return response()->json([
                'patient' => $result['record'],
                'changed' => false,
                'message' => 'No changes to save.',
            ]);
        }

        ActivityLogger::record(
            'UPDATE',
            'PATIENT_MASTER',
            $request->user()->id,
            'patient',
            $patient->patientID,
            'Patient updated: '.$patient->firstName.' '.$patient->surname,
            $result['changes']['old'] ?? [],
            $result['changes']['new'] ?? [],
        );

        return response()->json(['patient' => $result['record']]);
    }

    public function destroy(Request $request, PatientMaster $patient): JsonResponse
    {
        ActivityLogger::record('DELETE', 'PATIENT_MASTER', $request->user()->id, 'patient', $patient->patientID, 'Patient soft-deleted: '.$patient->firstName.' '.$patient->surname);

        $patient->update([
            'status' => PatientMaster::STATUS_INACTIVE,
            'modifiedUser' => $request->user()->id,
            'modifiedDateTime' => now(),
        ]);

        return response()->json(['message' => 'Patient deleted.']);
    }

    public function dependencies(): JsonResponse
    {
        return response()->json([
            'centers' => Center::query()->where('status', 1)->orderBy('centerName')->get(['centerID', 'centerName', 'companyMasterID']),
            'titlePrefixes' => TitlePrefixMaster::query()->where('status', 1)->orderBy('titleName')->get(['titleID', 'titleName']),
            'countries' => CountryMaster::query()->where('status', 1)->orderBy('countryName')->get(['countryID', 'countryName']),
            'states' => StateMaster::query()->where('status', 1)->orderBy('stateName')->get(['stateID', 'stateName']),
            'cities' => CityMaster::query()->where('status', 1)->orderBy('cityName')->get(['cityID', 'cityName']),
            'bloodGroups' => BloodGroupMaster::query()->where('status', 1)->orderBy('bloodGroupName')->get(['bloodGroupID', 'bloodGroupName']),
            'educationTypes' => EducationTypeMaster::query()->where('status', 1)->orderBy('educationTypeName')->get(['educationTypeID', 'educationTypeName']),
            'relations' => RelationMaster::query()->where('status', 1)->orderBy('relationName')->get(['relationID', 'relationName']),
            'contactTypes' => ContactTypeMaster::query()->where('status', 1)->orderBy('contactType')->get(['contactTypeID', 'contactType']),
        ]);
    }

    public function familyIndex(PatientMaster $patient): JsonResponse
    {
        return response()->json(['family' => $patient->familyDetails]);
    }

    public function familyStore(Request $request, PatientMaster $patient): JsonResponse
    {
        $validated = $request->validate([
            'family' => ['required', 'array'],
            'family.*.patientFamilyDetailID' => ['nullable', 'integer'],
            'family.*.titlePrefix1' => ['nullable', 'string'],
            'family.*.personName' => ['required', 'string'],
            'family.*.contactNo' => ['nullable', 'string'],
            'family.*.contactNo1' => ['nullable', 'string'],
            'family.*.contactPriority' => ['nullable', 'integer'],
            'family.*.famRelationID' => ['required', 'integer'],
            'family.*.famAddress' => ['required', 'string'],
            'family.*.famCity' => ['nullable', 'string'],
            'family.*.famPincode' => ['nullable', 'integer'],
            'family.*.famState' => ['nullable', 'string'],
            'family.*.famCountry' => ['nullable', 'string'],
            'family.*.famMobileNo' => ['nullable', 'string'],
            'family.*.famPhoneResi' => ['nullable', 'string'],
            'family.*.famPhoneOffice' => ['nullable', 'string'],
            'family.*.famEmailID' => ['nullable', 'string'],
            'family.*.famFirstName' => ['nullable', 'string'],
            'family.*.famFatherName' => ['nullable', 'string'],
            'family.*.famSurname' => ['nullable', 'string'],
            'family.*.famContactType1' => ['nullable', 'integer'],
            'family.*.famContactNo1' => ['nullable', 'integer'],
            'family.*.famContactType2' => ['nullable', 'integer'],
            'family.*.famContactNo2' => ['nullable', 'integer'],
        ]);

        $userId = $request->user()->id;
        $keptIds = [];

        foreach ($validated['family'] as $row) {
            $attributes = [
                'patientID' => $patient->patientID,
                'titlePrefix1' => $row['titlePrefix1'] ?? null,
                'personName' => $row['personName'],
                'contactNo' => $row['contactNo'] ?? null,
                'contactNo1' => $row['contactNo1'] ?? null,
                'contactPriority' => $row['contactPriority'] ?? 0,
                'famRelationID' => $row['famRelationID'],
                'famAddress' => $row['famAddress'],
                'famCity' => $row['famCity'] ?? null,
                'famPincode' => $row['famPincode'] ?? null,
                'famState' => $row['famState'] ?? null,
                'famCountry' => $row['famCountry'] ?? null,
                'famMobileNo' => $row['famMobileNo'] ?? null,
                'famPhoneResi' => $row['famPhoneResi'] ?? null,
                'famPhoneOffice' => $row['famPhoneOffice'] ?? null,
                'famEmailID' => $row['famEmailID'] ?? null,
                'famFirstName' => $row['famFirstName'] ?? null,
                'famFatherName' => $row['famFatherName'] ?? null,
                'famSurname' => $row['famSurname'] ?? null,
                'famContactType1' => $row['famContactType1'] ?? null,
                'famContactNo1' => $row['famContactNo1'] ?? null,
                'famContactType2' => $row['famContactType2'] ?? null,
                'famContactNo2' => $row['famContactNo2'] ?? null,
                'modifiedUser' => $userId,
                'modifiedDateTime' => now(),
            ];

            if (! empty($row['patientFamilyDetailID'])) {
                $detail = PatientFamilyDetail::where('patientFamilyDetailID', $row['patientFamilyDetailID'])
                    ->where('patientID', $patient->patientID)
                    ->first();

                if ($detail) {
                    $detail->update($attributes);
                    $keptIds[] = $detail->patientFamilyDetailID;

                    continue;
                }
            }

            $attributes['createdUser'] = $userId;
            $attributes['createdDateTime'] = now();
            $created = PatientFamilyDetail::create($attributes);
            $keptIds[] = $created->patientFamilyDetailID;
        }

        PatientFamilyDetail::where('patientID', $patient->patientID)
            ->whereNotIn('patientFamilyDetailID', $keptIds ?: [0])
            ->delete();

        return response()->json(['family' => $patient->fresh()->familyDetails]);
    }

    public function psychiatricIndex(PatientMaster $patient): JsonResponse
    {
        return response()->json(['psychiatric' => $patient->psychiatricDetails]);
    }

    public function psychiatricStore(Request $request, PatientMaster $patient): JsonResponse
    {
        $validated = $request->validate([
            'psychiatric' => ['required', 'array'],
            'psychiatric.*.psychiatricDetailID' => ['nullable', 'integer'],
            'psychiatric.*.doctorName' => ['required', 'string'],
            'psychiatric.*.durationOfIllness' => ['nullable', 'integer'],
            'psychiatric.*.monthYear' => ['nullable', 'integer'],
            'psychiatric.*.currentSymptoms' => ['required', 'string'],
            'psychiatric.*.diagnosis' => ['required', 'string'],
            'psychiatric.*.examinedDate' => ['required', 'date'],
            'psychiatric.*.examinedTime' => ['nullable', 'string'],
            'psychiatric.*.AMPM' => ['nullable', 'integer'],
            'psychiatric.*.psyDataRemarks' => ['nullable', 'string'],
        ]);

        $userId = $request->user()->id;
        $keptIds = [];

        foreach ($validated['psychiatric'] as $row) {
            $attributes = [
                'psyDataPatientID' => $patient->patientID,
                'doctorName' => $row['doctorName'],
                'durationOfIllness' => $row['durationOfIllness'] ?? 0,
                'monthYear' => $row['monthYear'] ?? 0,
                'currentSymptoms' => $row['currentSymptoms'],
                'diagnosis' => $row['diagnosis'],
                'examinedDate' => $row['examinedDate'],
                'examinedTime' => $row['examinedTime'] ?? null,
                'AMPM' => $row['AMPM'] ?? 0,
                'psyDataRemarks' => $row['psyDataRemarks'] ?? null,
                'modifiedUser' => $userId,
                'modifiedDateTime' => now(),
            ];

            if (! empty($row['psychiatricDetailID'])) {
                $detail = PatientPsychiatricDetail::where('psychiatricDetailID', $row['psychiatricDetailID'])
                    ->where('psyDataPatientID', $patient->patientID)
                    ->first();

                if ($detail) {
                    $detail->update($attributes);
                    $keptIds[] = $detail->psychiatricDetailID;

                    continue;
                }
            }

            $attributes['createdUser'] = $userId;
            $attributes['createdDateTime'] = now();
            $created = PatientPsychiatricDetail::create($attributes);
            $keptIds[] = $created->psychiatricDetailID;
        }

        PatientPsychiatricDetail::where('psyDataPatientID', $patient->patientID)
            ->whereNotIn('psychiatricDetailID', $keptIds ?: [0])
            ->delete();

        return response()->json(['psychiatric' => $patient->fresh()->psychiatricDetails]);
    }

    public function nomineeIndex(PatientMaster $patient): JsonResponse
    {
        return response()->json(['nominee' => $patient->nomineeDetails]);
    }

    public function nomineeStore(Request $request, PatientMaster $patient): JsonResponse
    {
        $validated = $request->validate([
            'nominee' => ['required', 'array'],
            'nominee.*.nomineeDetailsID' => ['nullable', 'integer'],
            'nominee.*.nomineeName' => ['required', 'string'],
            'nominee.*.relationID' => ['required', 'integer'],
            'nominee.*.nomineeAddress' => ['required', 'string'],
            'nominee.*.nomineeMobNo' => ['nullable', 'integer'],
            'nominee.*.nomineePriority' => ['nullable', 'integer'],
            'nominee.*.status' => ['nullable', 'integer'],
        ]);

        $userId = $request->user()->id;
        $keptIds = [];

        foreach ($validated['nominee'] as $row) {
            $attributes = [
                'nomineePatientID' => $patient->patientID,
                'nomineeName' => $row['nomineeName'],
                'relationID' => $row['relationID'],
                'nomineeAddress' => $row['nomineeAddress'],
                'nomineeMobNo' => $row['nomineeMobNo'] ?? null,
                'nomineePriority' => $row['nomineePriority'] ?? 0,
                'status' => $row['status'] ?? 1,
                'modifiedUser' => $userId,
                'modifiedDateTime' => now(),
            ];

            if (! empty($row['nomineeDetailsID'])) {
                $detail = PatientNomineeDetail::where('nomineeDetailsID', $row['nomineeDetailsID'])
                    ->where('nomineePatientID', $patient->patientID)
                    ->first();

                if ($detail) {
                    $detail->update($attributes);
                    $keptIds[] = $detail->nomineeDetailsID;

                    continue;
                }
            }

            $attributes['createdUser'] = $userId;
            $attributes['createdDateTime'] = now();
            $created = PatientNomineeDetail::create($attributes);
            $keptIds[] = $created->nomineeDetailsID;
        }

        PatientNomineeDetail::where('nomineePatientID', $patient->patientID)
            ->whereNotIn('nomineeDetailsID', $keptIds ?: [0])
            ->delete();

        return response()->json(['nominee' => $patient->fresh()->nomineeDetails]);
    }

    protected function validatePatient(Request $request, bool $updating = false): array
    {
        $rules = [
            'AccountCenterID' => ['nullable', 'integer'],
            'registrationNo' => ['nullable', 'string', 'max:10'],
            'srno' => ['nullable', 'string', 'max:15'],
            'hospNo' => ['nullable', 'string', 'max:20'],
            'firstAdmissionDate' => ['nullable', 'date'],
            'titlePrefix' => ['nullable', 'string'],
            'firstName' => ['required', 'string', 'max:50'],
            'middleName' => ['nullable', 'string', 'max:50'],
            'surname' => ['required', 'string', 'max:50'],
            'patientDOB' => ['nullable', 'date'],
            'patientAge' => ['nullable', 'integer'],
            'patientGender' => ['required', 'string', 'max:20'],
            'patientMarritalStatus' => ['nullable', 'string', 'max:30'],
            'currentCountry' => ['nullable', 'string', 'max:50'],
            'currentState' => ['nullable', 'string', 'max:50'],
            'currentCity' => ['nullable', 'string', 'max:50'],
            'patientBloodGroup' => ['nullable', 'string', 'max:10'],
            'permanentAddress' => ['nullable', 'string'],
            'currentAddress' => ['nullable', 'string'],
            'permanentPincode' => ['nullable', 'string', 'max:10'],
            'currentPincode' => ['nullable', 'string', 'max:10'],
            'permanentContactType1' => ['nullable', 'integer'],
            'permanentContact1' => ['nullable', 'string'],
            'permanentContactType2' => ['nullable', 'integer'],
            'permanentContact2' => ['nullable', 'string'],
            'patientEmailID' => ['nullable', 'email', 'max:300'],
            'contactMethod' => ['nullable', 'integer'],
            'patientEduQualification' => ['nullable', 'integer'],
            'patientOccupation' => ['nullable', 'string', 'max:50'],
            'patientFlag' => ['nullable', 'integer'],
            'flagRemarks' => ['nullable', 'string'],
            'status' => ['nullable', 'integer', 'in:0,1'],
        ];

        if ($updating) {
            $rules['version'] = ['required', 'integer', 'min:1'];
        }

        return $request->validate($rules);
    }
}
