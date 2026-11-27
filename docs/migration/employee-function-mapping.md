# Employee Function Mapping

**Source:** CodeIgniter `EmployeeMaster` controller + `EmployeeMasterModel`
**Target:** Laravel `SalaryEmployeeController` + `EmpMaster` model + related `Emp*` models + Vue page `resources/js/pages/hr/employees.vue`

---

## Controller Function Mapping

| # | Original CI Controller | Original Function | New Laravel Controller | New Function | Status | Notes |
|---|---|---|---|---|---|---|
| 1 | EmployeeMaster | `__construct()` | SalaryEmployeeController | (constructor / DI) | ✅ Mapped | DI via `app()` for services; models imported directly |
| 2 | EmployeeMaster | `EmpMasterForm()` | — | (Vue page `hr/employees.vue`) | ⚠️ Placeholder | Page loads form; dropdowns from `/salary-emp-details/dependencies` |
| 3 | EmployeeMaster | `EmpMasterView()` | SalaryEmployeeController | `index()` | ✅ Mapped | `GET /salary-emp-details` via CimhTableList |
| 4 | EmployeeMaster | `EmpMasterAdd()` (insert) | SalaryEmployeeController | `store()` | ✅ Mapped | `POST /salary-emp-details` |
| 5 | EmployeeMaster | `EmpMasterAdd()` (update) | SalaryEmployeeController | `update()` | ✅ Mapped | `PUT /salary-emp-details/{employee}` |
| 6 | EmployeeMaster | `EmpMasterAdd()` (fetch for edit) | SalaryEmployeeController | `show()` | ✅ Mapped | `GET /salary-emp-details/{employee}` → `payload()` |
| 7 | EmployeeMaster | `EmpMasterDelete()` | SalaryEmployeeController | `destroy()` | ✅ Mapped | `DELETE /salary-emp-details/{employee}` (soft delete status=0) |
| 8 | EmployeeMaster | `EmpWorkDetailsAdd()` | SalaryEmployeeController | `syncChildren()` → work | ✅ Mapped | Inside `store()`/`update()` |
| 9 | EmployeeMaster | `EmpWorkDetailsUpdate()` | SalaryEmployeeController | `syncChildren()` → work | ✅ Mapped | Inside `update()` |
| 10 | EmployeeMaster | `EmpFamilyDetailsAdd()` | SalaryEmployeeController | `syncChildren()` → family | ✅ Mapped | Inside `store()`/`update()` |
| 11 | EmployeeMaster | `GetCenterAddress()` | — | Frontend `centerAddressById` | ✅ Mapped | Loaded from `/salary-emp-details/dependencies` |
| 12 | EmployeeMaster | `EmpContactDetailsAdd()` | SalaryEmployeeController | `syncChildren()` → contact | ✅ Mapped | Inside `store()`/`update()` |
| 13 | EmployeeMaster | `EmpContactDetailsUpdate()` | SalaryEmployeeController | `syncChildren()` → contact | ✅ Mapped | Inside `update()` |
| 14 | EmployeeMaster | `EmpBankDetailsAdd()` | SalaryEmployeeController | `syncChildren()` → bank | ✅ Mapped | Inside `store()`/`update()` |
| 15 | EmployeeMaster | `EmpBankDetailsUpdate()` | SalaryEmployeeController | `syncChildren()` → bank | ✅ Mapped | Inside `update()` |
| 16 | EmployeeMaster | `EmpPFDetailsAdd()` | SalaryEmployeeController | `syncChildren()` → pf | ✅ Mapped | Inside `store()`/`update()` |
| 17 | EmployeeMaster | `EmpPFDetailsUpdate()` | SalaryEmployeeController | `syncChildren()` → pf | ✅ Mapped | Inside `update()` |
| 18 | EmployeeMaster | `EmpEducationDetailsAdd()` | SalaryEmployeeController | `syncChildren()` → education | ✅ Mapped | Inside `store()`/`update()` |
| 19 | EmployeeMaster | `EmpDocumentsDetailsAdd()` | SalaryEmployeeController | `uploadDocFile()` | ✅ Mapped | `POST /salary-emp-docs/upload` |
| 20 | EmployeeMaster | `EmpDocDelete()` | SalaryEmployeeController | `destroyDocFile()` | ✅ Mapped | `DELETE /salary-emp-docs/{docFile}` |
| 21 | EmployeeMaster | `fetchEmpDetails()` | SalaryEmployeeController | `show()` → `payload()` | ✅ Mapped | `GET /salary-emp-details/{employee}` |
| 22 | EmployeeMaster | `EmpMasterView()` list | SalaryEmployeeController | `index()` | ✅ Mapped | Same as #3 |
| 23 | EmployeeMaster | (download document) | SalaryEmployeeController | `downloadDocFile()` | ✅ Mapped | `GET /salary-emp-docs/{docFile}/download` |
| 24 | EmployeeMaster | (dependencies/dropdowns) | SalaryEmployeeController | `dependencies()` | ✅ Mapped | `GET /salary-emp-details/dependencies` |

---

## Model Method Mapping

| # | Original CI Model Method | Table | New Laravel Model | New Method / Approach | Status |
|---|---|---|---|---|---|
| 1 | `EmpMasterAdd()` | emp_master | EmpMaster | `EmpMaster::create()` + `forceFill()` for empCode | ✅ Mapped |
| 2 | `EmpMasterUpdate()` | emp_master | EmpMaster | `OptimisticRecordUpdater::update()` | ✅ Mapped |
| 3 | `EmpMasterDelete()` | emp_master | EmpMaster | `update(['status'=>STATUS_INACTIVE,...])` | ✅ Mapped |
| 4 | `EmpWorkDetailsAdd()` | emp_work_details | EmpWorkDetail | `EmpWorkDetail::create()` | ✅ Mapped |
| 5 | `EmpWorkDetailsUpdate()` | emp_work_details | EmpWorkDetail | `syncChildren()` delete+create | ✅ Mapped |
| 6 | `EmpFamilyDetailsAdd()` | emp_family_details | EmpFamilyDetail | `syncChildren()` delete+recreate | ✅ Mapped |
| 7 | `GetCenterAddress()` | emp_work_details + center_master | — | Frontend map from dependencies | ✅ Mapped |
| 8 | `EmpContactDetailsAdd()` | emp_contact_details | EmpContactDetail | `EmpContactDetail::create()` | ✅ Mapped |
| 9 | `EmpContactDetailsUpdate()` | emp_contact_details | EmpContactDetail | `syncChildren()` delete+create | ✅ Mapped |
| 10 | `EmpBankDetailsAdd()` | emp_bank_details | EmpBankDetail | `EmpBankDetail::create()` | ✅ Mapped |
| 11 | `EmpBankDetailsUpdate()` | emp_bank_details | EmpBankDetail | `syncChildren()` delete+create | ✅ Mapped |
| 12 | `EmpPFDetailsAdd()` | emp_pf_details | EmpPfdDetail | `EmpPfdDetail::create()` | ✅ Mapped |
| 13 | `EmpPFDetailsUpdate()` | emp_pf_details | EmpPfdDetail | `syncChildren()` delete+create | ✅ Mapped |
| 14 | `EmpEducationDetailsAdd()` | emp_education_details | EmpEducationDetail | `syncChildren()` delete+recreate | ✅ Mapped |
| 15 | `EmpDocumentsDetailsAdd()` | emp_doc_details | EmpDocDetail | `syncDocs()` delete+recreate | ✅ Mapped |
| 16 | `EmpDocDelete()` | emp_doc_details | EmpDocDetail / EmpDocFile | `destroyDocFile()` | ✅ Mapped |
| 17 | `sp_updateaccountmaster` (stored proc) | account_master | EmpAccountMasterSyncer | `syncEmployee()` / `syncWorkCenter()` | ✅ Mapped |
| 18 | Salary insert from salary_master | emp_salary_master | EmpSalaryProvisioner | `provision()` / `syncGrade()` / `syncStatus()` | ✅ Mapped |
| 19 | `get*List()` dropdowns | various master tables | — | `/salary-emp-details/dependencies` | ✅ Mapped |
| 20 | `FetchEmpDetails()` (multi-join) | emp_master + 8 joins | EmpMaster | `payload()` with eager-loaded relations | ✅ Mapped |
| 21 | `EmployeeMasterView()` list query | emp_master + joins | EmpMaster | `index()` via CimhTableList | ✅ Mapped |

---

## Service Layer Mapping (new in Laravel, replaces inline CI SQL)

| CI Location | New Laravel Service | Responsibility |
|-------------|---------------------|----------------|
| Inline `call sp_updateaccountmaster` | `EmpAccountMasterSyncer` | Sync emp center to account_master |
| Inline salary INSERT/UPDATE | `EmpSalaryProvisioner` | Provision/sync/sync grade/sync status for emp_salary_master |
| Inline versioned UPDATE | `OptimisticRecordUpdater` | Optimistic-locked update with conflict detection |
| Activity logging (new) | `ActivityLogger` | Audit create/update/delete |
| List query (new) | `CimhTableList` | High-performance list with search/sort/pagination |

---

## Frontend Component Mapping

| Original CI View Section | New Vue Component / Page | File |
|--------------------------|--------------------------|------|
| empmasterform (list + all tabs) | Employee page (list + form) | `resources/js/pages/hr/employees.vue` (to be implemented) |
| DataTable `#datatable` | CimhTable (list view) | (inside employees.vue) |
| Personal Details tab | Personal form section | (inside employees.vue) |
| Work Details tab + contract grid | Work form section + contracts grid | (inside employees.vue) |
| Family Details tab + grid | Family form section + grid | (inside employees.vue) |
| Contact Details tab | Contact form section | (inside employees.vue) |
| Account Details → Bank | Bank form section | (inside employees.vue) |
| Account Details → PF | PF form section | (inside employees.vue) |
| Education Details tab + grid | Education form section + grid | (inside employees.vue) |
| Upload Documents tab | Documents section + upload/download | (inside employees.vue) |
| `#modal` message | Toast / Swal alerts | (via useToast composable) |
| `#modal5` loading | Loading states | (isSaving ref) |

---

## Status Summary

- **Controller functions:** All 16 CI controller functions mapped to Laravel controller methods or consolidated into `syncChildren()`/`payload()`.
- **Model methods:** All 21 CI model methods mapped to Eloquent operations or service methods.
- **Routes:** All CI URLs mapped to Laravel API routes under `/salary-emp-details/*` and `/salary-emp-docs/*`.
- **Frontend:** `salary/emp-details.vue` is a complete implementation. `hr/employees.vue` is currently a placeholder and must be replaced with the functional employee page (using `salary-emp-details` ACL subject to match existing backend routes).
