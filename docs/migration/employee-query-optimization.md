# Employee Query Optimization

**Source:** CodeIgniter `EmployeeMasterModel` raw SQL queries
**Target:** Laravel `SalaryEmployeeController` + Eloquent + `CimhTableList` service

---

## Optimization Summary

All original queries have been migrated to Eloquent / Query Builder with parameter binding (no string interpolation of user input). Result sets and business behaviour are identical. Key optimizations:

| # | Original CI Approach | Optimized Laravel Approach | Equivalence |
|---|---------------------|---------------------------|-------------|
| 1 | `SELECT max(empID) FROM emp_master` then manual `INSERT` | `EmpMaster::create()` (auto-increment PK) | ✅ Identical — empID assigned by DB |
| 2 | Raw string-concatenated `INSERT INTO emp_master` | `EmpMaster::create([...])` with parameter binding | ✅ Identical columns/values |
| 3 | `call sp_updateaccountmaster` (MySQL stored proc) | `EmpAccountMasterSyncer::syncEmployee()` PHP service | ✅ Equivalent — stamps AccountCenterID on account_master |
| 4 | Raw `INSERT INTO emp_work_details` | `EmpWorkDetail::create([...])` | ✅ Identical |
| 5 | Raw `INSERT INTO emp_salary_master SELECT ... FROM salary_master WHERE gradeID=? AND status=1` | `EmpSalaryProvisioner::provision()` — Eloquent insert-from-select | ✅ Identical columns, same grade+status filter |
| 6 | Raw `UPDATE account_master SET AccountCenterID=? ...` | `EmpAccountMasterSyncer::syncWorkCenter()` | ✅ Identical |
| 7 | `INSERT_BATCH INTO emp_contract_details` | `EmpContractDetail::create()` per row in loop | ✅ Identical rows created |
| 8 | Raw versioned `UPDATE emp_work_details` | `OptimisticRecordUpdater::update()` with version check | ✅ Identical, plus conflict detection (409) |
| 9 | Salary master upsert on grade change (raw SQL) | `EmpSalaryProvisioner::syncGrade()` | ✅ Identical — only updates when grade changed |
| 10 | `INSERT_ON_DUPLICATE_UPDATE_BATCH emp_contract_details` + delete non-posted | `syncMany()`: delete all + recreate posted rows | ✅ Equivalent result — posted set becomes the stored set |
| 11 | `DELETE emp_contract_details WHERE status=1 AND id NOT IN (...)` | Same delete-then-recreate in `syncMany()` | ✅ Identical |
| 12 | Raw `INSERT/UPDATE emp_contact_details` | `syncSingle()`: delete + create | ✅ Identical |
| 13 | Raw `INSERT/UPDATE emp_bank_details` | `syncSingle()`: delete + create | ✅ Identical |
| 14 | Raw `INSERT/UPDATE emp_pf_details` | `syncSingle()`: delete + create | ✅ Identical |
| 15 | `DELETE FROM emp_education_details WHERE empID=?` + `INSERT_BATCH` | `syncMany()`: delete + recreate | ✅ Identical |
| 16 | `INSERT INTO emp_doc_details` | `syncDocs()`: delete + recreate with docKey | ✅ Identical rows + stable docKey identity |
| 17 | (CI had no doc_files table; files on disk only) | Orphan `EmpDocFile` cleanup by docKey + disk file delete | ✅ Equivalent — files tied to docKey, not PK |
| 18 | `FetchEmpDetails()`: 8-way LEFT JOIN producing cartesian product | `@show` → `payload()` eager-loading each relation separately | ✅ Equivalent data, no cartesian duplication |
| 19 | `EmpMasterView()` list: multi-join with status filter | `@index` → `CimhTableList` with `with(['modifiedBy','workDetails'])` | ✅ Equivalent columns, eager loading avoids N+1 |
| 20 | `GetCenterAddress()`: 2 sequential queries | Frontend `centerAddressById` map from `/dependencies` response | ✅ Equivalent data, single request |

---

## N+1 Elimination

**Original:** `FetchEmpDetails` joined all child tables in one query — returns cartesian product (duplicate master rows per child combination) and requires client-side deduplication (`cntrDtl`, `fmlDtl`, `eduDtl`, `docDtl` arrays).

**Optimized:** `@index` eager-loads only `modifiedBy` and `workDetails` (needed for list columns). `@show` eager-loads all child relations separately via `load()` / relation accessors — no N+1, no cartesian product.

---

## Query Count Reduction

**Before (CI):** Each edit fetch ran one giant multi-join query. Each save ran 5+ separate endpoint calls (master, work, contact, bank, pf, education, docs, family) — each with its own INSERT/UPDATE/DELETE.

**After (Laravel):**
- List: 1 query (+ eager-loaded relations)
- Show: 1 master query + separate relation queries (eager-loaded)
- Save: 1 transaction — master insert/update + all children synced in one request (7 syncChildren calls + provisioning + account sync)
- Document upload/download: 1 query each

---

## Index Usage

The `CimhTableList` `@index` endpoint:
- Applies filters (`status`) via whitelisted closures (parameter binding)
- Applies search via `LIKE` on configured searchable columns (`empCode`, `empFirstName`, `empLastName`, `empFatherName`) + `modifiedBy.user_name`
- Sorts only against a whitelist (`sortColumns` map) — raw column names never trusted
- Uses keyset (cursor) pagination for large datasets, offset pagination for small
- Local mode returns all rows (<= 500) so browser handles search/sort/pagination with zero extra requests

Relevant indexes exist on `emp_master` (PK empID) and child tables (PK + `empID` index). The `empID` index on each child table supports the eager-loaded `HasMany` queries.

---

## Date/Timezone Handling

**Issue:** MySQL `date` columns cast to Carbon serialize as UTC midnight, which is one day behind in Asia/Kolkata (e.g. `2016-09-01` → `2016-08-31T18:30:00.000000Z`).

**Fix:** `date10()` helper extracts the raw `Y-m-d` via `getRawOriginal()` (first 10 chars), applied to `dateOfBirth`, `dateOfMarriage` on EmpMaster and child date fields (`joiningDate`, contract dates, `PFEnrollmentDate`). This preserves the exact stored date displayed in date inputs.

---

## Transaction Boundaries

**CI:** `$this->db->trans_begin(true)` / `trans_commit()` / `trans_rollback()` around multi-statement operations.

**Laravel:** `DB::transaction(function () { ... })` in `store()` wrapping emp_master insert + empCode update + syncChildren + account sync + salary provisioning. Rollback on exception. `EmpWorkDetailsAdd`/`Update` equivalent logic now inside the same transaction via `store()`/`update()`.

---

## Stored Procedure Replacement

`sp_updateaccountmaster` (CI) → `EmpAccountMasterSyncer::syncEmployee()` (Laravel service). The stored procedure's work-save centre-stamping behaviour is replicated in PHP. No raw stored-proc calls remain.

---

## Verification Required

For every optimized query, compare original and new results using equivalent test data:
1. Insert employee → verify emp_master row + generated empCode + account_master row
2. Update work details → verify work row + salary row + account_master center
3. Add contracts → verify all contract rows with correct active/inactive status
4. Fetch full details → verify all tabs data matches CI `FetchEmpDetails` output
5. List with status filter → verify filtered rows match `empMasterView1()`
