<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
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
use App\Models\EmpBankDetail;
use App\Models\EmpContactDetail;
use App\Models\EmpContractDetail;
use App\Models\EmpDocDetail;
use App\Models\EmpDocFile;
use App\Models\EmpEducationDetail;
use App\Models\EmpFamilyDetail;
use App\Models\EmpMaster;
use App\Models\EmpPfdDetail;
use App\Models\EmpSalary;
use App\Models\EmpWorkDetail;
use App\Models\GradeMaster;
use App\Models\RelationMaster;
use App\Models\StateMaster;
use App\Services\ActivityLogger;
use App\Services\AppSettings;
use App\Services\CimhTableFilterFactory;
use App\Services\CimhTableList;
use App\Services\EmpAccountMasterSyncer;
use App\Services\EmpSalaryProvisioner;
use App\Services\OptimisticRecordUpdater;
use App\Services\PermissionService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class SalaryEmployeeController extends Controller
{
    // Employee documents are sensitive, so they live on the private disk rather
    // than under public/storage (a web junction served with no authorisation at
    // all, which is what the company logo uses). Nothing here is reachable except
    // through downloadDocFile, which sits behind the module permission.
    private const DOC_FILE_DISK = 'local';

    private const DOC_FILE_MAX_KB = 10240;

    private const DOC_FILE_EXTENSIONS = ['jpg', 'jpeg', 'png', 'pdf'];

    private const DOC_FILE_MIME_TYPES = ['image/jpeg', 'image/png', 'application/pdf'];

    private const DATE_FIELDS = [
        'dateOfBirth', 'dateOfMarriage',
    ];

    private const CHILD_DATE_FIELDS = [
        'EmpContactDetail' => [],
        'EmpBankDetail' => [],
        'EmpWorkDetail' => ['joiningDate'],
        'EmpPfdDetail' => ['PFEnrollmentDate'],
        'EmpContractDetail' => ['contractDate', 'contractStartDate', 'contractEndDate', 'incrementDate', 'contractRenewalDate', 'lastWorkingDate'],
        'EmpSalary' => ['effectiveFrom'],
        'EmpDocDetail' => [],
        'EmpEducationDetail' => [],
        'EmpFamilyDetail' => [],
    ];

    public function index(Request $request): JsonResponse
    {
        $builder = EmpMaster::query()
            ->where('status', '!=', EmpMaster::STATUS_DELETED)
            ->with([
                'modifiedBy' => fn ($q) => $q->select('id', 'user_name'),
                'workDetails' => fn ($q) => $q->select('empWorkDetailID', 'empID', 'centerID', 'departmentID', 'designationID', 'joiningDate'),
                'contactDetails' => fn ($q) => $q->select('empContactDetailID', 'empID', 'emailID1', 'mobNo1'),
            ]);

        $payload = CimhTableList::make($builder, [
            'primaryKey' => 'empID',
            'sortColumns' => [
                'empID' => 'empID',
                'empCode' => 'empCode',
                'empFirstName' => 'empFirstName',
                'empLastName' => 'empLastName',
                'dateOfBirth' => 'dateOfBirth',
                'status' => 'status',
                'modifiedDateTime' => 'modifiedDateTime',
            ],
            'defaultSort' => ['empID', 'desc'],
            'select' => [
                'empID',
                'empCode',
                'empFirstName',
                'empLastName',
                'empFatherName',
                'dateOfBirth',
                'gender',
                'marritalStatus',
                'bloodGroup',
                'qualification',
                'residentType',
                'agencyemp',
                'status',
                'version',
                'createdUser',
                'createdDateTime',
                'modifiedUser',
                'modifiedDateTime',
            ],
            'searchable' => ['empCode', 'empFirstName', 'empLastName', 'empFatherName'],
            'filters' => array_merge(
                CimhTableFilterFactory::make([
                    'status' => ['type' => 'exact', 'column' => 'status'],
                    'empID' => ['type' => 'text', 'column' => 'empID'],
                    'employee' => ['type' => 'text', 'columns' => ['empCode', 'empFirstName', 'empLastName']],
                    'modifiedUser' => ['type' => 'in', 'column' => 'modifiedUser'],
                ]),
                [
                    'centerID' => fn ($q, $value) => self::filterWorkDetail($q, 'centerID', $value),
                    'departmentID' => fn ($q, $value) => self::filterWorkDetail($q, 'departmentID', $value),
                    'designationID' => fn ($q, $value) => self::filterWorkDetail($q, 'designationID', $value),
                    'joiningDateFrom' => fn ($q, $value) => self::filterJoiningDate($q, '>=', $value),
                    'joiningDateTo' => fn ($q, $value) => self::filterJoiningDate($q, '<=', $value),
                ],
            ),
        ])->respond($request);

        // EmpWorkDetail casts joiningDate to a date, and Eloquent serializes a
        // date cast as app-timezone midnight converted to UTC - one day EARLIER
        // in Asia/Kolkata (2016-09-01 becomes "2016-08-31T18:30:00.000000Z").
        // Expose the stored Y-m-d value on the list row instead, so the table
        // shows the real joining date.
        $payload['data'] = $payload['data']->map(function (EmpMaster $employee) {
            $employee->setAttribute(
                'joiningDate',
                $employee->workDetails->first()?->getRawOriginal('joiningDate')
            );

            return $employee;
        });

        return response()->json($payload);
    }

    private static function filterWorkDetail(Builder $q, string $column, mixed $value): void
    {
        foreach ((array) $value as $item) {
            if ($item === null || $item === '') {
                continue;
            }

            $q->whereHas('workDetails', fn (Builder $wq) => $wq->where($column, (int) $item));
        }
    }

    private static function filterJoiningDate(Builder $q, string $operator, mixed $value): void
    {
        foreach ((array) $value as $item) {
            if ($item === null || $item === '') {
                continue;
            }

            $q->whereHas('workDetails', fn (Builder $wq) => $wq->where('joiningDate', $operator, $item));
        }
    }

    /**
     * Lightweight employee choices for advance forms. Any user who can open
     * either advance screen may load the list; the full employee master stays
     * behind its own can:read,salary-emp-details gate.
     */
    public function options(Request $request): JsonResponse
    {
        $permissions = app(PermissionService::class);
        $user = $request->user();

        if (! $permissions->can($user, 'read', 'adv-scheduling')
            && ! $permissions->can($user, 'read', 'emp-adv-return-voucher')) {
            abort(403);
        }

        $employees = EmpMaster::query()
            ->where('status', EmpMaster::STATUS_ACTIVE)
            ->orderBy('empFirstName')
            ->orderBy('empLastName')
            ->orderBy('empID')
            ->get(['empID', 'empCode', 'empFirstName', 'empLastName']);

        return response()->json(['employees' => $employees]);
    }

    public function show(Request $request, EmpMaster $employee): JsonResponse
    {
        return response()->json(['employee' => $this->payload($employee, $request)]);
    }

    public function store(Request $request): JsonResponse
    {
        $data = $this->validated($request, false);

        $settings = app(AppSettings::class);

        // empCode is generated, never accepted from the client: the code is the
        // Application Settings "Emp Initial Code" prefix plus the empID, and the
        // empID only exists once the row is inserted. The INSERT therefore lands
        // with a random placeholder (empCode is NOT NULL) and is immediately
        // replaced by the real code in the same transaction, so a failure can
        // never leave a placeholder behind.
        $employee = DB::transaction(function () use ($data, $settings, $request) {
            $employee = EmpMaster::create([
                'empCode' => $settings->temporaryEmployeeCode(),
                'empFirstName' => $data['empFirstName'],
                'empLastName' => $data['empLastName'] ?? '',
                'empFatherName' => $data['empFatherName'] ?? '',
                'empMotherName' => $data['empMotherName'] ?? null,
                'gender' => $data['gender'],
                'marritalStatus' => $data['marritalStatus'],
                'dateOfBirth' => $data['dateOfBirth'],
                'dateOfMarriage' => $data['dateOfMarriage'] ?? null,
                'spouseName' => $data['spouseName'] ?? null,
                'bloodGroup' => (string) $data['bloodGroup'],
                'adharNo' => $data['adharNo'] ?? null,
                'panNo' => $data['panNo'] ?? null,
                'qualification' => $data['qualification'] ?? null,
                'drivingLicenseNo' => $data['drivingLicenseNo'] ?? null,
                'residentType' => $data['residentType'],
                'agencyemp' => $data['agencyemp'] ?? 0,
                'status' => $data['status'] ?? EmpMaster::STATUS_ACTIVE,
            ]);

            $employee->forceFill(['empCode' => $settings->employeeCode((int) $employee->empID)])->save();

            $this->syncChildren($data, (int) $employee->empID);

            // The legacy employee insert called sp_updateaccountmaster, and its
            // work save then stamped the posting centre onto that ledger row.
            app(EmpAccountMasterSyncer::class)->syncEmployee($employee, $request->user());

            // Inside the transaction, so the employee and the salary row it implies
            // can never end up out of step with each other.
            app(EmpSalaryProvisioner::class)->provision($employee, $request->user());

            return $employee;
        });

        ActivityLogger::record('CREATE', 'EMP_MASTER', $request->user()->id, 'emp_master', $employee->empID, 'Employee '.$employee->empCode.' created');

        return response()->json(['employee' => $this->payload($employee, $request)], 201);
    }

    public function update(Request $request, EmpMaster $employee): JsonResponse
    {
        $data = $this->validated($request, true);

        $result = app(OptimisticRecordUpdater::class)->update(
            $employee,
            [
                'empFirstName' => $data['empFirstName'],
                'empLastName' => $data['empLastName'] ?? '',
                'empFatherName' => $data['empFatherName'] ?? '',
                'empMotherName' => $data['empMotherName'] ?? $employee->empMotherName,
                'gender' => $data['gender'],
                'marritalStatus' => $data['marritalStatus'],
                'dateOfBirth' => $data['dateOfBirth'],
                'dateOfMarriage' => $data['dateOfMarriage'] ?? $employee->dateOfMarriage,
                'spouseName' => $data['spouseName'] ?? $employee->spouseName,
                'bloodGroup' => (string) $data['bloodGroup'],
                'adharNo' => $data['adharNo'] ?? $employee->adharNo,
                'panNo' => $data['panNo'] ?? $employee->panNo,
                'qualification' => $data['qualification'] ?? $employee->qualification,
                'drivingLicenseNo' => $data['drivingLicenseNo'] ?? $employee->drivingLicenseNo,
                'residentType' => $data['residentType'],
                'agencyemp' => $data['agencyemp'] ?? $employee->agencyemp,
                'status' => $data['status'] ?? $employee->status,
            ],
            // empCode is intentionally absent: the generated code is immutable.
            ['empFirstName', 'empLastName', 'empFatherName', 'empMotherName', 'gender', 'marritalStatus', 'dateOfBirth', 'dateOfMarriage', 'spouseName', 'bloodGroup', 'adharNo', 'panNo', 'qualification', 'drivingLicenseNo', 'residentType', 'agencyemp', 'status'],
            (int) $data['version'],
            $request->user()->id,
        );

        if ($result['conflict']) {
            return response()->json([
                'message' => 'This record was modified by another user while you were editing it. Your changes were not saved.',
                'employee' => $this->payload($employee->fresh(), $request),
            ], 409);
        }

        $this->syncChildren($data, $employee->empID);

        // The centre comes from the work row just written, mirroring the legacy
        // work update's account_master.AccountCenterID rewrite.
        app(EmpAccountMasterSyncer::class)->syncWorkCenter($employee->fresh(), $request->user());

        // After syncChildren, because the grade comes from the work posting that
        // sync writes. syncStatus and syncGrade both no-op when nothing relevant
        // moved, and syncGrade leaves a hand-negotiated salary alone.
        $provisioner = app(EmpSalaryProvisioner::class);

        $provisioner->provision($employee, $request->user());
        $provisioner->syncGrade($employee, $request->user());
        $provisioner->syncStatus($employee, $request->user());

        if (! $result['changed']) {
            return response()->json(['employee' => $this->payload($result['record'], $request), 'changed' => false, 'message' => 'No changes to save.']);
        }

        ActivityLogger::record(
            'UPDATE',
            'EMP_MASTER',
            $request->user()->id,
            'emp_master',
            $employee->empID,
            'Employee '.$employee->empCode.' updated',
            $result['changes']['old'],
            $result['changes']['new'],
        );

        return response()->json(['employee' => $this->payload($result['record'], $request)]);
    }

    public function destroy(Request $request, EmpMaster $employee): JsonResponse
    {
        ActivityLogger::record('DELETE', 'EMP_MASTER', $request->user()->id, 'emp_master', $employee->empID, 'Employee '.$employee->empCode.' soft-deleted');

        $employee->update([
            'status' => EmpMaster::STATUS_INACTIVE,
            'modifiedUser' => $request->user()->id,
            'modifiedDateTime' => now(),
        ]);

        // A deleted employee must not keep a payable salary row behind.
        app(EmpSalaryProvisioner::class)->syncStatus($employee->fresh(), $request->user());

        return response()->json(['message' => 'Employee record deleted.']);
    }

    public function dependencies(Request $request): JsonResponse
    {
        $skipCities = $request->boolean('skip_cities');
        $cacheKey = 'salary_emp_dependencies:v2:'.($skipCities ? 'no_cities' : 'full');

        // Cache plain arrays only: config/cache.php sets serializable_classes=false,
        // so serializing Eloquent Collections turns them into __PHP_Incomplete_Class
        // objects on read and leaves every dropdown empty.
        $payload = cache()->remember($cacheKey, now()->addSeconds(60), function () use ($skipCities): array {
            $educationTypes = EducationTypeMaster::query()
                ->where('status', EducationTypeMaster::STATUS_ACTIVE)
                ->orderBy('educationTypeName')
                ->get(['educationTypeID', 'educationTypeName', 'status'])
                ->toArray();

            $data = [
                'centers' => Center::query()->where('status', Center::STATUS_ACTIVE)->orderBy('centerName')->get(['centerID', 'centerName', 'centerAddr', 'centerPincode', 'companyMasterID', 'status'])->toArray(),
                'grades' => GradeMaster::query()->where('status', GradeMaster::STATUS_ACTIVE)->orderBy('gradeName')->get(['gradeID', 'gradeName', 'status'])->toArray(),
                'states' => StateMaster::query()->where('status', StateMaster::STATUS_ACTIVE)->orderBy('stateName')->get(['stateID', 'stateName', 'status'])->toArray(),
                'countries' => CountryMaster::query()->where('status', CountryMaster::STATUS_ACTIVE)->orderBy('countryName')->get(['countryID', 'countryName', 'status'])->toArray(),
                'companies' => CompanyMaster::query()->where('status', CompanyMaster::STATUS_ACTIVE)->orderBy('companyShortName')->get(['companyID', 'companyShortName', 'status'])->toArray(),
                'agencies' => AgencyMaster::query()->where('status', AgencyMaster::STATUS_ACTIVE)->orderBy('agencyName')->get(['agencyID', 'agencyName', 'status'])->toArray(),
                'departments' => DepartmentMaster::query()->where('status', DepartmentMaster::STATUS_ACTIVE)->orderBy('departmentName')->get(['departmentID', 'departmentName', 'status'])->toArray(),
                'designations' => DesignationMaster::query()->where('status', DesignationMaster::STATUS_ACTIVE)->orderBy('designationName')->get(['designationID', 'designationName', 'departmentID', 'addCLflag', 'status'])->toArray(),
                'banks' => BankMaster::query()->where('status', BankMaster::STATUS_ACTIVE)->orderBy('bankName')->get(['bankID', 'bankName', 'status'])->toArray(),
                'bloodGroups' => BloodGroupMaster::query()->where('status', BloodGroupMaster::STATUS_ACTIVE)->orderBy('bloodGroupName')->get(['bloodGroupID', 'bloodGroupName', 'status'])->toArray(),
                'qualifications' => $educationTypes,
                'educationTypes' => $educationTypes,
                'docTypes' => DocTypeMaster::query()->where('status', DocTypeMaster::STATUS_ACTIVE)->orderBy('docTypeName')->get(['docTypeID', 'docTypeName', 'status'])->toArray(),
                'relations' => RelationMaster::query()->where('status', RelationMaster::STATUS_ACTIVE)->orderBy('relationName')->get(['relationID', 'relationName', 'status'])->toArray(),
            ];

            // The employee form never uses city_master; skipping 2,750 rows avoids
            // shipping ~115 KB of unused options on every page load. Callers that
            // need cities still receive them by default.
            if (! $skipCities) {
                $data['cities'] = CityMaster::query()->where('status', CityMaster::STATUS_ACTIVE)->orderBy('cityName')->get(['cityID', 'cityName', 'status'])->toArray();
            }

            return $data;
        });

        return response()->json($payload);
    }

    /**
     * Columns the database declares NOT NULL *with a default*, but which the API
     * accepts as nullable because the form does not always have a value for them.
     *
     * Without this a null travels all the way into the INSERT and MySQL rejects
     * it with "Column 'x' cannot be null" - a 500 the user cannot act on, raised
     * from a form they believe they filled in correctly. That is exactly how
     * emp_contract_details.monthYear (the Work tab's contract grid, which posts a
     * null monthYear) was failing.
     *
     * Substituting the column's own default is precisely what MySQL would have
     * done had the column been left out of the statement, so the stored result is
     * unchanged for every value that already worked.
     */
    private const NOT_NULL_DEFAULTS = [
        'agencyemp' => 0,
        'status' => 1,
    ];

    /** @var array<string, int> emp_work_details.* */
    private const WORK_NOT_NULL_DEFAULTS = [
        'addCLflag' => 0,
    ];

    /** @var array<string, int> emp_contract_details.* */
    private const CONTRACT_NOT_NULL_DEFAULTS = [
        'contractYear' => 0,
        'isIncrement' => 0,
        'probationPeriod' => 0,
        'monthYear' => 0,
        'addCLflag' => 0,
        'allowCL' => 0,
        'isContinueContract' => 0,
    ];

    /**
     * Uploads one file against a document row.
     *
     * Separate from the employee save on purpose: that request is JSON, so a File
     * posted inside the docs array would serialise to nothing and fail validation.
     * The document itself is still saved by the normal employee save - this only
     * attaches bytes to the row's stable docKey.
     */
    public function uploadDocFile(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'empID' => ['required', 'integer', 'exists:emp_master,empID'],
            'docKey' => ['required', 'string', 'size:36'],
            'docName' => ['nullable', 'string', 'max:50'],
            'file' => [
                'required',
                'file',
                'mimes:'.implode(',', self::DOC_FILE_EXTENSIONS),
                'mimetypes:'.implode(',', self::DOC_FILE_MIME_TYPES),
                'max:'.self::DOC_FILE_MAX_KB,
            ],
        ]);

        $employee = EmpMaster::findOrFail($validated['empID']);
        $uploaded = $validated['file'];

        // guessExtension() reads the bytes, so the extension and the mime rules
        // above both describe what was actually uploaded rather than what the
        // browser claimed. Re-checked against the allow-list because mimes: is the
        // only thing standing between the stored name and the stored file.
        $extension = strtolower((string) $uploaded->guessExtension());

        if (! in_array($extension, self::DOC_FILE_EXTENSIONS, true)) {
            return response()->json(['message' => 'Only JPG, JPEG, PNG and PDF files can be uploaded.'], 422);
        }

        $originalName = $uploaded->getClientOriginalName();

        $filename = implode('_', array_filter([
            $this->safeFilePart($employee->empCode, 'employee'),
            $this->safeFilePart($validated['docName'] ?? pathinfo($originalName, PATHINFO_FILENAME), 'document'),
            now()->format('YmdHisv'),
        ])).'.'.$extension;

        $path = $uploaded->storeAs("emp-documents/{$employee->empID}", $filename, self::DOC_FILE_DISK);

        // Every disk here is configured with throw => false, so storeAs() reports
        // failure by returning false rather than by raising.
        if ($path === false) {
            return response()->json(['message' => 'Unable to store the file.'], 500);
        }

        $docFile = EmpDocFile::create([
            'empID' => $employee->empID,
            'docKey' => $validated['docKey'],
            'originalName' => $originalName,
            'disk' => self::DOC_FILE_DISK,
            'path' => $path,
            'mimeType' => (string) $uploaded->getMimeType(),
            'extension' => $extension,
            'sizeBytes' => (int) $uploaded->getSize(),
            'status' => EmpDocFile::STATUS_ACTIVE,
            'createdUser' => $request->user()->id,
            'createdDateTime' => now(),
            'modifiedUser' => $request->user()->id,
            'modifiedDateTime' => now(),
        ]);

        ActivityLogger::record(
            'CREATE',
            'EMP_DOC_FILES',
            $request->user()->id,
            'emp_doc_files',
            $docFile->empDocFileID,
            'Document file uploaded for employee '.$employee->empID
        );

        return response()->json(['docFile' => $this->docFilePayload($docFile)], 201);
    }

    /**
     * Serves one stored file.
     *
     * The only way to reach an employee document's bytes: the path and disk are
     * deliberately never sent to the client, so the file cannot be addressed by a
     * guessed URL the way a public/storage one can.
     */
    public function downloadDocFile(Request $request, EmpDocFile $docFile): mixed
    {
        abort_if((int) $docFile->status !== EmpDocFile::STATUS_ACTIVE, 404, 'Document file not found.');

        $disk = Storage::disk($docFile->disk);

        abort_unless($disk->exists($docFile->path), 404, 'The file is no longer available.');

        // Images may render inline so they can be previewed; everything else is
        // forced to download. SVG is not an accepted type, so there is no inline
        // type that could carry script.
        $headers = [
            'Content-Type' => $docFile->mimeType,
            'X-Content-Type-Options' => 'nosniff',
        ];

        $inline = $request->boolean('inline') && str_starts_with((string) $docFile->mimeType, 'image/');

        return $disk->download($docFile->path, $docFile->originalName, $headers, $inline ? 'inline' : 'attachment');
    }

    public function destroyDocFile(Request $request, EmpDocFile $docFile): JsonResponse
    {
        $disk = Storage::disk($docFile->disk);
        $empID = $docFile->empID;

        $disk->delete($docFile->path);
        $docFile->delete();

        ActivityLogger::record(
            'DELETE',
            'EMP_DOC_FILES',
            $request->user()->id,
            'emp_doc_files',
            null,
            'Document file removed for employee '.$empID
        );

        return response()->json(['message' => 'Document file removed.']);
    }

    /**
     * Reduces any user-supplied text to a single safe path segment: letters,
     * digits, dash and underscore only. Every other character - dots, slashes,
     * spaces, separators - collapses to a dash, so a name can neither escape the
     * emp-documents directory nor be hidden inside one.
     */
    private function safeFilePart(?string $value, string $fallback): string
    {
        $clean = trim((string) preg_replace('/[^A-Za-z0-9_-]+/', '-', (string) $value), '-');

        return $clean === '' ? $fallback : substr($clean, 0, 40);
    }

    private function docFilePayload(EmpDocFile $file): array
    {
        // Deliberately no disk and no path: the client addresses the file only by
        // its id, through downloadDocFile.
        return [
            'empDocFileID' => $file->empDocFileID,
            'docKey' => $file->docKey,
            'originalName' => $file->originalName,
            'extension' => $file->extension,
            'mimeType' => $file->mimeType,
            'sizeBytes' => (int) $file->sizeBytes,
        ];
    }

    private function validated(Request $request, bool $isUpdate): array
    {
        $rules = [
            // empCode is generated on insert from the Application Settings prefix
            // and is never read from the request on either create or update.
            'empFirstName' => ['required', 'string', 'max:20'],
            // NOT NULL in the database with no default, but deliberately optional
            // for the business: store()/update() coerce an absent value to '' so a
            // blank can never become a 500. Pinned by
            // test_last_name_and_father_name_are_optional.
            'empLastName' => ['nullable', 'string', 'max:20'],
            'empFatherName' => ['nullable', 'string', 'max:20'],
            'empMotherName' => ['nullable', 'string', 'max:20'],
            'gender' => ['required', 'integer', 'in:1,2'],
            'marritalStatus' => ['required', 'integer', 'in:1,2,3,4'],
            'dateOfBirth' => ['required', 'date'],
            'dateOfMarriage' => ['nullable', 'date', 'after_or_equal:dateOfBirth'],
            'spouseName' => ['nullable', 'string', 'max:20'],
            'bloodGroup' => ['required', 'integer', 'exists:bloodgroup_master,bloodGroupID'],
            'adharNo' => ['nullable', 'string', 'max:15'],
            'panNo' => ['nullable', 'string', 'max:10'],
            'qualification' => ['nullable', 'integer', 'exists:educationtype_master,educationTypeID'],
            'drivingLicenseNo' => ['nullable', 'string', 'max:15'],
            'residentType' => ['required', 'integer', 'in:1,2'],
            'agencyemp' => ['nullable', 'integer', 'in:0,1'],
            'status' => ['nullable', 'integer', 'in:0,1'],
            'contact' => ['nullable', 'array'],
            'contact.mobNo1' => ['nullable', 'integer', 'max:9999999999'],
            'contact.mobNo2' => ['nullable', 'integer', 'max:9999999999'],
            'contact.residenceNo1' => ['nullable', 'integer'],
            'contact.emailID1' => ['nullable', 'string', 'max:50'],
            'contact.countryID' => ['nullable', 'integer', 'exists:country_master,countryID'],
            'contact.stateID' => ['nullable', 'integer', 'exists:state_master,stateID'],
            'contact.city' => ['nullable', 'string', 'max:30'],
            'contact.currentAddress' => ['nullable', 'string'],
            'contact.permanentAddress' => ['nullable', 'string'],
            'contact.currentPincode' => ['nullable', 'integer'],
            'contact.permanentPincode' => ['nullable', 'integer'],
            'bank' => ['nullable', 'array'],
            'bank.bankName' => ['required_with:bank', 'integer', 'exists:bank_master,bankID'],
            'bank.bankBranch' => ['required_with:bank', 'string', 'max:100'],
            'bank.IFSCCode' => ['nullable', 'string', 'max:15'],
            'bank.bankAccNo' => ['nullable', 'string', 'max:20'],
            'work' => ['nullable', 'array'],
            // required_with:work - a work record that is present must be complete.
            // Leaving the whole tab empty still sends work: null and creates no
            // row, which keeps an employee without work details saveable.
            'work.centerID' => ['required_with:work', 'integer', 'exists:center_master,centerID'],
            'work.companyMasterID' => ['required_with:work', 'integer', 'exists:company_master,companyID'],
            'work.agencyID' => ['nullable', 'integer', 'exists:agency_master,agencyID'],
            'work.gradeID' => ['required_with:work', 'integer', 'exists:grade_master,gradeID'],
            'work.departmentID' => ['required_with:work', 'integer', 'exists:department_master,departmentID'],
            'work.designationID' => ['required_with:work', 'integer', 'exists:designation_master,designationID'],
            'work.joiningDate' => ['required_with:work', 'date'],
            'work.addCLflag' => ['nullable', 'integer', 'in:0,1'],
            'pf' => ['nullable', 'array'],
            'pf.UANNo' => ['nullable', 'string', 'max:16'],
            'pf.PFEnrollmentDate' => ['nullable', 'date'],
            'contracts' => ['present', 'nullable', 'array', 'max:50'],
            // A contract row is only compulsory once both dates identify it.
            // required_with (not required) so a row that carries neither date is
            // accepted and dropped by syncMany's significance check - that is the
            // blank placeholder row the Work tab always keeps on screen. The two
            // date fields are also required_with each other, so half a contract is
            // reported instead of reaching the INSERT and failing on a NOT NULL
            // column.
            'contracts.*.contractDate' => ['required_with:contracts.*.contractStartDate', 'date'],
            // The legacy Year dropdown was posted as cntYear and stored in
            // contractType. contractYear is the mirror used by older clients of
            // this module; either one is enough because applyNotNullDefaults()
            // derives both from the same value.
            'contracts.*.contractType' => ['nullable', 'integer', 'in:1,2'],
            'contracts.*.contractStartDate' => ['required_with:contracts.*.contractDate', 'date'],
            'contracts.*.contractYear' => ['nullable', 'integer', 'in:1,2'],
            'contracts.*.contractEndDate' => ['required_with:contracts.*.contractStartDate', 'date', 'after_or_equal:contracts.*.contractStartDate'],
            'contracts.*.incrementDate' => ['required_with:contracts.*.contractStartDate', 'date'],
            'contracts.*.isIncrement' => ['nullable', 'integer', 'in:0,1'],
            'contracts.*.contractRenewalDate' => ['required_with:contracts.*.contractStartDate', 'date'],
            'contracts.*.probationPeriod' => ['nullable', 'integer', 'min:0', 'max:60'],
            // 0 is the column default and means "not set". The rule used to be
            // between:1,12, which rejected the very default the form sends, so every
            // save without a month-year came back as "must be between 1 and 12".
            // monthYear has no field in the contract grid, so the form always posts
            // the default and the rule has to accept it.
            'contracts.*.monthYear' => ['nullable', 'integer', 'min:0', 'max:12'],
            // The only optional field in a contract row.
            'contracts.*.remark' => ['nullable', 'string'],
            'contracts.*.addCLflag' => ['nullable', 'integer', 'in:0,1'],
            'contracts.*.allowCL' => ['nullable', 'integer', 'in:0,1'],
            // Last Working Date stays optional: it only applies to a contract that
            // actually ends, and every existing row leaves it blank.
            'contracts.*.lastWorkingDate' => ['nullable', 'date'],
            'contracts.*.isContinueContract' => ['nullable', 'integer', 'in:0,1'],
            'education' => ['present', 'nullable', 'array', 'max:50'],
            'education.*.educationTypeID' => ['required', 'integer', 'exists:educationtype_master,educationTypeID'],
            'education.*.instituteName' => ['nullable', 'string', 'max:100'],
            'education.*.location' => ['nullable', 'string', 'max:50'],
            'docs' => ['present', 'nullable', 'array', 'max:50'],
            'docs.*.docTypeID' => ['required', 'integer', 'exists:doctype_master,docTypeID'],
            'docs.*.docName' => ['nullable', 'string', 'max:50'],
            'docs.*.docKey' => ['nullable', 'string', 'size:36'],
            'family' => ['present', 'nullable', 'array', 'max:50'],
            'family.*.personFullName' => ['required', 'string', 'max:50'],
            'family.*.relationID' => ['required', 'integer', 'exists:relation_master,relationID'],
            'family.*.address' => ['nullable', 'string'],
            'family.*.mobileNo' => ['nullable', 'integer', 'max:9999999999'],
        ];

        if ($isUpdate) {
            $rules['version'] = ['required', 'integer', 'min:1'];
        }

        return $this->applyNotNullDefaults($request->validate($rules));
    }

    /**
     * Replaces a null with the database default for every NOT NULL column that
     * carries one, so no insert can be rejected by MySQL for a value the client
     * simply left out. Runs after validation, so the client's own rules still
     * decide first and these defaults only ever fill genuine gaps.
     */
    private function applyNotNullDefaults(array $data): array
    {
        foreach (self::NOT_NULL_DEFAULTS as $key => $default) {
            if (array_key_exists($key, $data) && $data[$key] === null) {
                $data[$key] = $default;
            }
        }

        if (is_array($data['work'] ?? null)) {
            foreach (self::WORK_NOT_NULL_DEFAULTS as $key => $default) {
                if (array_key_exists($key, $data['work']) && $data['work'][$key] === null) {
                    $data['work'][$key] = $default;
                }
            }
        }

        if (is_array($data['contracts'] ?? null)) {
            foreach ($data['contracts'] as $index => $row) {
                if (! is_array($row)) {
                    continue;
                }

                foreach (self::CONTRACT_NOT_NULL_DEFAULTS as $key => $default) {
                    if (array_key_exists($key, $row) && $row[$key] === null) {
                        $data['contracts'][$index][$key] = $default;
                    }
                }

                // Older clients of this module wrote the dropdown selection to
                // contractYear while contractType kept its default. Prefer the
                // year column when both are valid but disagree; legacy rows have
                // contractYear 0 and therefore fall back to contractType.
                $contractType = $this->normaliseContractType($row['contractYear'] ?? null)
                    ?? $this->normaliseContractType($row['contractType'] ?? null);

                if ($contractType !== null) {
                    $data['contracts'][$index]['contractType'] = $contractType;
                    $data['contracts'][$index]['contractYear'] = $contractType;
                }

                // 1-year contracts cannot have a second-year increment.
                if (($data['contracts'][$index]['contractType'] ?? null) === 1) {
                    $data['contracts'][$index]['isIncrement'] = 0;
                }

                // Authoritative date derivation: final/renewal dates are calculated from
                // start date + period so the frontend cannot persist inconsistent dates.
                $startDate = $data['contracts'][$index]['contractStartDate'] ?? null;
                $period = $data['contracts'][$index]['contractType'] ?? null;

                if (is_string($startDate) && $startDate !== '' && in_array($period, [1, 2], true)) {
                    try {
                        $start = Carbon::createFromFormat('Y-m-d', $startDate)->startOfDay();
                        $anniversary = $start->copy()->addYearsNoOverflow($period);
                        $increment = $start->copy()->addYearNoOverflow();

                        $data['contracts'][$index]['contractEndDate'] = $anniversary->copy()->subDay()->toDateString();
                        $data['contracts'][$index]['contractRenewalDate'] = $anniversary->toDateString();

                        $incrementDate = $data['contracts'][$index]['incrementDate'] ?? null;
                        if (! is_string($incrementDate) || $incrementDate === '') {
                            $data['contracts'][$index]['incrementDate'] = $increment->toDateString();
                        }
                    } catch (\Throwable) {
                        // Leave submitted values for validation to report.
                    }
                }
            }
        }

        return $data;
    }

    /**
     * The contract Year is 1 or 2. The Vue form binds it to contractType and
     * mirrors it into contractYear; legacy clients send it as cntYear/contractType
     * and older clients of this module only send contractYear. Normalising both
     * here keeps the two columns from drifting apart.
     */
    private function normaliseContractType(mixed $value): ?int
    {
        $value = filter_var($value, FILTER_VALIDATE_INT);

        return in_array($value, [1, 2], true) ? $value : null;
    }

    /**
     * Replace the provided sub-detail tabs for an employee. Tabs that were not
     * sent are left untouched; tabs sent (even as empty/null) are cleared first
     * and then re-created from the submitted rows, so the whole-form save always
     * reflects exactly what the user submitted.
     */
    private function syncChildren(array $data, int $empID): void
    {
        $this->syncSingle('contact', EmpContactDetail::class, $data, $empID);
        $this->syncSingle('bank', EmpBankDetail::class, $data, $empID);
        $this->syncSingle('work', EmpWorkDetail::class, $data, $empID);
        $this->syncSingle('pf', EmpPfdDetail::class, $data, $empID);
        // The legacy form posted a hidden status per row and the server kept only
        // the newest contract active. Derive it from the start date instead of
        // trusting a value sent by the client: the Vue grid puts newly added rows
        // first, so array order alone would activate the wrong contract.
        $this->syncMany(
            'contracts',
            EmpContractDetail::class,
            $data,
            $empID,
            fn (array $rows): int => $this->latestContractIndex($rows),
        );
        $this->syncMany('education', EmpEducationDetail::class, $data, $empID);
        $this->syncDocs($data, $empID);
        $this->syncMany('family', EmpFamilyDetail::class, $data, $empID);
    }

    private function syncSingle(string $key, string $modelClass, array $data, int $empID): void
    {
        if (! array_key_exists($key, $data)) {
            return;
        }

        $modelClass::where('empID', $empID)->delete();

        $row = $data[$key] ?? null;

        if (! is_array($row) || ! $this->hasSignificantValue($row)) {
            return;
        }

        $modelClass::create($row + ['empID' => $empID, 'status' => $modelClass::STATUS_ACTIVE]);
    }

    private function syncMany(string $key, string $modelClass, array $data, int $empID, ?callable $activeIndexForRows = null): void
    {
        if (! array_key_exists($key, $data)) {
            return;
        }

        $modelClass::where('empID', $empID)->delete();

        $rows = array_values(array_filter(
            is_array($data[$key] ?? null) ? $data[$key] : [],
            fn ($row) => is_array($row) && $this->hasSignificantValue($row),
        ));

        $activeIndex = $activeIndexForRows ? $activeIndexForRows($rows) : null;

        foreach ($rows as $index => $row) {
            $status = $activeIndexForRows
                ? ($index === $activeIndex ? $modelClass::STATUS_ACTIVE : $modelClass::STATUS_INACTIVE)
                : $modelClass::STATUS_ACTIVE;

            $modelClass::create($row + ['empID' => $empID, 'status' => $status]);
        }
    }

    /**
     * The contract with the latest start date is the active one. Ties go to the
     * later row, matching the legacy save that marked its last row active.
     *
     * @param  array<int, array<string, mixed>>  $rows
     */
    private function latestContractIndex(array $rows): int
    {
        $latestIndex = count($rows) - 1;
        $latestStart = null;

        foreach ($rows as $index => $row) {
            $start = $row['contractStartDate'] ?? null;

            if (! is_string($start) || $start === '') {
                continue;
            }

            $startTimestamp = Carbon::parse($start)->getTimestamp();

            if ($latestStart === null || $startTimestamp >= $latestStart) {
                $latestStart = $startTimestamp;
                $latestIndex = $index;
            }
        }

        return $latestIndex;
    }

    /**
     * Documents need their own sync rather than the shared syncMany because of
     * the files attached to them.
     *
     * As everywhere else the rows are replaced wholesale, which would otherwise
     * orphan every uploaded file on every save. Each row therefore carries a
     * docKey that survives the replacement, files are keyed on that instead of on
     * the primary key, and anything still pointing at a docKey the new set does
     * not contain is deleted from the database AND from disk.
     */
    private function syncDocs(array $data, int $empID): void
    {
        if (! array_key_exists('docs', $data)) {
            return;
        }

        $rows = is_array($data['docs'] ?? null) ? $data['docs'] : [];

        EmpDocDetail::where('empID', $empID)->delete();

        $keptKeys = [];

        foreach ($rows as $row) {
            if (! is_array($row) || ! $this->hasSignificantValue($row)) {
                continue;
            }

            $docKey = trim((string) ($row['docKey'] ?? ''));

            if ($docKey === '') {
                $docKey = (string) Str::uuid();
            }

            EmpDocDetail::create($row + [
                'empID' => $empID,
                'docKey' => $docKey,
                'status' => EmpDocDetail::STATUS_ACTIVE,
            ]);

            $keptKeys[] = $docKey;
        }

        $orphans = EmpDocFile::where('empID', $empID);

        if ($keptKeys !== []) {
            $orphans->whereNotIn('docKey', $keptKeys);
        }

        $orphans->get()->each(function (EmpDocFile $file) {
            Storage::disk($file->disk)->delete($file->path);
            $file->delete();
        });
    }

    private function hasSignificantValue(array $row): bool
    {
        foreach ($row as $value) {
            if ($value !== null && $value !== '') {
                return true;
            }
        }

        return false;
    }

    private function payload(EmpMaster $employee, Request $request): array
    {
        $employee = $employee->fresh();

        $employee->load(['modifiedBy' => fn ($q) => $q->select('id', 'user_name')]);

        $payload = $employee->attributesToArray();
        $payload['modifiedBy'] = optional($employee->modifiedBy)->user_name;

        foreach (self::DATE_FIELDS as $field) {
            // Same reason as child(): a date column cast to Carbon and serialised
            // as UTC is already a day behind in Asia/Kolkata before substr() sees
            // it. Take the raw Y-m-d the row holds.
            $payload[$field] = $this->date10($employee->getRawOriginal($field));
        }

        $payload['contact'] = $employee->contactDetails->first() ? $this->child($employee->contactDetails->first()) : null;
        $payload['bank'] = $employee->bankDetails->first() ? $this->child($employee->bankDetails->first()) : null;
        $payload['work'] = $employee->workDetails->first() ? $this->child($employee->workDetails->first()) : null;
        $payload['pf'] = $employee->pfDetails->first() ? $this->child($employee->pfDetails->first()) : null;
        $payload['contracts'] = $employee->contractDetails->map(fn ($row) => $this->child($row))->values()->all();
        $payload['education'] = $employee->educationDetails->map(fn ($row) => $this->child($row))->values()->all();
        $payload['docs'] = $employee->docDetails->map(fn ($row) => $this->child($row))->values()->all();
        $payload['docFiles'] = $employee->docFiles
            ->map(fn (EmpDocFile $file) => $this->docFilePayload($file))
            ->values()
            ->all();
        $payload['family'] = $employee->familyDetails->map(fn ($row) => $this->child($row))->values()->all();
        $payload['salary'] = null;

        if (app(PermissionService::class)->can($request->user(), 'read', 'salary-emp-salary-master')) {
            $salary = $employee->salary()
                ->where('status', '!=', EmpSalary::STATUS_DELETED)
                ->orderByDesc('empSalMasterID')
                ->first();

            $payload['salary'] = $salary ? $this->child($salary) : null;
        }

        $employee->setRelations([]);

        return $payload;
    }

    private function child(Model $model): array
    {
        $payload = $model->attributesToArray();

        // class_basename, not $model::class: the map is keyed by short name, and
        // $model::class yields the FQCN (App\Models\EmpContractDetail), so the
        // lookup silently missed and no date was ever normalised.
        foreach (self::CHILD_DATE_FIELDS[class_basename($model)] ?? [] as $field) {
            // getRawOriginal, not the cast attribute. A date column is cast to a
            // Carbon at app-timezone midnight and serialised as UTC, which is the
            // PREVIOUS day in Asia/Kolkata ("2026-06-30" becomes
            // "2026-06-29T18:30:00.000000Z"), so trimming that ISO string would
            // freeze the wrong day into the date input - and the form would post
            // it straight back. The raw value is the Y-m-d the row actually holds.
            $payload[$field] = $this->date10($model->getRawOriginal($field));
        }

        return $payload;
    }

    private function date10(mixed $value): ?string
    {
        $value = (string) $value;

        if ($value === '' || $value === '0000-00-00' || $value === 'null') {
            return null;
        }

        return strlen($value) >= 10 ? substr($value, 0, 10) : $value;
    }
}
