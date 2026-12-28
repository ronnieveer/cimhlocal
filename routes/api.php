<?php

use App\Http\Controllers\Api\AdvSchedulingController;
use App\Http\Controllers\Api\AgencyMasterController;
use App\Http\Controllers\Api\AIController;
use App\Http\Controllers\Api\ApplicationRuleController;
use App\Http\Controllers\Api\ApplicationSettingController;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\BankMasterController;
use App\Http\Controllers\Api\BloodGroupMasterController;
use App\Http\Controllers\Api\ButtonController;
use App\Http\Controllers\Api\CashDenominationController;
use App\Http\Controllers\Api\CashInHandController;
use App\Http\Controllers\Api\CenterMasterController;
use App\Http\Controllers\Api\CityMasterController;
use App\Http\Controllers\Api\CompanyMasterController;
use App\Http\Controllers\Api\ContactTypeMasterController;
use App\Http\Controllers\Api\CountryMasterController;
use App\Http\Controllers\Api\DctReferenceListController;
use App\Http\Controllers\Api\DepartmentMasterController;
use App\Http\Controllers\Api\DesignationMasterController;
use App\Http\Controllers\Api\DoctorMasterController;
use App\Http\Controllers\Api\DocTypeMasterController;
use App\Http\Controllers\Api\EducationTypeMasterController;
use App\Http\Controllers\Api\EmpAdvReturnVoucherController;
use App\Http\Controllers\Api\FormController;
use App\Http\Controllers\Api\GradeMasterController;
use App\Http\Controllers\Api\InventoryIssueController;
use App\Http\Controllers\Api\InventoryPurchaseController;
use App\Http\Controllers\Api\InventoryRequestController;
use App\Http\Controllers\Api\InventoryReturnController;
use App\Http\Controllers\Api\InventoryStockController;
use App\Http\Controllers\Api\ItemCategoryMasterController;
use App\Http\Controllers\Api\ItemMasterController;
use App\Http\Controllers\Api\JournalVoucherController;
use App\Http\Controllers\Api\JvTypeMasterController;
use App\Http\Controllers\Api\LeaveTypeMasterController;
use App\Http\Controllers\Api\LocationMasterController;
use App\Http\Controllers\Api\MedicineCategoryMasterController;
use App\Http\Controllers\Api\MedicineMasterController;
use App\Http\Controllers\Api\MedicineTypeMasterController;
use App\Http\Controllers\Api\MenuController;
use App\Http\Controllers\Api\MessengerController;
use App\Http\Controllers\Api\MonthlySalaryController;
use App\Http\Controllers\Api\MonthwiseHolidayMasterController;
use App\Http\Controllers\Api\PatientAdmissionController;
use App\Http\Controllers\Api\PatientDischargeSummaryController;
use App\Http\Controllers\Api\PatientExpensesMasterController;
use App\Http\Controllers\Api\PatientLeaveController;
use App\Http\Controllers\Api\PatientMasterController;
use App\Http\Controllers\Api\PatientReceiptAmountBifurcationTypeMasterController;
use App\Http\Controllers\Api\PatientReceiptController;
use App\Http\Controllers\Api\PatientVoucherMasterController;
use App\Http\Controllers\Api\ReceiptPaymentModeMasterController;
use App\Http\Controllers\Api\ReferenceByMasterController;
use App\Http\Controllers\Api\RelationMasterController;
use App\Http\Controllers\Api\ReportLayoutController;
use App\Http\Controllers\Api\RoleController;
use App\Http\Controllers\Api\SalaryAttendanceController;
use App\Http\Controllers\Api\SalaryEmployeeController;
use App\Http\Controllers\Api\SalaryEmpSalaryController;
use App\Http\Controllers\Api\SalaryExtraWorkController;
use App\Http\Controllers\Api\SalaryLeaveDetailsController;
use App\Http\Controllers\Api\SalaryMasterController;
use App\Http\Controllers\Api\SalaryOtherDeductionController;
use App\Http\Controllers\Api\SalaryRemarksController;
use App\Http\Controllers\Api\SalarySeperationController;
use App\Http\Controllers\Api\ShortcutController;
use App\Http\Controllers\Api\StateMasterController;
use App\Http\Controllers\Api\SupplierMasterController;
use App\Http\Controllers\Api\SystemNotificationController;
use App\Http\Controllers\Api\SystemSetupController;
use App\Http\Controllers\Api\TitlePrefixMasterController;
use App\Http\Controllers\Api\UserController;
use App\Http\Controllers\Api\VehicleMasterController;
use App\Http\Controllers\Api\VoucherParticularMasterController;
use App\Http\Controllers\Api\VoucherTypeMasterController;
use Illuminate\Broadcasting\BroadcastController;
use Illuminate\Foundation\Http\Middleware\HandlePrecognitiveRequests;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
| Session-based authentication for the same-origin Vue SPA.
| The 'web' middleware group is applied so sessions and CSRF protection
| are active; the SPA sends the X-XSRF-TOKEN header on every request.
|
| ACL endpoints are protected server-side with auth, auth.active and the
| can:{action},{subject} middleware (defense in depth - the API never
| trusts the frontend).
|
*/

Route::middleware('web')->group(function () {
    // Laravel's channel routing registers broadcasting/auth without the /api
    // prefix, but the browser Echo client posts to /api/broadcasting/auth.
    Route::post('broadcasting/auth', [BroadcastController::class, 'authenticate']);

    Route::post('auth/login', [AuthController::class, 'login'])->middleware(['throttle:login', HandlePrecognitiveRequests::class]);
    Route::post('auth/forgot-password', [AuthController::class, 'forgotPassword'])->middleware('throttle:5,1');
    Route::post('auth/reset-password', [AuthController::class, 'resetPassword'])->middleware('throttle:5,1');
    Route::post('auth/logout', [AuthController::class, 'logout'])->middleware(['auth', 'auth.active']);
    Route::post('auth/impersonate/{user}', [AuthController::class, 'impersonate'])->middleware(['auth', 'auth.active']);
    Route::get('auth/me', [AuthController::class, 'me'])->middleware(['auth', 'auth.active']);
    Route::post('auth/avatar', [AuthController::class, 'uploadAvatar'])->middleware(['auth', 'auth.active']);
    Route::delete('auth/avatar', [AuthController::class, 'deleteAvatar'])->middleware(['auth', 'auth.active']);
    Route::get('users/{user}/avatar', [AuthController::class, 'userAvatar'])->middleware(['auth', 'auth.active'])->name('api.users.avatar');
    Route::put('auth/ui-settings', [AuthController::class, 'updateUiSettings'])->middleware(['auth', 'auth.active']);
    Route::put('auth/password', [AuthController::class, 'changePassword'])->middleware(['auth', 'auth.active']);
    Route::post('auth/center/{center}', [AuthController::class, 'switchCenter'])->middleware(['auth', 'auth.active']);
});

Route::middleware(['web', 'auth', 'auth.active', 'idempotency'])->group(function () {    // Role matrix + copy
    Route::get('roles/permissions', [RoleController::class, 'permissions'])->middleware('can:read,acl-roles');
    Route::get('roles/{role}/matrix', [RoleController::class, 'matrix'])->middleware('can:read,acl-roles');
    Route::post('roles/{role}/matrix', [RoleController::class, 'saveMatrix'])->middleware('can:update,acl-roles');
    Route::post('roles/{role}/copy', [RoleController::class, 'copyRole'])->middleware('can:create,acl-roles');

    // Role master
    Route::get('roles', [RoleController::class, 'index'])->middleware('can:read,acl-roles');
    Route::post('roles', [RoleController::class, 'store'])->middleware('can:create,acl-roles');
    Route::put('roles/{role}', [RoleController::class, 'update'])->middleware('can:update,acl-roles');
    Route::post('roles/{role}/status', [RoleController::class, 'toggleStatus'])->middleware('can:update,acl-roles');
    Route::delete('roles/{role}', [RoleController::class, 'destroy'])->middleware('can:delete,acl-roles');

    // User master
    Route::get('users', [UserController::class, 'index'])->middleware('can:read,acl-users');
    Route::post('users', [UserController::class, 'store'])->middleware(['can:create,acl-users', HandlePrecognitiveRequests::class]);
    Route::put('users/{user}', [UserController::class, 'update'])->middleware(['can:update,acl-users', HandlePrecognitiveRequests::class]);
    Route::post('users/{user}/status', [UserController::class, 'toggleStatus'])->middleware('can:update,acl-users');
    // Menu master
    Route::get('menus', [MenuController::class, 'index'])->middleware('can:read,acl-menus');
    Route::post('menus', [MenuController::class, 'store'])->middleware('can:create,acl-menus');
    Route::put('menus/{menu}', [MenuController::class, 'update'])->middleware('can:update,acl-menus');
    Route::delete('menus/{menu}', [MenuController::class, 'destroy'])->middleware('can:delete,acl-menus');
    Route::post('menus/{menu}/status', [MenuController::class, 'toggleStatus'])->middleware('can:update,acl-menus');

    // Form master
    Route::get('forms', [FormController::class, 'index'])->middleware('can:read,acl-forms');
    Route::post('forms', [FormController::class, 'store'])->middleware('can:create,acl-forms');
    Route::put('forms/{form}', [FormController::class, 'update'])->middleware('can:update,acl-forms');
    Route::delete('forms/{form}', [FormController::class, 'destroy'])->middleware('can:delete,acl-forms');
    Route::post('forms/{form}/status', [FormController::class, 'toggleStatus'])->middleware('can:update,acl-forms');

    // Button master
    Route::get('buttons', [ButtonController::class, 'index'])->middleware('can:read,acl-buttons');
    Route::post('buttons', [ButtonController::class, 'store'])->middleware('can:create,acl-buttons');
    Route::put('buttons/{button}', [ButtonController::class, 'update'])->middleware('can:update,acl-buttons');
    Route::delete('buttons/{button}', [ButtonController::class, 'destroy'])->middleware('can:delete,acl-buttons');

    // Country master
    Route::get('countries', [CountryMasterController::class, 'index'])->middleware('can:read,masters-country');
    Route::post('countries', [CountryMasterController::class, 'store'])->middleware('can:create,masters-country');
    Route::get('countries/{country}', [CountryMasterController::class, 'show'])->middleware('can:read,masters-country');
    Route::put('countries/{country}', [CountryMasterController::class, 'update'])->middleware('can:update,masters-country');
    Route::delete('countries/{country}', [CountryMasterController::class, 'destroy'])->middleware('can:delete,masters-country');

    // City master
    Route::get('cities', [CityMasterController::class, 'index'])->middleware('can:read,masters-city');
    Route::post('cities', [CityMasterController::class, 'store'])->middleware('can:create,masters-city');
    Route::get('cities/{city}', [CityMasterController::class, 'show'])->middleware('can:read,masters-city');
    Route::put('cities/{city}', [CityMasterController::class, 'update'])->middleware('can:update,masters-city');
    Route::delete('cities/{city}', [CityMasterController::class, 'destroy'])->middleware('can:delete,masters-city');

    // State master
    Route::get('states', [StateMasterController::class, 'index'])->middleware('can:read,masters-state');
    Route::post('states', [StateMasterController::class, 'store'])->middleware('can:create,masters-state');
    Route::get('states/{state}', [StateMasterController::class, 'show'])->middleware('can:read,masters-state');
    Route::put('states/{state}', [StateMasterController::class, 'update'])->middleware('can:update,masters-state');
    Route::delete('states/{state}', [StateMasterController::class, 'destroy'])->middleware('can:delete,masters-state');

    // Location master
    Route::get('locations', [LocationMasterController::class, 'index'])->middleware('can:read,masters-location');
    Route::post('locations', [LocationMasterController::class, 'store'])->middleware('can:create,masters-location');
    Route::get('locations/{location}', [LocationMasterController::class, 'show'])->middleware('can:read,masters-location');
    Route::put('locations/{location}', [LocationMasterController::class, 'update'])->middleware('can:update,masters-location');
    Route::delete('locations/{location}', [LocationMasterController::class, 'destroy'])->middleware('can:delete,masters-location');

    // Department master
    Route::get('departments', [DepartmentMasterController::class, 'index'])->middleware('can:read,masters-department');
    Route::post('departments', [DepartmentMasterController::class, 'store'])->middleware('can:create,masters-department');
    Route::get('departments/{department}', [DepartmentMasterController::class, 'show'])->middleware('can:read,masters-department');
    Route::put('departments/{department}', [DepartmentMasterController::class, 'update'])->middleware('can:update,masters-department');
    Route::delete('departments/{department}', [DepartmentMasterController::class, 'destroy'])->middleware('can:delete,masters-department');

    // Medicine category master
    Route::get('medicinecategories', [MedicineCategoryMasterController::class, 'index'])->middleware('can:read,masters-medicinecategory');
    Route::post('medicinecategories', [MedicineCategoryMasterController::class, 'store'])->middleware('can:create,masters-medicinecategory');
    Route::get('medicinecategories/{medicinecategory}', [MedicineCategoryMasterController::class, 'show'])->middleware('can:read,masters-medicinecategory');
    Route::put('medicinecategories/{medicinecategory}', [MedicineCategoryMasterController::class, 'update'])->middleware('can:update,masters-medicinecategory');
    Route::delete('medicinecategories/{medicinecategory}', [MedicineCategoryMasterController::class, 'destroy'])->middleware('can:delete,masters-medicinecategory');

    // Voucher type master
    Route::get('vouchertypes', [VoucherTypeMasterController::class, 'index'])->middleware('can:read,masters-vouchertype');
    Route::post('vouchertypes', [VoucherTypeMasterController::class, 'store'])->middleware('can:create,masters-vouchertype');
    Route::get('vouchertypes/{vouchertype}', [VoucherTypeMasterController::class, 'show'])->middleware('can:read,masters-vouchertype');
    Route::put('vouchertypes/{vouchertype}', [VoucherTypeMasterController::class, 'update'])->middleware('can:update,masters-vouchertype');
    Route::delete('vouchertypes/{vouchertype}', [VoucherTypeMasterController::class, 'destroy'])->middleware('can:delete,masters-vouchertype');

    // Voucher particular master
    Route::get('voucherparticulars', [VoucherParticularMasterController::class, 'index'])->middleware('can:read,masters-voucherparticular');
    Route::post('voucherparticulars', [VoucherParticularMasterController::class, 'store'])->middleware('can:create,masters-voucherparticular');
    Route::get('voucherparticulars/{voucherparticular}', [VoucherParticularMasterController::class, 'show'])->middleware('can:read,masters-voucherparticular');
    Route::put('voucherparticulars/{voucherparticular}', [VoucherParticularMasterController::class, 'update'])->middleware('can:update,masters-voucherparticular');
    Route::delete('voucherparticulars/{voucherparticular}', [VoucherParticularMasterController::class, 'destroy'])->middleware('can:delete,masters-voucherparticular');

    // Designation master
    Route::get('designations', [DesignationMasterController::class, 'index'])->middleware('can:read,masters-designation');
    Route::post('designations', [DesignationMasterController::class, 'store'])->middleware('can:create,masters-designation');
    Route::get('designations/{designation}', [DesignationMasterController::class, 'show'])->middleware('can:read,masters-designation');
    Route::put('designations/{designation}', [DesignationMasterController::class, 'update'])->middleware('can:update,masters-designation');
    Route::delete('designations/{designation}', [DesignationMasterController::class, 'destroy'])->middleware('can:delete,masters-designation');

    // Relation master
    Route::get('relations', [RelationMasterController::class, 'index'])->middleware('can:read,masters-relation');
    Route::post('relations', [RelationMasterController::class, 'store'])->middleware('can:create,masters-relation');
    Route::get('relations/{relation}', [RelationMasterController::class, 'show'])->middleware('can:read,masters-relation');
    Route::put('relations/{relation}', [RelationMasterController::class, 'update'])->middleware('can:update,masters-relation');
    Route::delete('relations/{relation}', [RelationMasterController::class, 'destroy'])->middleware('can:delete,masters-relation');

    // Education type master
    Route::get('educationtypes', [EducationTypeMasterController::class, 'index'])->middleware('can:read,masters-educationtype');
    Route::post('educationtypes', [EducationTypeMasterController::class, 'store'])->middleware('can:create,masters-educationtype');
    Route::get('educationtypes/{educationtype}', [EducationTypeMasterController::class, 'show'])->middleware('can:read,masters-educationtype');
    Route::put('educationtypes/{educationtype}', [EducationTypeMasterController::class, 'update'])->middleware('can:update,masters-educationtype');
    Route::delete('educationtypes/{educationtype}', [EducationTypeMasterController::class, 'destroy'])->middleware('can:delete,masters-educationtype');

    // Document type master
    Route::get('doctypes', [DocTypeMasterController::class, 'index'])->middleware('can:read,masters-doctype');
    Route::post('doctypes', [DocTypeMasterController::class, 'store'])->middleware('can:create,masters-doctype');
    Route::get('doctypes/{doctype}', [DocTypeMasterController::class, 'show'])->middleware('can:read,masters-doctype');
    Route::put('doctypes/{doctype}', [DocTypeMasterController::class, 'update'])->middleware('can:update,masters-doctype');
    Route::delete('doctypes/{doctype}', [DocTypeMasterController::class, 'destroy'])->middleware('can:delete,masters-doctype');

    // Blood group master
    Route::get('bloodgroups', [BloodGroupMasterController::class, 'index'])->middleware('can:read,masters-bloodgroup');
    Route::post('bloodgroups', [BloodGroupMasterController::class, 'store'])->middleware('can:create,masters-bloodgroup');
    Route::get('bloodgroups/{bloodgroup}', [BloodGroupMasterController::class, 'show'])->middleware('can:read,masters-bloodgroup');
    Route::put('bloodgroups/{bloodgroup}', [BloodGroupMasterController::class, 'update'])->middleware('can:update,masters-bloodgroup');
    Route::delete('bloodgroups/{bloodgroup}', [BloodGroupMasterController::class, 'destroy'])->middleware('can:delete,masters-bloodgroup');

    // Title prefix master
    Route::get('titleprefixes', [TitlePrefixMasterController::class, 'index'])->middleware('can:read,masters-titleprefix');
    Route::post('titleprefixes', [TitlePrefixMasterController::class, 'store'])->middleware('can:create,masters-titleprefix');
    Route::get('titleprefixes/{titleprefix}', [TitlePrefixMasterController::class, 'show'])->middleware('can:read,masters-titleprefix');
    Route::put('titleprefixes/{titleprefix}', [TitlePrefixMasterController::class, 'update'])->middleware('can:update,masters-titleprefix');
    Route::delete('titleprefixes/{titleprefix}', [TitlePrefixMasterController::class, 'destroy'])->middleware('can:delete,masters-titleprefix');

    // Bank master
    Route::get('banks', [BankMasterController::class, 'index'])->middleware('can:read,masters-bank');
    Route::post('banks', [BankMasterController::class, 'store'])->middleware('can:create,masters-bank');
    Route::get('banks/{bank}', [BankMasterController::class, 'show'])->middleware('can:read,masters-bank');
    Route::put('banks/{bank}', [BankMasterController::class, 'update'])->middleware('can:update,masters-bank');
    Route::delete('banks/{bank}', [BankMasterController::class, 'destroy'])->middleware('can:delete,masters-bank');

    // Doctor master
    Route::get('doctors', [DoctorMasterController::class, 'index'])->middleware('can:read,masters-doctor');
    Route::post('doctors', [DoctorMasterController::class, 'store'])->middleware('can:create,masters-doctor');
    Route::get('doctors/{doctor}', [DoctorMasterController::class, 'show'])->middleware('can:read,masters-doctor');
    Route::put('doctors/{doctor}', [DoctorMasterController::class, 'update'])->middleware('can:update,masters-doctor');
    Route::delete('doctors/{doctor}', [DoctorMasterController::class, 'destroy'])->middleware('can:delete,masters-doctor');

    // Center master
    Route::get('centers', [CenterMasterController::class, 'index'])->middleware('can:read,masters-center');
    Route::post('centers', [CenterMasterController::class, 'store'])->middleware('can:create,masters-center');
    Route::get('centers/list', [UserController::class, 'centers'])->middleware('can:read,acl-users');
    Route::get('centers/{center}', [CenterMasterController::class, 'show'])->middleware('can:read,masters-center');
    Route::put('centers/{center}', [CenterMasterController::class, 'update'])->middleware('can:update,masters-center');
    Route::delete('centers/{center}', [CenterMasterController::class, 'destroy'])->middleware('can:delete,masters-center');

    // Item category master
    Route::get('itemcategories', [ItemCategoryMasterController::class, 'index'])->middleware('can:read,masters-itemcategory');
    Route::post('itemcategories', [ItemCategoryMasterController::class, 'store'])->middleware('can:create,masters-itemcategory');
    Route::get('itemcategories/{itemcategory}', [ItemCategoryMasterController::class, 'show'])->middleware('can:read,masters-itemcategory');
    Route::put('itemcategories/{itemcategory}', [ItemCategoryMasterController::class, 'update'])->middleware('can:update,masters-itemcategory');
    Route::delete('itemcategories/{itemcategory}', [ItemCategoryMasterController::class, 'destroy'])->middleware('can:delete,masters-itemcategory');

    // Item master
    Route::get('items', [ItemMasterController::class, 'index'])->middleware('can:read,masters-item');
    Route::post('items', [ItemMasterController::class, 'store'])->middleware('can:create,masters-item');
    Route::get('items/{item}', [ItemMasterController::class, 'show'])->middleware('can:read,masters-item');
    Route::put('items/{item}', [ItemMasterController::class, 'update'])->middleware('can:update,masters-item');
    Route::delete('items/{item}', [ItemMasterController::class, 'destroy'])->middleware('can:delete,masters-item');

    // Supplier master
    Route::get('suppliers', [SupplierMasterController::class, 'index'])->middleware('can:read,masters-supplier');
    Route::post('suppliers', [SupplierMasterController::class, 'store'])->middleware('can:create,masters-supplier');
    Route::get('suppliers/{supplier}', [SupplierMasterController::class, 'show'])->middleware('can:read,masters-supplier');
    Route::put('suppliers/{supplier}', [SupplierMasterController::class, 'update'])->middleware('can:update,masters-supplier');
    Route::delete('suppliers/{supplier}', [SupplierMasterController::class, 'destroy'])->middleware('can:delete,masters-supplier');

    // Vehicle master
    Route::get('vehicles', [VehicleMasterController::class, 'index'])->middleware('can:read,masters-vehicle');
    Route::post('vehicles', [VehicleMasterController::class, 'store'])->middleware('can:create,masters-vehicle');
    Route::get('vehicles/centers', [VehicleMasterController::class, 'centers'])->middleware('can:read,masters-vehicle');
    Route::get('vehicles/{vehicle}', [VehicleMasterController::class, 'show'])->middleware('can:read,masters-vehicle');
    Route::put('vehicles/{vehicle}', [VehicleMasterController::class, 'update'])->middleware('can:update,masters-vehicle');
    Route::delete('vehicles/{vehicle}', [VehicleMasterController::class, 'destroy'])->middleware('can:delete,masters-vehicle');

    // Medicine type master
    Route::get('medicinetypes', [MedicineTypeMasterController::class, 'index'])->middleware('can:read,masters-medicinetype');
    Route::post('medicinetypes', [MedicineTypeMasterController::class, 'store'])->middleware('can:create,masters-medicinetype');
    Route::get('medicinetypes/{medicinetype}', [MedicineTypeMasterController::class, 'show'])->middleware('can:read,masters-medicinetype');
    Route::put('medicinetypes/{medicinetype}', [MedicineTypeMasterController::class, 'update'])->middleware('can:update,masters-medicinetype');
    Route::delete('medicinetypes/{medicinetype}', [MedicineTypeMasterController::class, 'destroy'])->middleware('can:delete,masters-medicinetype');

    // Medicine master
    Route::get('medicines/dependencies', [MedicineMasterController::class, 'dependencies'])->middleware('can:read,masters-medicinemaster');
    Route::get('medicines', [MedicineMasterController::class, 'index'])->middleware('can:read,masters-medicinemaster');
    Route::post('medicines', [MedicineMasterController::class, 'store'])->middleware('can:create,masters-medicinemaster');
    Route::get('medicines/{medicine}', [MedicineMasterController::class, 'show'])->middleware('can:read,masters-medicinemaster');
    Route::put('medicines/{medicine}', [MedicineMasterController::class, 'update'])->middleware('can:update,masters-medicinemaster');
    Route::delete('medicines/{medicine}', [MedicineMasterController::class, 'destroy'])->middleware('can:delete,masters-medicinemaster');

    // Patient expenses master
    Route::get('patientexpenses', [PatientExpensesMasterController::class, 'index'])->middleware('can:read,masters-patientexpenses');
    Route::post('patientexpenses', [PatientExpensesMasterController::class, 'store'])->middleware('can:create,masters-patientexpenses');
    Route::get('patientexpenses/{patientexpense}', [PatientExpensesMasterController::class, 'show'])->middleware('can:read,masters-patientexpenses');
    Route::put('patientexpenses/{patientexpense}', [PatientExpensesMasterController::class, 'update'])->middleware('can:update,masters-patientexpenses');
    Route::delete('patientexpenses/{patientexpense}', [PatientExpensesMasterController::class, 'destroy'])->middleware('can:delete,masters-patientexpenses');

    // Reference by master
    Route::get('referencebys', [ReferenceByMasterController::class, 'index'])->middleware('can:read,masters-referenceby');
    Route::post('referencebys', [ReferenceByMasterController::class, 'store'])->middleware('can:create,masters-referenceby');
    Route::get('referencebys/{referenceby}', [ReferenceByMasterController::class, 'show'])->middleware('can:read,masters-referenceby');
    Route::put('referencebys/{referenceby}', [ReferenceByMasterController::class, 'update'])->middleware('can:update,masters-referenceby');
    Route::delete('referencebys/{referenceby}', [ReferenceByMasterController::class, 'destroy'])->middleware('can:delete,masters-referenceby');

    // Grade master
    Route::get('grades', [GradeMasterController::class, 'index'])->middleware('can:read,masters-grade');
    Route::post('grades', [GradeMasterController::class, 'store'])->middleware('can:create,masters-grade');
    Route::get('grades/{grade}', [GradeMasterController::class, 'show'])->middleware('can:read,masters-grade');
    Route::put('grades/{grade}', [GradeMasterController::class, 'update'])->middleware('can:update,masters-grade');
    Route::delete('grades/{grade}', [GradeMasterController::class, 'destroy'])->middleware('can:delete,masters-grade');

    // Holiday master
    Route::get('holidays', [MonthwiseHolidayMasterController::class, 'index'])->middleware('can:read,masters-holiday');
    Route::post('holidays', [MonthwiseHolidayMasterController::class, 'store'])->middleware('can:create,masters-holiday');
    Route::get('holidays/{holiday}', [MonthwiseHolidayMasterController::class, 'show'])->middleware('can:read,masters-holiday');
    Route::put('holidays/{holiday}', [MonthwiseHolidayMasterController::class, 'update'])->middleware('can:update,masters-holiday');
    Route::delete('holidays/{holiday}', [MonthwiseHolidayMasterController::class, 'destroy'])->middleware('can:delete,masters-holiday');

    // Contact type master
    Route::get('contacttypes', [ContactTypeMasterController::class, 'index'])->middleware('can:read,masters-contacttype');
    Route::post('contacttypes', [ContactTypeMasterController::class, 'store'])->middleware('can:create,masters-contacttype');
    Route::get('contacttypes/{contacttype}', [ContactTypeMasterController::class, 'show'])->middleware('can:read,masters-contacttype');
    Route::put('contacttypes/{contacttype}', [ContactTypeMasterController::class, 'update'])->middleware('can:update,masters-contacttype');
    Route::delete('contacttypes/{contacttype}', [ContactTypeMasterController::class, 'destroy'])->middleware('can:delete,masters-contacttype');

    // Agency master
    Route::get('agencies', [AgencyMasterController::class, 'index'])->middleware('can:read,masters-agency');
    Route::post('agencies', [AgencyMasterController::class, 'store'])->middleware('can:create,masters-agency');
    Route::get('agencies/{agency}', [AgencyMasterController::class, 'show'])->middleware('can:read,masters-agency');
    Route::put('agencies/{agency}', [AgencyMasterController::class, 'update'])->middleware('can:update,masters-agency');
    Route::delete('agencies/{agency}', [AgencyMasterController::class, 'destroy'])->middleware('can:delete,masters-agency');

    // Salary master
    Route::get('salaries/dependencies', [SalaryMasterController::class, 'dependencies'])->middleware('can:read,masters-salarymaster');
    Route::get('salaries', [SalaryMasterController::class, 'index'])->middleware('can:read,masters-salarymaster');
    Route::post('salaries', [SalaryMasterController::class, 'store'])->middleware('can:create,masters-salarymaster');
    Route::get('salaries/{salary}', [SalaryMasterController::class, 'show'])->middleware('can:read,masters-salarymaster');
    Route::put('salaries/{salary}', [SalaryMasterController::class, 'update'])->middleware('can:update,masters-salarymaster');
    Route::delete('salaries/{salary}', [SalaryMasterController::class, 'destroy'])->middleware('can:delete,masters-salarymaster');

    // Salary module - Employee Salary Master
    Route::get('salary-emp-salaries/dependencies', [SalaryEmpSalaryController::class, 'dependencies'])->middleware('can:read,salary-emp-salary-master');
    Route::get('salary-emp-salaries', [SalaryEmpSalaryController::class, 'index'])->middleware('can:read,salary-emp-salary-master');
    Route::post('salary-emp-salaries', [SalaryEmpSalaryController::class, 'store'])->middleware('can:create,salary-emp-salary-master');
    Route::get('salary-emp-salaries/{empSalary}', [SalaryEmpSalaryController::class, 'show'])->middleware('can:read,salary-emp-salary-master');
    Route::put('salary-emp-salaries/{empSalary}', [SalaryEmpSalaryController::class, 'update'])->middleware('can:update,salary-emp-salary-master');
    Route::delete('salary-emp-salaries/{empSalary}', [SalaryEmpSalaryController::class, 'destroy'])->middleware('can:delete,salary-emp-salary-master');

    // DCT Reference List master
    Route::get('dctreferences', [DctReferenceListController::class, 'index'])->middleware('can:read,masters-dctreference');
    Route::post('dctreferences', [DctReferenceListController::class, 'store'])->middleware('can:create,masters-dctreference');
    Route::get('dctreferences/{dctreference}', [DctReferenceListController::class, 'show'])->middleware('can:read,masters-dctreference');
    Route::put('dctreferences/{dctreference}', [DctReferenceListController::class, 'update'])->middleware('can:update,masters-dctreference');
    Route::delete('dctreferences/{dctreference}', [DctReferenceListController::class, 'destroy'])->middleware('can:delete,masters-dctreference');

    // Leave type master
    Route::get('leavetypes', [LeaveTypeMasterController::class, 'index'])->middleware('can:read,masters-leavetype');
    Route::post('leavetypes', [LeaveTypeMasterController::class, 'store'])->middleware('can:create,masters-leavetype');
    Route::get('leavetypes/{leavetype}', [LeaveTypeMasterController::class, 'show'])->middleware('can:read,masters-leavetype');
    Route::put('leavetypes/{leavetype}', [LeaveTypeMasterController::class, 'update'])->middleware('can:update,masters-leavetype');
    Route::delete('leavetypes/{leavetype}', [LeaveTypeMasterController::class, 'destroy'])->middleware('can:delete,masters-leavetype');

    // Company master
    Route::post('companies/image', [CompanyMasterController::class, 'uploadImage'])->middleware('can:create|update,masters-company');
    Route::get('companies', [CompanyMasterController::class, 'index'])->middleware('can:read,masters-company');
    Route::post('companies', [CompanyMasterController::class, 'store'])->middleware('can:create,masters-company');
    Route::get('companies/{company}', [CompanyMasterController::class, 'show'])->middleware('can:read,masters-company');
    Route::put('companies/{company}', [CompanyMasterController::class, 'update'])->middleware('can:update,masters-company');
    Route::delete('companies/{company}', [CompanyMasterController::class, 'destroy'])->middleware('can:delete,masters-company');

    // Patient Receipt Amount Bifurcation Type Master
    Route::get('patient-receipt-amount-bifurcation-types', [PatientReceiptAmountBifurcationTypeMasterController::class, 'index'])->middleware('can:read,masters-patientreceiptamountbifurcationtype');
    Route::get('patient-receipt-amount-bifurcation-types/{type}', [PatientReceiptAmountBifurcationTypeMasterController::class, 'show'])->middleware('can:read,masters-patientreceiptamountbifurcationtype');
    Route::post('patient-receipt-amount-bifurcation-types', [PatientReceiptAmountBifurcationTypeMasterController::class, 'store'])->middleware('can:create,masters-patientreceiptamountbifurcationtype');
    Route::put('patient-receipt-amount-bifurcation-types/{type}', [PatientReceiptAmountBifurcationTypeMasterController::class, 'update'])->middleware('can:update,masters-patientreceiptamountbifurcationtype');
    Route::delete('patient-receipt-amount-bifurcation-types/{type}', [PatientReceiptAmountBifurcationTypeMasterController::class, 'destroy'])->middleware('can:delete,masters-patientreceiptamountbifurcationtype');

    // Receipt Payment Mode Master
    Route::get('receipt-payment-modes', [ReceiptPaymentModeMasterController::class, 'index'])->middleware('can:read,masters-receiptpaymentmode');
    Route::get('receipt-payment-modes/{mode}', [ReceiptPaymentModeMasterController::class, 'show'])->middleware('can:read,masters-receiptpaymentmode');
    Route::post('receipt-payment-modes', [ReceiptPaymentModeMasterController::class, 'store'])->middleware('can:create,masters-receiptpaymentmode');
    Route::put('receipt-payment-modes/{mode}', [ReceiptPaymentModeMasterController::class, 'update'])->middleware('can:update,masters-receiptpaymentmode');
    Route::delete('receipt-payment-modes/{mode}', [ReceiptPaymentModeMasterController::class, 'destroy'])->middleware('can:delete,masters-receiptpaymentmode');

    // JV Type Master
    Route::get('jv-types', [JvTypeMasterController::class, 'index'])->middleware('can:read,masters-jvtype');
    Route::get('jv-types/{type}', [JvTypeMasterController::class, 'show'])->middleware('can:read,masters-jvtype');
    Route::post('jv-types', [JvTypeMasterController::class, 'store'])->middleware('can:create,masters-jvtype');
    Route::put('jv-types/{type}', [JvTypeMasterController::class, 'update'])->middleware('can:update,masters-jvtype');
    Route::delete('jv-types/{type}', [JvTypeMasterController::class, 'destroy'])->middleware('can:delete,masters-jvtype');

    // Patient master
    Route::get('patients', [PatientMasterController::class, 'index'])->middleware('can:read,patients-master');
    Route::get('patients/dependencies', [PatientMasterController::class, 'dependencies'])->middleware('can:read,patients-master');
    Route::get('patients/{patient}', [PatientMasterController::class, 'show'])->middleware('can:read,patients-master');
    Route::post('patients', [PatientMasterController::class, 'store'])->middleware('can:create,patients-master');
    Route::put('patients/{patient}', [PatientMasterController::class, 'update'])->middleware('can:update,patients-master');
    Route::delete('patients/{patient}', [PatientMasterController::class, 'destroy'])->middleware('can:delete,patients-master');
    Route::get('patients/{patient}/family', [PatientMasterController::class, 'familyIndex'])->middleware('can:read,patients-master');
    Route::post('patients/{patient}/family', [PatientMasterController::class, 'familyStore'])->middleware('can:update,patients-master');
    Route::get('patients/{patient}/psychiatric', [PatientMasterController::class, 'psychiatricIndex'])->middleware('can:read,patients-master');
    Route::post('patients/{patient}/psychiatric', [PatientMasterController::class, 'psychiatricStore'])->middleware('can:update,patients-master');
    Route::get('patients/{patient}/nominee', [PatientMasterController::class, 'nomineeIndex'])->middleware('can:read,patients-master');
    Route::post('patients/{patient}/nominee', [PatientMasterController::class, 'nomineeStore'])->middleware('can:update,patients-master');

    // Salary module - Employee Extra Work
    Route::get('salary-extra-works/dependencies', [SalaryExtraWorkController::class, 'dependencies'])->middleware('can:read,salary-emp-extra-work');
    // Declared before the {extraWork} routes so the literal segments are not captured by that parameter.
    Route::get('salary-extra-works/search-employees', [SalaryExtraWorkController::class, 'searchEmployees'])->middleware('can:create,salary-emp-extra-work');
    // Declared before the {extraWork} routes so "report" is not captured by that
    // parameter. Gated on export rather than read: a report hands over every
    // matching row, not just the page on screen.
    Route::get('salary-extra-works/report', [SalaryExtraWorkController::class, 'report'])->middleware('can:export,salary-emp-extra-work');
    Route::get('salary-extra-works/report-companies', [SalaryExtraWorkController::class, 'reportCompanies'])->middleware('can:export,salary-emp-extra-work');
    Route::get('salary-extra-works', [SalaryExtraWorkController::class, 'index'])->middleware('can:read,salary-emp-extra-work');
    Route::post('salary-extra-works', [SalaryExtraWorkController::class, 'store'])->middleware('can:create,salary-emp-extra-work');
    Route::get('salary-extra-works/{extraWork}', [SalaryExtraWorkController::class, 'show'])->middleware('can:read,salary-emp-extra-work');
    Route::put('salary-extra-works/{extraWork}', [SalaryExtraWorkController::class, 'update'])->middleware('can:update,salary-emp-extra-work');
    Route::delete('salary-extra-works/{extraWork}', [SalaryExtraWorkController::class, 'destroy'])->middleware('can:delete,salary-emp-extra-work');

    // Salary module - Employee Seperation
    Route::get('salary-separations/dependencies', [SalarySeperationController::class, 'dependencies'])->middleware('can:read,salary-emp-separation');
    Route::get('salary-separations', [SalarySeperationController::class, 'index'])->middleware('can:read,salary-emp-separation');
    Route::post('salary-separations', [SalarySeperationController::class, 'store'])->middleware('can:create,salary-emp-separation');
    Route::get('salary-separations/{separation}', [SalarySeperationController::class, 'show'])->middleware('can:read,salary-emp-separation');
    Route::put('salary-separations/{separation}', [SalarySeperationController::class, 'update'])->middleware('can:update,salary-emp-separation');
    Route::delete('salary-separations/{separation}', [SalarySeperationController::class, 'destroy'])->middleware('can:delete,salary-emp-separation');

    // Salary module - Employee Leave Details
    Route::get('salary-leave-applications/dependencies', [SalaryLeaveDetailsController::class, 'dependencies'])->middleware('can:read,salary-emp-leave-details');
    Route::get('salary-leave-applications', [SalaryLeaveDetailsController::class, 'index'])->middleware('can:read,salary-emp-leave-details');
    Route::post('salary-leave-applications', [SalaryLeaveDetailsController::class, 'store'])->middleware('can:create,salary-emp-leave-details');
    Route::get('salary-leave-applications/{leaveApplication}', [SalaryLeaveDetailsController::class, 'show'])->middleware('can:read,salary-emp-leave-details');
    Route::put('salary-leave-applications/{leaveApplication}', [SalaryLeaveDetailsController::class, 'update'])->middleware('can:update,salary-emp-leave-details');
    Route::delete('salary-leave-applications/{leaveApplication}', [SalaryLeaveDetailsController::class, 'destroy'])->middleware('can:delete,salary-emp-leave-details');

    // Salary module - Emp Attendance (Late Marks)
    Route::get('salary-emp-attendances/dependencies', [SalaryAttendanceController::class, 'dependencies'])->middleware('can:read,salary-emp-attendance');
    Route::get('salary-emp-attendances', [SalaryAttendanceController::class, 'index'])->middleware('can:read,salary-emp-attendance');
    Route::post('salary-emp-attendances', [SalaryAttendanceController::class, 'store'])->middleware('can:create,salary-emp-attendance');
    Route::get('salary-emp-attendances/{attendance}', [SalaryAttendanceController::class, 'show'])->middleware('can:read,salary-emp-attendance');
    Route::put('salary-emp-attendances/{attendance}', [SalaryAttendanceController::class, 'update'])->middleware('can:update,salary-emp-attendance');
    Route::delete('salary-emp-attendances/{attendance}', [SalaryAttendanceController::class, 'destroy'])->middleware('can:delete,salary-emp-attendance');

    // Salary module - Other Deduction
    Route::get('salary-other-deductions/dependencies', [SalaryOtherDeductionController::class, 'dependencies'])->middleware('can:read,salary-emp-other-deduction');
    Route::get('salary-other-deductions', [SalaryOtherDeductionController::class, 'index'])->middleware('can:read,salary-emp-other-deduction');
    Route::post('salary-other-deductions', [SalaryOtherDeductionController::class, 'store'])->middleware('can:create,salary-emp-other-deduction');
    Route::get('salary-other-deductions/{deduction}', [SalaryOtherDeductionController::class, 'show'])->middleware('can:read,salary-emp-other-deduction');
    Route::put('salary-other-deductions/{deduction}', [SalaryOtherDeductionController::class, 'update'])->middleware('can:update,salary-emp-other-deduction');
    Route::delete('salary-other-deductions/{deduction}', [SalaryOtherDeductionController::class, 'destroy'])->middleware('can:delete,salary-emp-other-deduction');

    // Application settings - administrators only. The application-settings
    // subject is granted to the Admin role alone (see ApplicationSettingsSeeder),
    // and the controller re-checks PermissionService::isAdmin() on top of that.
    Route::get('application-settings', [ApplicationSettingController::class, 'show'])->middleware('can:read,application-settings');
    Route::put('application-settings', [ApplicationSettingController::class, 'update'])->middleware('can:update,application-settings');

    // System setup (admin-only): migrations + base/demo seeders.
    Route::get('system-setup/status', [SystemSetupController::class, 'status'])->middleware('can:read,application-settings');
    Route::post('system-setup/migrate', [SystemSetupController::class, 'migrate'])->middleware('can:update,application-settings');
    Route::post('system-setup/seed-base', [SystemSetupController::class, 'seedBase'])->middleware('can:update,application-settings');
    Route::post('system-setup/seed-demo', [SystemSetupController::class, 'seedDemo'])->middleware('can:update,application-settings');

    Route::get('report-layout', [ReportLayoutController::class, 'show'])->middleware('can:read,report-layout');
    Route::put('report-layout', [ReportLayoutController::class, 'update'])->middleware('can:update,report-layout');
    // Application rules - display-only help text shown by the reusable "Rules"
    // button. The admin screens (maintaining the text) are administrators only,
    // exactly like application-settings.
    //
    // Declared before the {rule} parameter routes so "page" is never captured as
    // a rule id. forPage() is open to every authenticated user because the rules
    // are shown on pages they can already open; the controller checks `read` on
    // the requested pageKey (the CASL subject) server-side before returning
    // anything, so the subject is verified rather than trusted from the client.
    Route::get('application-rules/page', [ApplicationRuleController::class, 'forPage']);
    Route::get('application-rules', [ApplicationRuleController::class, 'index'])->middleware('can:read,application-rules');
    Route::post('application-rules', [ApplicationRuleController::class, 'store'])->middleware('can:create,application-rules');
    Route::post('application-rules/{rule}/status', [ApplicationRuleController::class, 'toggleStatus'])->middleware('can:update,application-rules');
    Route::get('application-rules/{rule}', [ApplicationRuleController::class, 'show'])->middleware('can:read,application-rules');
    Route::put('application-rules/{rule}', [ApplicationRuleController::class, 'update'])->middleware('can:update,application-rules');
    Route::delete('application-rules/{rule}', [ApplicationRuleController::class, 'destroy'])->middleware('can:delete,application-rules');

    // Salary module - Employee Details (Employee Master)
    Route::get('employees', [SalaryEmployeeController::class, 'options']);
    Route::get('salary-emp-details/dependencies', [SalaryEmployeeController::class, 'dependencies'])->middleware('can:read,salary-emp-details');
    Route::get('salary-emp-details', [SalaryEmployeeController::class, 'index'])->middleware('can:read,salary-emp-details');
    Route::post('salary-emp-details', [SalaryEmployeeController::class, 'store'])->middleware('can:create,salary-emp-details');
    Route::get('salary-emp-details/{employee}', [SalaryEmployeeController::class, 'show'])->middleware('can:read,salary-emp-details');
    Route::put('salary-emp-details/{employee}', [SalaryEmployeeController::class, 'update'])->middleware('can:update,salary-emp-details');
    Route::delete('salary-emp-details/{employee}', [SalaryEmployeeController::class, 'destroy'])->middleware('can:delete,salary-emp-details');

    // Salary module - Employee Documents (file attachments)
    // Declared before the {employee} routes above so the literal segments are not
    // captured by that parameter.
    Route::post('salary-emp-docs/upload', [SalaryEmployeeController::class, 'uploadDocFile'])->middleware('can:create,salary-emp-details');
    Route::get('salary-emp-docs/{docFile}/download', [SalaryEmployeeController::class, 'downloadDocFile'])->middleware('can:read,salary-emp-details');
    Route::delete('salary-emp-docs/{docFile}', [SalaryEmployeeController::class, 'destroyDocFile'])->middleware('can:delete,salary-emp-details');

    // Salary module - Salary Remarks
    Route::get('salary-salary-remarks/dependencies', [SalaryRemarksController::class, 'dependencies'])->middleware('can:read,salary-salary-remarks');
    Route::get('salary-salary-remarks', [SalaryRemarksController::class, 'index'])->middleware('can:read,salary-salary-remarks');
    Route::post('salary-salary-remarks', [SalaryRemarksController::class, 'store'])->middleware('can:create,salary-salary-remarks');
    Route::get('salary-salary-remarks/{salaryRemark}', [SalaryRemarksController::class, 'show'])->middleware('can:read,salary-salary-remarks');
    Route::put('salary-salary-remarks/{salaryRemark}', [SalaryRemarksController::class, 'update'])->middleware('can:update,salary-salary-remarks');
    Route::delete('salary-salary-remarks/{salaryRemark}', [SalaryRemarksController::class, 'destroy'])->middleware('can:delete,salary-salary-remarks');

    // Personalized navbar shortcuts (per-user UI preference, no ACL subject)
    Route::get('shortcuts', [ShortcutController::class, 'index']);
    Route::put('shortcuts', [ShortcutController::class, 'update']);

    // AI Assistant
    Route::get('ai/config', [AIController::class, 'config']);
    Route::get('ai/conversations', [AIController::class, 'index'])->middleware('can:read,ai-assistant');
    Route::post('ai/conversations', [AIController::class, 'store'])->middleware('can:create,ai-assistant');
    Route::get('ai/conversations/{conversation}', [AIController::class, 'show'])->middleware('can:read,ai-assistant');
    Route::put('ai/conversations/{conversation}', [AIController::class, 'update'])->middleware('can:create,ai-assistant');
    Route::put('ai/conversations/{conversation}/pin', [AIController::class, 'pin'])->middleware('can:create,ai-assistant');
    Route::put('ai/conversations/{conversation}/archive', [AIController::class, 'archive'])->middleware('can:create,ai-assistant');
    Route::delete('ai/conversations/{conversation}', [AIController::class, 'destroy'])->middleware('can:create,ai-assistant');
    Route::put('ai/messages/{message}', [AIController::class, 'editMessage'])->middleware('can:create,ai-assistant');
    Route::post('ai/messages/{message}/feedback', [AIController::class, 'feedback'])->middleware('can:create,ai-assistant');
    Route::post('ai/chat', [AIController::class, 'chat'])->middleware(['can:create,ai-assistant', 'throttle:ai']);
    Route::post('ai/attachments', [AIController::class, 'uploadAttachment'])->middleware(['can:create,ai-assistant', 'throttle:ai']);
    Route::get('ai/attachments/{token}', [AIController::class, 'attachmentDownload']);
    Route::post('ai/export', [AIController::class, 'export'])->middleware(['can:create,ai-export', 'throttle:ai']);
    Route::post('ai/backup', [AIController::class, 'backup'])->middleware(['can:create,ai-backup', 'throttle:ai']);
    Route::get('ai/downloads/{token}', [AIController::class, 'download']);

    // Knowledge documents (RAG index) - admin-managed shared library. Access is
    // re-checked inside the controller via PermissionService::isAdmin(); the
    // document-management middleware is intentionally not a can:{form} so the
    // admin-only rule stays in one place.
    Route::get('ai/documents', [AIController::class, 'documents']);
    Route::post('ai/documents', [AIController::class, 'storeDocument']);
    Route::post('ai/documents/{document}/reindex', [AIController::class, 'reindexDocument']);
    Route::delete('ai/documents/{document}', [AIController::class, 'destroyDocument']);

    // Inventory Purchase
    Route::get('inventory-purchases', [InventoryPurchaseController::class, 'index'])->middleware('can:read,inventory-purchase');
    Route::get('inventory-purchases/{purchase}', [InventoryPurchaseController::class, 'show'])->middleware('can:read,inventory-purchase');
    Route::post('inventory-purchases', [InventoryPurchaseController::class, 'store'])->middleware('can:create,inventory-purchase');
    Route::put('inventory-purchases/{purchase}', [InventoryPurchaseController::class, 'update'])->middleware('can:update,inventory-purchase');
    Route::delete('inventory-purchases/{purchase}', [InventoryPurchaseController::class, 'destroy'])->middleware('can:delete,inventory-purchase');

    // Inventory Stock (shares the purchase data model)
    Route::get('inventory-stocks', [InventoryPurchaseController::class, 'index'])->middleware('can:read,inventory-stock');
    Route::get('inventory-stocks/{purchase}', [InventoryPurchaseController::class, 'show'])->middleware('can:read,inventory-stock');
    Route::post('inventory-stocks', [InventoryPurchaseController::class, 'store'])->middleware('can:create,inventory-stock');
    Route::put('inventory-stocks/{purchase}', [InventoryPurchaseController::class, 'update'])->middleware('can:update,inventory-stock');
    Route::delete('inventory-stocks/{purchase}', [InventoryPurchaseController::class, 'destroy'])->middleware('can:delete,inventory-stock');

    // Inventory Request from Center
    Route::get('inventory-requests', [InventoryRequestController::class, 'index'])->middleware('can:read,inventory-request');
    Route::get('inventory-requests/{inventoryRequest}', [InventoryRequestController::class, 'show'])->middleware('can:read,inventory-request');
    Route::post('inventory-requests', [InventoryRequestController::class, 'store'])->middleware('can:create,inventory-request');
    Route::put('inventory-requests/{inventoryRequest}', [InventoryRequestController::class, 'update'])->middleware('can:update,inventory-request');
    Route::delete('inventory-requests/{inventoryRequest}', [InventoryRequestController::class, 'destroy'])->middleware('can:delete,inventory-request');

    // Inventory Issue to Center
    Route::get('inventory-issues', [InventoryIssueController::class, 'index'])->middleware('can:read,inventory-issue');
    Route::get('inventory-issues/{inventoryIssue}', [InventoryIssueController::class, 'show'])->middleware('can:read,inventory-issue');
    Route::post('inventory-issues', [InventoryIssueController::class, 'store'])->middleware('can:create,inventory-issue');
    Route::delete('inventory-issues/{inventoryIssue}', [InventoryIssueController::class, 'destroy'])->middleware('can:delete,inventory-issue');

    // Inventory Return (expired/expiring)
    Route::get('inventory-returns', [InventoryReturnController::class, 'index'])->middleware('can:read,inventory-return');
    Route::get('inventory-returns/{inventoryReturn}', [InventoryReturnController::class, 'show'])->middleware('can:read,inventory-return');
    Route::post('inventory-returns', [InventoryReturnController::class, 'store'])->middleware('can:create,inventory-return');
    Route::delete('inventory-returns/{inventoryReturn}', [InventoryReturnController::class, 'destroy'])->middleware('can:delete,inventory-return');

    // Patient Admission
    Route::get('patient-admissions', [PatientAdmissionController::class, 'index'])->middleware('can:read,patient-admission');
    Route::get('patient-admissions/{admission}', [PatientAdmissionController::class, 'show'])->middleware('can:read,patient-admission');
    Route::post('patient-admissions', [PatientAdmissionController::class, 'store'])->middleware('can:create,patient-admission');
    Route::put('patient-admissions/{admission}', [PatientAdmissionController::class, 'update'])->middleware('can:update,patient-admission');
    Route::delete('patient-admissions/{admission}', [PatientAdmissionController::class, 'destroy'])->middleware('can:delete,patient-admission');

    // Patient Discharge Summary
    Route::get('patient-discharge-summaries', [PatientDischargeSummaryController::class, 'index'])->middleware('can:read,patient-discharge-summary');
    Route::get('patient-discharge-summaries/{summary}', [PatientDischargeSummaryController::class, 'show'])->middleware('can:read,patient-discharge-summary');
    Route::post('patient-discharge-summaries', [PatientDischargeSummaryController::class, 'store'])->middleware('can:create,patient-discharge-summary');
    Route::put('patient-discharge-summaries/{summary}', [PatientDischargeSummaryController::class, 'update'])->middleware('can:update,patient-discharge-summary');
    Route::delete('patient-discharge-summaries/{summary}', [PatientDischargeSummaryController::class, 'destroy'])->middleware('can:delete,patient-discharge-summary');
    Route::get('patient-discharge-summaries/{summary}/pdf', [PatientDischargeSummaryController::class, 'pdf'])->middleware('can:read,patient-discharge-summary');

    // Patient Leave
    Route::get('patient-leaves', [PatientLeaveController::class, 'index'])->middleware('can:read,patient-leave');
    Route::get('patient-leaves/{leave}', [PatientLeaveController::class, 'show'])->middleware('can:read,patient-leave');
    Route::post('patient-leaves', [PatientLeaveController::class, 'store'])->middleware('can:create,patient-leave');
    Route::put('patient-leaves/{leave}', [PatientLeaveController::class, 'update'])->middleware('can:update,patient-leave');
    Route::delete('patient-leaves/{leave}', [PatientLeaveController::class, 'destroy'])->middleware('can:delete,patient-leave');

    // Patient Receipt
    Route::get('patient-receipts', [PatientReceiptController::class, 'index'])->middleware('can:read,patient-receipt');
    Route::get('patient-receipts/{receipt}', [PatientReceiptController::class, 'show'])->middleware('can:read,patient-receipt');
    Route::post('patient-receipts', [PatientReceiptController::class, 'store'])->middleware('can:create,patient-receipt');
    Route::put('patient-receipts/{receipt}', [PatientReceiptController::class, 'update'])->middleware('can:update,patient-receipt');
    Route::delete('patient-receipts/{receipt}', [PatientReceiptController::class, 'destroy'])->middleware('can:delete,patient-receipt');

    // Patient Voucher
    Route::get('patient-vouchers', [PatientVoucherMasterController::class, 'index'])->middleware('can:read,patient-voucher');
    Route::get('patient-vouchers/{voucher}', [PatientVoucherMasterController::class, 'show'])->middleware('can:read,patient-voucher');
    Route::post('patient-vouchers', [PatientVoucherMasterController::class, 'store'])->middleware('can:create,patient-voucher');
    Route::put('patient-vouchers/{voucher}', [PatientVoucherMasterController::class, 'update'])->middleware('can:update,patient-voucher');
    Route::delete('patient-vouchers/{voucher}', [PatientVoucherMasterController::class, 'destroy'])->middleware('can:delete,patient-voucher');

    // Cash Denomination
    Route::get('cash-denominations', [CashDenominationController::class, 'index'])->middleware('can:read,cash-denomination');
    Route::get('cash-denominations/{denomination}', [CashDenominationController::class, 'show'])->middleware('can:read,cash-denomination');
    Route::post('cash-denominations', [CashDenominationController::class, 'store'])->middleware('can:create,cash-denomination');
    Route::put('cash-denominations/{denomination}', [CashDenominationController::class, 'update'])->middleware('can:update,cash-denomination');
    Route::delete('cash-denominations/{denomination}', [CashDenominationController::class, 'destroy'])->middleware('can:delete,cash-denomination');

    // Inventory Stock (current main warehouse stock levels)
    Route::get('inventory-stock-levels', [InventoryStockController::class, 'index'])->middleware('can:read,inventory-stock');

    // Journal Voucher
    Route::get('journal-vouchers', [JournalVoucherController::class, 'index'])->middleware('can:read,journal-voucher');
    Route::get('journal-vouchers/{voucher}', [JournalVoucherController::class, 'show'])->middleware('can:read,journal-voucher');
    Route::post('journal-vouchers', [JournalVoucherController::class, 'store'])->middleware('can:create,journal-voucher');
    Route::put('journal-vouchers/{voucher}', [JournalVoucherController::class, 'update'])->middleware('can:update,journal-voucher');
    Route::delete('journal-vouchers/{voucher}', [JournalVoucherController::class, 'destroy'])->middleware('can:delete,journal-voucher');

    // Cash In Hand
    Route::get('cash-in-hand', [CashInHandController::class, 'index'])->middleware('can:read,cash-in-hand');
    Route::get('cash-in-hand/{transaction}', [CashInHandController::class, 'show'])->middleware('can:read,cash-in-hand');
    Route::post('cash-in-hand', [CashInHandController::class, 'store'])->middleware('can:create,cash-in-hand');
    Route::put('cash-in-hand/{transaction}', [CashInHandController::class, 'update'])->middleware('can:update,cash-in-hand');
    Route::delete('cash-in-hand/{transaction}', [CashInHandController::class, 'destroy'])->middleware('can:delete,cash-in-hand');

    // Monthly Salary
    Route::get('monthly-salaries/dependencies', [MonthlySalaryController::class, 'dependencies'])->middleware('can:read,salary-monthly-salary');
    Route::get('monthly-salaries', [MonthlySalaryController::class, 'index'])->middleware('can:read,salary-monthly-salary');
    Route::get('monthly-salaries/{transaction}', [MonthlySalaryController::class, 'show'])->middleware('can:read,salary-monthly-salary');
    Route::post('monthly-salaries', [MonthlySalaryController::class, 'store'])->middleware('can:create,salary-monthly-salary');
    Route::put('monthly-salaries/{transaction}', [MonthlySalaryController::class, 'update'])->middleware('can:update,salary-monthly-salary');
    Route::delete('monthly-salaries/{transaction}', [MonthlySalaryController::class, 'destroy'])->middleware('can:delete,salary-monthly-salary');
    Route::post('monthly-salaries/generate', [MonthlySalaryController::class, 'generate'])->middleware('can:create,salary-monthly-salary');

    // Employee Advance Return Voucher
    Route::get('emp-adv-return-vouchers', [EmpAdvReturnVoucherController::class, 'index'])->middleware('can:read,emp-adv-return-voucher');
    Route::get('emp-adv-return-vouchers/{voucher}', [EmpAdvReturnVoucherController::class, 'show'])->middleware('can:read,emp-adv-return-voucher');
    Route::post('emp-adv-return-vouchers', [EmpAdvReturnVoucherController::class, 'store'])->middleware('can:create,emp-adv-return-voucher');
    Route::put('emp-adv-return-vouchers/{voucher}', [EmpAdvReturnVoucherController::class, 'update'])->middleware('can:update,emp-adv-return-voucher');
    Route::delete('emp-adv-return-vouchers/{voucher}', [EmpAdvReturnVoucherController::class, 'destroy'])->middleware('can:delete,emp-adv-return-voucher');

    // Advance Scheduling
    Route::get('adv-schedulings', [AdvSchedulingController::class, 'index'])->middleware('can:read,adv-scheduling');
    Route::get('adv-schedulings/employee/{employee}/history', [AdvSchedulingController::class, 'history'])->middleware('can:read,adv-scheduling');
    Route::get('adv-schedulings/{schedule}', [AdvSchedulingController::class, 'show'])->middleware('can:read,adv-scheduling');
    Route::post('adv-schedulings', [AdvSchedulingController::class, 'store'])->middleware('can:create,adv-scheduling');
    Route::put('adv-schedulings/{schedule}', [AdvSchedulingController::class, 'update'])->middleware('can:update,adv-scheduling');
    Route::delete('adv-schedulings/{schedule}', [AdvSchedulingController::class, 'destroy'])->middleware('can:delete,adv-scheduling');

    // System notifications (task assignment/completion, reminders, scheduled
    // activity and maintenance messages). Scoped to the authenticated user.
    Route::get('notifications', [SystemNotificationController::class, 'index']);
    Route::post('notifications/read-all', [SystemNotificationController::class, 'readAll']);
    Route::post('notifications/{notification}/read', [SystemNotificationController::class, 'read']);
    Route::post('notifications/{notification}/unread', [SystemNotificationController::class, 'unread']);

    // Messenger (native CIMH messenger)
    Route::prefix('messenger')->group(function (): void {
        Route::get('config', [MessengerController::class, 'config'])->middleware('can:read,messenger');
        Route::get('users', [MessengerController::class, 'indexUsers'])->middleware('can:read,messenger');

        Route::get('conversations', [MessengerController::class, 'conversations'])->middleware('can:read,messenger');
        Route::post('conversations/dm', [MessengerController::class, 'createDm'])->middleware('can:create,messenger');
        Route::post('conversations/groups', [MessengerController::class, 'createGroup'])->middleware('can:create,messenger');
        Route::post('conversations/saved', [MessengerController::class, 'createSaved'])->middleware('can:create,messenger');
        Route::post('conversations/tickets', [MessengerController::class, 'createTicketConversation'])->middleware('can:create,messenger');
        Route::get('conversations/{conversation}', [MessengerController::class, 'showConversation'])->middleware('can:read,messenger');
        Route::patch('conversations/{conversation}', [MessengerController::class, 'updateConversation'])->middleware('can:update,messenger');
        Route::get('conversations/{conversation}/avatar', [MessengerController::class, 'conversationAvatar'])
            ->middleware('can:read,messenger')
            ->name('messenger.conversations.avatar');
        Route::post('conversations/{conversation}/avatar', [MessengerController::class, 'uploadConversationAvatar'])
            ->middleware('can:update,messenger')
            ->name('messenger.conversations.avatar.upload');
        Route::post('conversations/{conversation}/archive', [MessengerController::class, 'archiveConversation'])->middleware('can:update,messenger');
        Route::post('conversations/{conversation}/restore', [MessengerController::class, 'restoreConversation'])->middleware('can:update,messenger');
        Route::delete('conversations/{conversation}', [MessengerController::class, 'destroyConversation'])->middleware('can:delete,messenger');

        Route::post('conversations/{conversation}/participants', [MessengerController::class, 'addParticipants'])->middleware('can:create,messenger');
        Route::patch('conversations/{conversation}/participants/{participant}', [MessengerController::class, 'updateParticipant'])->middleware('can:update,messenger');
        Route::delete('conversations/{conversation}/participants/{participant}', [MessengerController::class, 'removeParticipant'])->middleware('can:delete,messenger');
        Route::post('conversations/{conversation}/leave', [MessengerController::class, 'leaveConversation'])->middleware('can:update,messenger');

        Route::get('conversations/{conversation}/messages', [MessengerController::class, 'messages'])->middleware('can:read,messenger');
        Route::post('conversations/{conversation}/messages', [MessengerController::class, 'sendMessage'])->middleware('can:create,messenger');
        Route::put('messages/{message}', [MessengerController::class, 'editMessage'])->middleware('can:update,messenger');
        Route::delete('messages/{message}', [MessengerController::class, 'destroyMessage'])->middleware('can:delete,messenger');
        Route::post('messages/{message}/forward', [MessengerController::class, 'forwardMessage'])->middleware('can:create,messenger');
        Route::post('messages/{message}/reactions', [MessengerController::class, 'toggleReaction'])->middleware('can:create,messenger');

        Route::post('conversations/{conversation}/pins', [MessengerController::class, 'pinMessage'])->middleware('can:create,messenger');
        Route::delete('conversations/{conversation}/pins/{message}', [MessengerController::class, 'unpinMessage'])->middleware('can:delete,messenger');

        Route::get('conversations/{conversation}/read', [MessengerController::class, 'readConversation'])->middleware('can:read,messenger');
        Route::post('conversations/{conversation}/read', [MessengerController::class, 'markRead'])->middleware('can:update,messenger');
        Route::post('conversations/{conversation}/typing', [MessengerController::class, 'typing'])->middleware('can:update,messenger');

        Route::post('attachments', [MessengerController::class, 'uploadAttachment'])->middleware('can:create,messenger');
        Route::get('attachments/{attachment}/download', [MessengerController::class, 'downloadAttachment'])->middleware('can:read,messenger');
        Route::delete('attachments/{attachment}', [MessengerController::class, 'deleteAttachment'])->middleware('can:delete,messenger');

        Route::get('search/messages', [MessengerController::class, 'searchMessages'])->middleware('can:read,messenger');
        Route::get('search/attachments', [MessengerController::class, 'searchAttachments'])->middleware('can:read,messenger');

        Route::get('notifications', [MessengerController::class, 'notifications'])->middleware('can:read,messenger');
        Route::post('notifications/{notification}/read', [MessengerController::class, 'readNotification'])->middleware('can:update,messenger');
        Route::post('notifications/read-all', [MessengerController::class, 'readAllNotifications'])->middleware('can:update,messenger');

        Route::get('presence', [MessengerController::class, 'presence'])->middleware('can:read,messenger');
        Route::post('presence/ping', [MessengerController::class, 'pingPresence'])->middleware('can:update,messenger');

        Route::get('preferences', [MessengerController::class, 'preferences'])->middleware('can:read,messenger');
        Route::put('preferences', [MessengerController::class, 'updatePreferences'])->middleware('can:update,messenger');

        Route::get('retention-policies', [MessengerController::class, 'retentionPolicies'])->middleware('can:read,messenger-retention');
        Route::post('retention-policies', [MessengerController::class, 'saveRetentionPolicy'])->middleware('can:create,messenger-retention');
        Route::put('retention-policies/{policy}', [MessengerController::class, 'saveRetentionPolicy'])->middleware('can:update,messenger-retention');
        Route::delete('retention-policies/{policy}', [MessengerController::class, 'deleteRetentionPolicy'])->middleware('can:delete,messenger-retention');
    });
});
