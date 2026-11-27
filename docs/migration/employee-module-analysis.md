# Employee Module Migration Analysis

**Source:** CodeIgniter project `chaitanya` (read-only) → `C:\herd\chaitanya\admin\application`
**Target:** Laravel + Vue 3 + Vuetify project `cimhlocal` → `C:\herd\cimhlocal`
**Module:** Employee (Employee Master)
**Status:** Analysis complete — implementation substantially present in target

---

## 1. Original MVC Directory Structure (CodeIgniter)

```
chaitanya/admin/application/
├── controllers/
│   └── EmployeeMaster.php              (main controller)
├── models/
│   └── EmployeeMasterModel.php         (main model)
├── views/
│   └── empmasterform.php               (list + form, 2290 lines)
├── libraries/
│   └── common.php                      (common library: companyDetails, userLeftMenuList)
├── helpers/
│   └── url, html, form helpers
```

### Supporting tables accessed via models (not separate model files)
- `emp_master`, `emp_work_details`, `emp_contract_details`, `emp_family_details`
- `emp_contact_details`, `emp_bank_details`, `emp_pf_details`, `emp_education_details`
- `emp_doc_details`, (CI stored files to disk; no `emp_doc_files` table)
- `center_master`, `company_master`, `grade_master`, `department_master`, `designation_master`
- `relation_master`, `educationtype_master`, `doctype_master`, `state_master`, `country_master`
- `bloodgroup_master`, `bank_master`, `account_master`, `salary_master`

---

## 2. Controller and Function Inventory

### `EmployeeMaster.php` controller

| # | Function | Type | Description |
|---|----------|------|-------------|
| 1 | `__construct()` | init | Loads `EmployeeMasterModel`, `form_validation`, `session`, `common` library; `url`, `html`, `form` helpers |
| 2 | `EmpMasterForm()` | page | Renders employee master form view with all dropdown lists; requires `$_SESSION['USER_NAME']` |
| 3 | `EmpMasterView()` | AJAX | Returns employee list JSON (POST `empFilterStatus` → 1=active, 0=inactive, 2=all) |
| 4 | `EmpMasterAdd()` | action | Add (empty empID) or update (non-empty empID) employee master record |
| 5 | `EmpWorkDetailsAdd()` | action | Add/update work details + contract details (multiple contract rows as arrays) |
| 6 | `EmpFamilyDetailsAdd()` | action | Add family details (multiple rows as arrays) |
| 7 | `GetCenterAddress()` | AJAX | Returns center address/pincode for a given empID (POST `empID`) |
| 8 | `EmpContactDetailsAdd()` | action | Add/update contact details |
| 9 | `EmpBankDetailsAdd()` | action | Add/update bank details |
| 10 | `EmpPFDetailsAdd()` | action | Add/update PF (provident fund) details |
| 11 | `EmpEducationDetailsAdd()` | action | Add education details (multiple rows) |
| 12 | `index()` | page | Renders upload view (placeholder) |
| 13 | `EmpDocumentsDetailsAdd()` | action | Upload document file (file upload to `/EmpDoc`) |
| 14 | `fetchEmpDetails()` | AJAX | Returns full employee details JSON for a given empID (all tabs data) |
| 15 | `EmpDocDelete()` | action | Soft-delete a document record (POST `empDocDetailsID`) |
| 16 | `EmpMasterDelete()` | action | Soft-delete an employee (POST `empID`, sets status=0) |

**Note:** CI controller uses direct POST input (`$this->input->post()`) and session (`$_SESSION['USER_ID']`). No form validation library rules are actually invoked in the controller — validation is minimal (empty checks). All SQL is raw string concatenation in the model (SQL injection risk in original).

---

## 3. Model and Method Inventory

### `EmployeeMasterModel.php`

| # | Method | Table(s) | Operation |
|---|--------|----------|-----------|
| 1 | `EmpMasterAdd()` | emp_master, account_master (via sp) | INSERT emp_master (transaction), call `sp_updateaccountmaster` stored proc |
| 2 | `EmpMasterUpdate()` | emp_master | UPDATE emp_master by empID |
| 3 | `EmpWorkDetailsAdd()` | emp_work_details, emp_salary_master, emp_contract_details, account_master | INSERT work row; INSERT salary row from salary_master; batch INSERT contracts; UPDATE account_master center |
| 4 | `EmpWorkDetailsUpdate()` | emp_work_details, emp_salary_master, emp_contract_details, account_master | UPDATE work row; sync salary row; upsert contracts (delete non-posted + insert_on_duplicate_update_batch); UPDATE account_master center |
| 5 | `EmpFamilyDetailsAdd()` | emp_family_details | `insert_on_duplicate_update_batch` (no delete first — upsert only) |
| 6 | `GetCenterAddress($empID)` | emp_work_details, center_master | SELECT centerID from work details; SELECT centerAddr/centerPincode from center_master |
| 7 | `EmpContactDetailsAdd()` | emp_contact_details | INSERT contact row |
| 8 | `EmpContactDetailsUpdate()` | emp_contact_details | UPDATE contact row by empContactDetailID |
| 9 | `EmpBankDetailsAdd()` | emp_bank_details | INSERT bank row |
| 10 | `EmpBankDetailsUpdate()` | emp_bank_details | UPDATE bank row by empBankDetailID |
| 11 | `EmpPFDetailsAdd()` | emp_pf_details | INSERT PF row |
| 12 | `EmpPFDetailsUpdate()` | emp_pf_details | UPDATE PF row by empPFDetailID |
| 13 | `EmpEducationDetailsAdd()` | emp_education_details | DELETE all rows for empID, then batch INSERT |
| 14 | `EmpDocumentsDetailsAdd()` | emp_doc_details | INSERT document row (file stored to disk separately) |
| 15 | `getEducationTypeList()` | educationtype_master | SELECT * |
| 16 | `getCenterList()` | center_master | SELECT * |
| 17 | `getCompanyList()` | company_master | SELECT * |
| 18 | `getGradeList()` | grade_master | SELECT * |
| 19 | `getDepartmentList()` | department_master | SELECT * |
| 20 | `getDesignationList()` | designation_master | SELECT * |
| 21 | `getStateList()` | state_master | SELECT * |
| 22 | `getRelationList()` | relation_master | SELECT * |
| 23 | `getEduTypeList()` | educationtype_master | SELECT * (duplicate of getEducationTypeList) |
| 24 | `getDocTypeList()` | doctype_master | SELECT * |
| 25 | `getCenterListView()` | center_master | SELECT * (query builder) |
| 26 | `getDepartmentListView()` | department_master | SELECT * (query builder) |
| 27 | `getDesignationListView()` | designation_master | SELECT * (query builder) |
| 28 | `getGradeListView()` | grade_master | SELECT * (query builder) |
| 29 | `FetchEmpDetails($empid)` | emp_master + 8 left joins | SELECT all employee + related details (one flat row set — produces cartesian product) |
| 30 | `EmployeeMasterView()` | emp_master + work + department + designation | SELECT list columns (active only, status=1) ordered by empID DESC |
| 31 | `empMasterView1($empFilterStatus)` | emp_master + joins | SELECT list with optional status filter |
| 32 | `EmpDocDelete($empDocDetailsID)` | emp_doc_details | Soft-delete (UPDATE status=0) |
| 33 | `EmpMasterDelete($empID)` | emp_master | Soft-delete (UPDATE status=0) |

---

## 4. View Inventory

### `empmasterform.php` (2290 lines)

Single view containing both the **list** and **form** on one page:

- **List section** (`#content_table`): DataTable (`#datatable`) with columns: Sr, Employee Code, Employee Name, Department, Designation, Joining Date, Status, Action. Status filter dropdown (`#empFilterStatus`). Per-row "View" button (`view_record` class, id=empID).
- **Form section** (`#content_form`): Tabbed form with 8 tabs:
  1. **Personal Details** — form `empmasterform`
  2. **Work Details** — form `empWorkDetailsForm` + contract grid (`#specificationTable` / `#contract_tbody`)
  3. **Family Details** — form `empFmlDetailsForm` + family grid (`#family_tbody`)
  4. **Contact Details** — form `empContactDetailsForm`
  5. **Account Details** — sub-tabs: Bank Details (`empBankDetailsForm`), PF Details (`empPFDetailsForm`)
  6. **Education Details** — form `empEduDetailsForm` + education grid (`#education_tbody`)
  7. **Upload Documents** — form `empDocDetailsForm` (`#master-form1`) + document grid (`#document_tbody`)

### Modals
- `#modal` (small): generic success/error message
- `#modal1` (large): employee document preview
- `#modal5`: loading overlay

---

## 5. Route Mapping (CodeIgniter → Laravel)

| CI URL | HTTP Method | Laravel Route | Controller@Method | ACL Subject |
|--------|-------------|---------------|-------------------|-------------|
| `index.php/empMasterForm` | GET | (page) | — | — |
| `index.php/empMasterView` | POST | `GET /salary-emp-details` | SalaryEmployeeController@index | salary-emp-details (read) |
| `index.php/empMasterAdd` | POST | `POST /salary-emp-details` | @store | salary-emp-details (create) |
| `index.php/empMasterAdd` (update) | POST | `PUT /salary-emp-details/{employee}` | @update | salary-emp-details (update) |
| `index.php/fetchEmpDetails` | POST | `GET /salary-emp-details/{employee}` | @show | salary-emp-details (read) |
| `index.php/empMasterDelete` | POST | `DELETE /salary-emp-details/{employee}` | @destroy | salary-emp-details (delete) |
| `index.php/empWorkDetailsAdd` | POST | (inside store/update) | syncChildren | — |
| `index.php/empFamilyDetailsAdd` | POST | (inside store/update) | syncChildren | — |
| `index.php/empContactDetailsAdd` | POST | (inside store/update) | syncChildren | — |
| `index.php/empBankDetailsAdd` | POST | (inside store/update) | syncChildren | — |
| `index.php/empPFDetailsAdd` | POST | (inside store/update) | syncChildren | — |
| `index.php/empEducationDetailsAdd` | POST | (inside store/update) | syncChildren | — |
| `index.php/empDocumentsDetailsAdd` | POST | `POST /salary-emp-docs/upload` | @uploadDocFile | salary-emp-details (create) |
| `index.php/EmpDocDelete` | POST | `DELETE /salary-emp-docs/{docFile}` | @destroyDocFile | salary-emp-details (delete) |
| `index.php/getCenterAddress` | POST | (logic in @show / frontend) | — | — |
| Document view/download | — | `GET /salary-emp-docs/{docFile}/download` | @downloadDocFile | salary-emp-details (read) |
| Dependencies (dropdowns) | — | `GET /salary-emp-details/dependencies` | @dependencies | salary-emp-details (read) |

**Route file:** `C:\herd\cimhlocal\routes\api.php` lines 450-463.

---

## 6. Database Table Inventory

All tables exist in Laravel migrations under `C:\herd\cimhlocal\database\migrations/`.

| Table | Laravel Migration | PK | Notes |
|-------|------------------|-----|-------|
| emp_master | 2026_09_25_000001 | empID (id) | `empCode` varchar(8), `gender` char(1), status/version timestamps use createdDateTime/modifiedDateTime |
| emp_work_details | 2026_09_25_000015 | empWorkDetailID | joiningDate date, addCLflag |
| emp_contract_details | 2026_09_25_000014 | empContractDetailID | contractType, contractYear, isIncrement, probationPeriod, monthYear, addCLflag, allowCL, isContinueContract |
| emp_family_details | 2026_09_25_000019 | (id) | personFullName, relationID, address, mobileNo |
| emp_contact_details | 2026_09_25_000012 | empContactDetailID | countryID, stateID, city, addresses, pincodes |
| emp_bank_details | (see migration) | empBankDetailID | bankName, bankBranch, IFSCCode, bankAccNo |
| emp_pf_details | 2026_09_25_000016 | empPFDetailID | UANNo, PFEnrollmentDate |
| emp_education_details | 2026_09_25_000018 | (id) | educationTypeID, instituteName, location |
| emp_doc_details | (see migration) | empDocDetailsID | docKey added later via 2026_10_11_000001 |
| emp_doc_files | 2026_10_11_000001 | empDocFileID | NEW table (CI had none — files stored to disk only) |
| account_master | 2026_11_25_083535 | (id) | mastergrp='E', masterid=empID |
| salary_master | 2026_09_24_000001 | (id) | gradeID, basicSalAmt, DA, CONV, PF, PT, LWF, totalSalAmt |
| center_master | 2026_09_16_001101 | centerID | centerName, centerAddr, centerPincode, companyMasterID |
| company_master | — | companyID | companyShortName |
| grade_master | — | gradeID | gradeName |
| department_master | — | departmentID | departmentName |
| designation_master | — | designationID | designationName, departmentID, addCLflag |
| relation_master | — | relationID | relationName |
| educationtype_master | — | educationTypeID | educationTypeName |
| doctype_master | — | docTypeID | docTypeName |
| state_master | — | stateID | stateName |
| country_master | — | countryID | countryName |
| bloodgroup_master | — | bloodGroupID | bloodGroupName |
| bank_master | — | bankID | bankName |

**Schema preserved:** All tables/columns match the original CI schema exactly. Non-standard primary keys (empID, empWorkDetailID, etc.) are configured in Eloquent models. Custom timestamp columns (createdDateTime/modifiedDateTime) are configured via model constants.

---

## 7. SQL Query Inventory

Key queries from `EmployeeMasterModel.php` (all migrated to Eloquent/Query Builder in `SalaryEmployeeController`):

| # | Original Query | Laravel Equivalent |
|---|---------------|-------------------|
| 1 | `SELECT max(empID) FROM emp_master` | Auto-increment via Eloquent `create()` |
| 2 | `INSERT INTO emp_master (...) VALUES (...)` | `EmpMaster::create(...)` in transaction |
| 3 | `call sp_updateaccountmaster` | `EmpAccountMasterSyncer::syncEmployee()` service |
| 4 | `INSERT INTO emp_work_details (...)` | `EmpWorkDetail::create(...)` |
| 5 | `INSERT INTO emp_salary_master SELECT ... FROM salary_master WHERE gradeID=? AND status=1` | `EmpSalaryProvisioner::provision()` service |
| 6 | `UPDATE account_master SET AccountCenterID=? WHERE mastergrp='E' AND masterid=?` | `EmpAccountMasterSyncer::syncWorkCenter()` service |
| 7 | `INSERT_BATCH INTO emp_contract_details` | `EmpContractDetail::create()` per row |
| 8 | `UPDATE emp_work_details SET ... WHERE empWorkDetailID=?` | `OptimisticRecordUpdater::update()` + version check |
| 9 | `INSERT/UPDATE emp_salary_master` (grade change) | `EmpSalaryProvisioner::syncGrade()` |
| 10 | `UPDATE emp_contract_details ... INSERT_ON_DUPLICATE_UPDATE_BATCH` | Delete-all + recreate per row (syncMany) |
| 11 | `DELETE FROM emp_contract_details WHERE empID=? AND status=1 AND empContractDetailID NOT IN (...)` | `syncMany` delete + recreate |
| 12 | `INSERT/UPDATE emp_contact_details` | `syncSingle` delete + create |
| 13 | `INSERT/UPDATE emp_bank_details` | `syncSingle` delete + create |
| 14 | `INSERT/UPDATE emp_pf_details` | `syncSingle` delete + create |
| 15 | `DELETE FROM emp_education_details WHERE empID=?` + `INSERT_BATCH` | `syncMany` delete + recreate |
| 16 | `INSERT INTO emp_doc_details (...)` | `syncDocs` delete + recreate with docKey |
| 17 | `DELETE orphan EmpDocFile WHERE docKey NOT IN (...)` | `syncDocs` orphan cleanup |
| 18 | `SELECT ... FROM emp_master LEFT JOIN emp_work_details ... WHERE empID=?` (fetchEmpDetails) | `@show` → `payload()` eager-loads all relations |
| 19 | `SELECT list columns FROM emp_master LEFT JOIN ... WHERE status=? ORDER BY empID DESC` | `@index` → `CimhTableList` with eager loading |
| 20 | `SELECT centerID FROM emp_work_details WHERE empID=?` + `SELECT centerAddr,centerPincode FROM center_master` | Frontend `centerAddressById` map from dependencies |
| 21 | `UPDATE emp_doc_details SET status=0 WHERE empDocDetailsID=?` | `@destroyDocFile` → file delete + model delete |
| 22 | `UPDATE emp_master SET status=0 WHERE empID=?` | `@destroy` → status=STATUS_INACTIVE |

**Optimizations applied:**
- N+1 eliminated via eager loading (`with(['modifiedBy','workDetails'])`)
- `sp_updateaccountmaster` stored proc replaced by `EmpAccountMasterSyncer` service (no raw stored proc call)
- Repeated per-tab save endpoints consolidated into single store/update with `syncChildren()`
- `SELECT *` replaced with explicit column lists
- Contract upsert replaced with delete+recreate (equivalent result, simpler)

---

## 8. Form Field Inventory

### Personal Details (`empmasterform`)
| Field | ID / Name | Type | Required | Notes |
|-------|-----------|------|----------|-------|
| empCode | empCode | text | — | Disabled (generated) |
| empID | empID | text (hidden) | — | Disabled |
| empFirstName | empFirstName | text | Yes | Uppercase |
| empFatherName | empFatherName | text | Yes | Uppercase |
| empLastName | empLastName | text | Yes | Uppercase |
| empMotherName | empMotherName | text | — | Uppercase |
| gender | gender | select | Yes | 1=Male, 2=Female |
| bloodGroup | bloodGroup | select | Yes | 1-10 (A+, A-, ... NA default) |
| marritalStatus | marritalStatus | select | Yes | 1-4 |
| spouseName | spouseName | text | — | |
| dateOfBirth | dateOfBirth | text/date | Yes | |
| dateOfMarriage | dateOfMarriage | text/date | — | |
| adharNo | adharNo | text | — | Maxlength 14, numeric-only input |
| panNo | panNo | text | — | Maxlength 10 |
| drivingLicenseNo | drivingLicenseNo | text | — | Maxlength 15 |
| qualification | qualification | select | — | From educationtype_master |
| residentType | residentType | select | — | 1=Residential, 2=Non-Residential |
| status | status | select | — | 1=Active, 0=Inactive |

### Work Details
| Field | ID / Name | Type | Required |
|-------|-----------|------|----------|
| empWorkDetailID | empWorkDetailID | hidden | — |
| work-empID | empID | hidden | — |
| staffName | staffName | text (readonly) | — |
| centerID | centerID | select | Yes |
| departmentID | departmentID | select | Yes |
| companyMasterID | companyMasterID | select | Yes |
| gradeID | gradeID | select | Yes |
| designationID | designationID | select | Yes |
| joiningDate | joiningDate | text/date | — |
| allowCL | allowCL | select | Yes | 1=Yes, 0=No |

### Contract Grid (repeated)
| Field | Name pattern | Type | Required |
|-------|--------------|------|----------|
| empContractDetailID | contractDate[] etc. | hidden | — |
| Contract Date | contractDate[] | text/date | Yes (if row in progress) |
| Start Date | contractStartDate[] | text/date | Yes |
| Year | cntYear[] / contractType | select | 1 or 2 |
| End Date | contractEndDate[] | text/date | Yes |
| Increment | isIncrement[] | checkbox | 0/1 |
| Increment Date | incrementDate[] | text/date | Yes |
| Renewal Date | contractRenewalDate[] | text/date | Yes |
| Last Working Date | lastWorkingDate[] | text/date | — |
| Remark | remark[] | text | — |
| Status | status[] | hidden | 1 |
| Allow CL | allowCL | — | from work tab |

### Family Grid (repeated)
| Field | Name pattern | Type | Required |
|-------|--------------|------|----------|
| empFamDetailID | empFamDetailID[] | hidden | — |
| Name | personFullName[] | text | Yes (max 50) |
| Relation | relationID[] | select | Yes |
| Address | address[] | textarea | — |
| Mobile No | mobileNo[] | text | Yes (max 10) |

### Contact Details
| Field | ID / Name | Type | Required |
|-------|-----------|------|----------|
| empContactDetailID | empContactDetailID | hidden | — |
| contact-empID | empID | hidden | — |
| Mobile No 1 | mobNo1 | text | Yes (max 10) |
| Mobile No 2 | mobNo2 | text | — (max 10) |
| Residence No | residenceNo1 | text | — (max 10) |
| Email ID | emailID1 | text | — (max 50) |
| State | stateID | select | Yes |
| City | city | text | Yes (max 30) |
| Current Address | currentAddress | textarea | Yes |
| Same As Center Address | getCenterAddr | checkbox | — |
| Current Pincode | currentPincode | text | Yes (max 6) |
| Permanent Address | permanentAddress | textarea | Yes |
| Same As Current Address | copyCurrentAddr | checkbox | — |
| Permanent Pincode | permanentPincode | text | Yes (max 6) |

### Bank Details
| Field | ID / Name | Type | Required |
|-------|-----------|------|----------|
| empBankDetailID | empBankDetailID | hidden | — |
| bank-empID | empID | hidden | — |
| Bank Name | bankName | select | Yes |
| Branch | bankBranch | text | Yes (max 50) |
| IFSC Code | IFSCCode | text | Yes (max 11) |
| Account No | bankAccNo | text | Yes (max 16) |

### PF Details
| Field | ID / Name | Type | Required |
|-------|-----------|------|----------|
| empPFDetailID | empPFDetailID | hidden | — |
| pf-empID | empID | hidden | — |
| UAN No | UANNo | text | Yes (max 14) |
| PF Enrollment Date | PFEnrollmentDate | text/date | Yes (max 10) |

### Education Grid (repeated)
| Field | Name pattern | Type | Required |
|-------|--------------|------|----------|
| empEduDetailID | empEduDetailID[] | hidden | — |
| Education Type | educationTypeID[] | select | Yes |
| Institution Name | instituteName[] | text | Yes |
| Location | location[] | text | Yes |

### Document Upload
| Field | ID / Name | Type | Required |
|-------|-----------|------|----------|
| docs-empID | empID | hidden | — |
| Document Type | docTypeID | select | Yes |
| Upload Image/File | userfile | file | Yes |
| imageName | imageName | hidden | — |

---

## 9. Validation Inventory

Backend validation (`SalaryEmployeeController::validated()`):

| Field | Rule |
|-------|------|
| empFirstName | required, string, max:20 |
| empLastName | nullable, string, max:20 |
| empFatherName | nullable, string, max:20 |
| empMotherName | nullable, string, max:20 |
| gender | required, integer, in:1,2 |
| marritalStatus | required, integer, in:1,2,3,4 |
| dateOfBirth | required, date |
| dateOfMarriage | nullable, date, after_or_equal:dateOfBirth |
| spouseName | nullable, string, max:20 |
| bloodGroup | required, integer, exists:bloodgroup_master |
| adharNo | nullable, string, max:15 |
| panNo | nullable, string, max:10 |
| qualification | nullable, integer, exists:educationtype_master |
| drivingLicenseNo | nullable, string, max:15 |
| residentType | required, integer, in:1,2 |
| agencyemp | nullable, integer, in:0,1 |
| status | nullable, integer, in:0,1 |
| contact.* | nullable arrays with exists/numeric/string/max rules |
| bank.* | required_with:bank, integer exists/string max |
| work.* | required_with:work, integer exists/date |
| contracts.* | conditional required_with date pairs, max 50 rows |
| education.* | required integer exists, string nullable |
| docs.* | required integer exists, string nullable, docKey size:36 |
| family.* | personFullName required string max:50, relationID required exists |
| version | required, integer, min:1 (update only) |

File upload validation: `mimes:jpg,jpeg,png,pdf`, `mimetypes`, `max:10240` KB (10 MB in frontend).

Original CI validation: minimal (empty checks only). No server-side validation rules enforced in CI.

---

## 10. Business Logic Documentation

1. **empCode generation:** Generated from Application Settings "Emp Initial Code" prefix + zero-padded empID (CI: `CI` + `%06d`; Laravel: settings-driven). Immutable after creation.

2. **Contract active status:** The last contract row (by array order / latest start date) is active (status=1); others inactive (status=0). Laravel derives active index from latest start date (`latestContractIndex()`).

3. **Contract date derivation:** Start date + contract year (1 or 2) → end date (= anniversary - 1 day), renewal date (= anniversary), increment date (= start + 1 year).

4. **Salary provisioning:** On work save, inserts `emp_salary_master` row from `salary_master` matching the grade. On grade change, syncs salary row. On employee delete, syncs salary status.

5. **Account master sync:** Work center posted to `account_master.AccountCenterID` where `mastergrp='E'`.

6. **Optimistic locking:** `version` column on emp_master; 409 conflict on stale version.

7. **Soft delete:** Employee deletion sets `status=0` (inactive), not hard delete. Document deletion sets `status=0`.

8. **Documents:** `docKey` (UUID) is the stable identity for file attachment; `emp_doc_files` table is new in Laravel (CI stored files to disk with no DB tracking).

9. **First contract:** `isContinueContract` forced to 0 on the earliest-dated contract.

---

## 11. External Module Dependencies

| Dependency | Purpose |
|------------|---------|
| `AppSettings` service | `temporaryEmployeeCode()`, `employeeCode()` — empCode generation |
| `EmpAccountMasterSyncer` service | Syncs center to account_master (replaces `sp_updateaccountmaster`) |
| `EmpSalaryProvisioner` service | Creates/syncs `emp_salary_master` rows (replaces inline SQL) |
| `OptimisticRecordUpdater` service | Version-checked update with conflict detection |
| `ActivityLogger` service | Audit logging for create/update/delete |
| `CimhTableList` service | High-performance list/query with search, sort, pagination |
| All master tables (center, company, grade, department, designation, bank, bloodgroup, educationtype, doctype, relation, state, country, agency) | Dropdown reference data |
| `User` model | `modifiedBy` relation (audit trail) |

---

## 12. Session / Authentication Dependencies

- CI: `$_SESSION['USER_ID']`, `$_SESSION['USER_NAME']`; redirects to `/login` if absent
- Laravel: Session/Sanctum auth; `auth`, `auth.active` middleware; `can:{action},{subject}` ACL middleware; user determined server-side via `$request->user()`

---

## 13. Reports / Exports / Print

- Original CI: No dedicated employee report/export in this module (Excel_export.php exists but generic)
- Laravel: Excel and PDF export of visible table columns (XLSX + jspdf-autotable) in `salary/emp-details.vue`

---

## 14. DataTables / AJAX Endpoints

Original: Server-side `EmpMasterView` returning JSON for DataTable; `fetchEmpDetails` returning full record JSON.

Laravel: `CimhTableList`-based `@index` endpoint with local/server mode, cursor pagination, search, filters. `@show` returns full nested record.

---

## 15. Migration Risks

| Risk | Mitigation |
|------|------------|
| `sp_updateaccountmaster` stored proc may not exist in new DB | Replaced by `EmpAccountMasterSyncer` PHP service |
| CI used raw SQL (injection risk) | Laravel uses parameter binding / Eloquent |
| CI `emp_doc_files` table didn't exist | New migration creates it; `docKey` backfilled for existing rows |
| Date timezone (Asia/Calcutta vs UTC) | `date10()` helper extracts raw Y-m-d from stored value |
| Optimistic locking version column | Frontend sends `version`; backend checks on update |
| `salary-emp-details` ACL subject must exist in menu/permission DB | Must be seeded/assigned to roles |

---

## 16. Missing or Unclear Functionality

- Original CI `EmpMasterForm()` page load is a full page render; Laravel uses a SPA page (`hr/employees.vue`) — currently a placeholder, needs implementation
- CI allowed "Save" per-tab separately; Laravel saves all tabs in a single store/update request (equivalent behavior)
- CI document files stored to disk at `/EmpDoc`; Laravel stores to `local` disk under `emp-documents/{empID}` and serves via authenticated download endpoint
- CI `FetchEmpDetails` uses multi-join producing cartesian product; Laravel `@show` eager-loads relations separately (cleaner, equivalent data)
- No CI report/export for employees specifically; Laravel adds Excel/PDF export
