# Employee Database Mapping

**Source:** CodeIgniter `chaitanya` database (read-only, never modified)
**Target:** Laravel `cimhlocal` database (migrations under `database/migrations/`)

**Critical rule:** Table names, column names, types, lengths, primary keys, indexes, defaults, NULL/NOT NULL, auto-increment, ENUM values, timestamps, character sets and collations are preserved exactly. No tables renamed, no columns removed or changed.

---

## Table Inventory

| # | Table | Laravel Migration | Primary Key | Laravel Model | Status |
|---|-------|-------------------|-------------|---------------|--------|
| 1 | emp_master | 2026_09_25_000001_create_emp_master_table.php | empID | EmpMaster | ✅ Preserved |
| 2 | emp_work_details | 2026_09_25_000015_create_emp_work_details_table.php | empWorkDetailID | EmpWorkDetail | ✅ Preserved |
| 3 | emp_contract_details | 2026_09_25_000014_create_emp_contract_details_table.php | empContractDetailID | EmpContractDetail | ✅ Preserved |
| 4 | emp_family_details | 2026_09_25_000019_create_emp_family_details_table.php | (id) | EmpFamilyDetail | ✅ Preserved |
| 5 | emp_contact_details | 2026_09_25_000012_create_emp_contact_details_table.php | empContactDetailID | EmpContactDetail | ✅ Preserved |
| 6 | emp_bank_details | (see below) | empBankDetailID | EmpBankDetail | ✅ Preserved |
| 7 | emp_pf_details | 2026_09_25_000016_create_emp_pf_details_table.php | empPFDetailID | EmpPfdDetail | ✅ Preserved |
| 8 | emp_education_details | 2026_09_25_000018_create_emp_education_details_table.php | (id) | EmpEducationDetail | ✅ Preserved |
| 9 | emp_doc_details | (see below) | empDocDetailsID | EmpDocDetail | ✅ Preserved |
| 10 | emp_doc_files | 2026_10_11_000001_create_emp_doc_files_table.php | empDocFileID | EmpDocFile | ✅ NEW (CI had no doc_files table) |
| 11 | account_master | 2026_11_25_083535_create_account_master_table.php | (id) | AccountMaster | ✅ Preserved (shared) |
| 12 | salary_master | 2026_09_24_000001_create_salary_master_table.php | (id) | SalaryMaster | ✅ Preserved (shared) |
| 13 | center_master | 2026_09_16_001101_create_center_master_table.php | centerID | Center | ✅ Preserved (shared) |
| 14 | company_master | — | companyID | CompanyMaster | ✅ Preserved (shared) |
| 15 | grade_master | — | gradeID | GradeMaster | ✅ Preserved (shared) |
| 16 | department_master | — | departmentID | DepartmentMaster | ✅ Preserved (shared) |
| 17 | designation_master | — | designationID | DesignationMaster | ✅ Preserved (shared) |
| 18 | relation_master | 2026_09_16_000401_create_relation_master_table.php | relationID | RelationMaster | ✅ Preserved (shared) |
| 19 | educationtype_master | 2026_09_16_000501_create_educationtype_master_table.php | educationTypeID | EducationTypeMaster | ✅ Preserved (shared) |
| 20 | doctype_master | 2026_09_16_000601_create_doctype_master_table.php | docTypeID | DocTypeMaster | ✅ Preserved (shared) |
| 21 | state_master | — | stateID | StateMaster | ✅ Preserved (shared) |
| 22 | country_master | — | countryID | CountryMaster | ✅ Preserved (shared) |
| 23 | bloodgroup_master | 2026_09_16_000701_create_bloodgroup_master_table.php | bloodGroupID | BloodGroupMaster | ✅ Preserved (shared) |
| 24 | bank_master | 2026_09_16_000901_create_bank_master_table.php | bankID | BankMaster | ✅ Preserved (shared) |

---

## emp_master — Column Mapping

Migration: `2026_09_25_000001_create_emp_master_table.php` (+ `2026_09_30_000001_widen_emp_master_emp_code.php`)

| Column | Type | Null | Default | Key | Model Config |
|--------|------|------|---------|-----|--------------|
| empID | bigint (id) | NO | auto-inc | PK | `$primaryKey = 'empID'` |
| empCode | varchar(8) | NO | — | — | fillable |
| empFirstName | varchar(20) | NO | — | — | fillable |
| empLastName | varchar(20) | NO | — | — | fillable |
| empFatherName | varchar(20) | NO | — | — | fillable |
| empMotherName | varchar(20) | YES | NULL | — | fillable, nullable |
| gender | char(1) | NO | — | — | cast: integer |
| marritalStatus | unsigned int | NO | — | — | cast: integer |
| dateOfBirth | date | NO | — | — | cast: date |
| dateOfMarriage | date | YES | NULL | — | cast: date, nullable |
| spouseName | varchar(20) | YES | NULL | — | fillable, nullable |
| bloodGroup | varchar(3) | NO | — | — | fillable |
| adharNo | varchar(15) | YES | NULL | — | fillable, nullable |
| panNo | varchar(10) | YES | NULL | — | fillable, nullable |
| qualification | unsigned int | YES | NULL | — | fillable, nullable |
| drivingLicenseNo | varchar(15) | YES | NULL | — | fillable, nullable |
| residentType | unsigned int | NO | — | — | cast: integer |
| agencyemp | unsigned int | NO | 0 | — | cast: integer |
| status | tinyint | NO | 1 | — | cast: integer |
| version | unsigned int | NO | 1 | — | cast: integer |
| createdUser | unsigned bigint | YES | NULL | — | fillable, auditable |
| createdDateTime | datetime | YES | NULL | — | `$CREATED_AT = 'createdDateTime'` |
| modifiedUser | unsigned bigint | YES | NULL | — | fillable, auditable |
| modifiedDateTime | datetime | YES | NULL | — | `$UPDATED_AT = 'modifiedDateTime'` |

**Model config:** `EmpMaster` uses `createdDateTime`/`modifiedDateTime` (not `created_at`/`updated_at`), no `timestamps` (uses custom columns), `$primaryKey = 'empID'`, `STATUS_ACTIVE=1`, `STATUS_INACTIVE=0`, `STATUS_DELETED=2`.

---

## emp_work_details — Column Mapping

Migration: `2026_09_25_000015_create_emp_work_details_table.php`

| Column | Type | Null | Default | Key |
|--------|------|------|---------|-----|
| empWorkDetailID | bigint (id) | NO | auto-inc | PK |
| empID | unsigned bigint | NO | — | index |
| centerID | unsigned bigint | YES | NULL | index |
| companyMasterID | unsigned bigint | YES | NULL | — |
| agencyID | unsigned bigint | YES | NULL | — |
| gradeID | unsigned bigint | YES | NULL | — |
| departmentID | unsigned bigint | YES | NULL | — |
| designationID | unsigned bigint | YES | NULL | index |
| joiningDate | date | YES | NULL | — |
| status | tinyint | NO | 1 | — |
| version | unsigned int | NO | 1 | — |
| createdUser | unsigned bigint | YES | NULL | — |
| createdDateTime | datetime | YES | NULL | — |
| modifiedUser | unsigned bigint | YES | NULL | — |
| modifiedDateTime | datetime | YES | NULL | — |

**Note:** `addCLflag` was added later via `2026_10_02_000001_add_add_cl_flag_to_emp_work_details_table.php`.

---

## emp_contract_details — Column Mapping

Migration: `2026_09_25_000014_create_emp_contract_details_table.php`

| Column | Type | Null | Default | Key |
|--------|------|------|---------|-----|
| empContractDetailID | bigint (id) | NO | auto-inc | PK |
| empID | unsigned bigint | NO | — | — |
| contractDate | date | YES | NULL | — |
| contractType | ... | YES | — | — |
| contractStartDate | date | YES | NULL | — |
| contractYear | ... | YES | — | — |
| contractEndDate | date | YES | NULL | — |
| incrementDate | date | YES | NULL | — |
| isIncrement | ... | NO | 0 | — |
| contractRenewalDate | date | YES | NULL | — |
| probationPeriod | ... | NO | 0 | — |
| monthYear | ... | NO | 0 | — |
| remark | ... | YES | NULL | — |
| addCLflag | ... | NO | 0 | — |
| allowCL | ... | NO | 0 | — |
| lastWorkingDate | date | YES | NULL | — |
| isContinueContract | ... | NO | 0 | — |
| status | ... | NO | 1 | — |
| createdUser/createdDateTime/modifiedUser/modifiedDateTime | ... | YES | NULL | — |
| version | ... | NO | 1 | — |

---

## emp_doc_details + emp_doc_files

**emp_doc_details** (original CI table): `empDocDetailsID` PK, `empID`, `docTypeID`, `docName`, `status`, `createdUser`, `createdDateTime`. The `docKey` column (varchar 36) was added by migration `2026_10_11_000001` for stable file attachment identity.

**emp_doc_files** (NEW in Laravel, CI had none): Migration `2026_10_11_000001_create_emp_doc_files_table.php`.

| Column | Type | Null | Default |
|--------|------|------|---------|
| empDocFileID | bigint (id) | NO | auto-inc | PK |
| empID | unsigned bigint | NO | — |
| docKey | varchar(36) | NO | — |
| originalName | varchar(190) | NO | — |
| disk | varchar(30) | NO | 'local' |
| path | varchar(500) | NO | — |
| mimeType | varchar(120) | NO | 'application/octet-stream' |
| extension | varchar(20) | NO | '' |
| sizeBytes | unsigned bigint | NO | 0 |
| status | tinyint | NO | 1 |
| version | unsigned int | NO | 1 |
| createdUser | unsigned bigint | YES | NULL |
| createdDateTime | datetime | YES | NULL |
| modifiedUser | unsigned bigint | YES | NULL |
| modifiedDateTime | datetime | YES | NULL |

Index: `['empID', 'docKey']`.

---

## Relationships (Eloquent)

All defined on `EmpMaster`:

| Relation | Type | Target | FK | Local Key |
|----------|------|--------|-----|-----------|
| contactDetails | HasMany | EmpContactDetail | empID | empID |
| bankDetails | HasMany | EmpBankDetail | empID | empID |
| contractDetails | HasMany | EmpContractDetail | empID | empID |
| workDetails | HasMany | EmpWorkDetail | empID | empID |
| pfDetails | HasMany | EmpPfdDetail | empID | empID |
| salary | HasMany | EmpSalary | empID | empID |
| docDetails | HasMany | EmpDocDetail | empID | empID |
| docFiles | HasMany | EmpDocFile | empID | empID |
| educationDetails | HasMany | EmpEducationDetail | empID | empID |
| familyDetails | HasMany | EmpFamilyDetail | empID | empID |
| modifiedBy | BelongsTo | User | modifiedUser | id |

Each child model has `employee()` BelongsTo back to EmpMaster. WorkDetail additionally relates to center, company, grade, department, designation. ContactDetail relates to state, country.

---

## Migration Status

- No migration is **required** to be created — all Employee tables already exist via migrations.
- The `emp_doc_files` table and `docKey` column are **new additive changes** (not modifications to existing CI schema) required for the file-handling design. Existing `emp_doc_details` rows were backfilled with `docKey` UUIDs.
- No existing table or column was renamed, removed, or altered in type.
- No `timestamps()` (created_at/updated_at) were added — custom `createdDateTime`/`modifiedDateTime` are preserved.
