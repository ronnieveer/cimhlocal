# Master Table Blueprint

Rules and strategy for building master-table modules in this application, distilled from the Country Master implementation. Follow this document for every new master (City, State, Department, Designation, Grade, Blood Group, etc.) unless an explicit exception is approved.

## 1. Database

- Table name: `<entity>_master` (e.g. `city_master`).
- Primary key: `$table->id('<entity>ID')` (e.g. `cityID`).
- Columns:
  - the entity name column(s): `string('<entity>Name', 100)` (adjust max length to the legacy definition).
  - `status` tinyint default 1  → 0 = inactive, 1 = active, 2 = deleted.
  - `version` unsigned int default 1  → optimistic-concurrency token, server-controlled, never mass-assignable.
  - audit columns: `createdUser`, `createdDateTime`, `modifiedUser` (nullable), `modifiedDateTime` (nullable). They are always stamped server-side by the `Auditable` trait (see §2) — never read from the client.
- **NO indexes beyond the PRIMARY key on any master table.** Do not add `unique` or `status` indexes. Duplicate-name protection is application-layer only, via the `unique:table,column` validation rule.
- Legacy tables are often pre-existing (imported from chaitanya). Guard create migrations with `if (Schema::hasTable('<entity>_master')) return;` and write separate additive migrations for `version` and index cleanup, each guarded (`Schema::hasColumn` / `Schema::hasIndex`).

## 2. Model (`app/Models/<Entity>Master.php`)

Mirror `CountryMaster` exactly:

- Status constants `STATUS_INACTIVE = 0`, `STATUS_ACTIVE = 1`, `STATUS_DELETED = 2`.
- `public const CREATED_AT = 'createdDateTime';` and `public const UPDATED_AT = 'modifiedDateTime';`
- `$table`, `$primaryKey`, `$fillable` (never include `version`).
- `casts()`: `status` and `version` as integers, `createdDateTime`/`modifiedDateTime` as `datetime`.
- `modifiedBy(): BelongsTo` → `User` via `('modifiedUser', 'id')`.
- **Use the `Auditable` trait** (`use Auditable;`) so the audit fields are auto-stamped and no caller has to supply them:
  - Authenticated request → records the real actor (`auth()->user()->id`) in `createdUser`/`modifiedUser`.
  - No logged-in user (tinker, importers, jobs, direct model usage) → falls back to the administrator user (default-role user, lowest id) and `now()`.
  - On create only the missing fields are filled; `createdUser`/`createdDateTime` are never rewritten by later edits.

## 3. Controller (`app/Http/Controllers/Api/<Entity>MasterController.php`)

Five methods, all server-authoritative (user id always `$request->user()->id`, never from the client):

- **index**: `where('status', '!=', STATUS_DELETED)` + `with(['modifiedBy' => fn ($q) => $q->select('id', 'user_name')])`, then `CimhTableList::make($builder, [...])->respond($request)` with:
  - `primaryKey`, `sortColumns` whitelist, `defaultSort => [PK, 'desc']`
  - lightweight `select` (list columns only)
  - `searchable` (name column), `filters` (`status` closure)
- **show**: return the record snapshot (authoritative values + `version` for the edit form).
- **store**: validate with `required|string|max:…|regex:/^[A-Za-z ]+$/|unique:table,column`; create with server-set `status` default (audit columns come from the model's `Auditable` trait — the controller simply passes `$request->user()->id` as the actor when already stamping explicitly, otherwise the trait fills them); `ActivityLogger::record('CREATE', '<ENTITY>_MASTER', ...)`; `refresh()`; return 201.
- **update**: validate editable fields + `version` (`required|integer|min:1`); run `OptimisticRecordUpdater::update($record, $incoming, $editableFields, (int) $data['version'], $request->user()->id)`:
  - conflict (`$result['conflict']`) → 409 with `fresh()` record for "Reload Latest".
  - `! $result['changed']` → return record with `changed: false`, no audit churn.
  - success → `ActivityLogger::record('UPDATE', ...)` with only the old/new changed fields.
- **destroy**: `ActivityLogger::record('DELETE', ...)`; soft-delete only → `status = STATUS_INACTIVE` + `modifiedUser`/`modifiedDateTime`. Rows are never removed.

## 4. Routes (`routes/api.php`)

```php
// <Entity> master
Route::get('{entities}',   [<Entity>MasterController::class, 'index'])->middleware('can:read,masters-{entity}');
Route::post('{entities}',  [<Entity>MasterController::class, 'store'])->middleware('can:create,masters-{entity}');
Route::get('{entities}/{<entity>}', [<Entity>MasterController::class, 'show'])->middleware('can:read,masters-{entity}');
Route::put('{entities}/{<entity>}', [<Entity>MasterController::class, 'update'])->middleware('can:update,masters-{entity}');
Route::delete('{entities}/{<entity>}', [<Entity>MasterController::class, 'destroy'])->middleware('can:delete,masters-{entity}');
```

Wrap the route group in `['web', 'auth', 'auth.active', 'idempotency']`.

## 5. Frontend page (`resources/js/pages/masters/<entity>.vue`)

Copy `country.vue` and rename symbols:

- `definePage({ meta: { action: 'read', subject: 'masters-<entity>' } })`.
- `useCimhTable({ endpoint: '/{entities}', primaryKey: '<entity>ID', defaultSort: { key: '<entity>ID', order: 'desc' }, searchMode: 'server', sortColumns, localSearchKeys, serverParams: status filter })`.
- Columns: index checkbox, ID, name, Status chip, User (modified-by), Actions.
- Add/Edit dialog (simple CRUD → modal) with `requiredValidator` + `alphaSpaceValidator`, status `VSwitch`, dirty-snapshot check, idempotency key header, dirty-close warning, 409 conflict → "Reload Latest Record".
- Wrap Add/Edit/Delete with `v-if="$can('create'|'update'|'delete', 'masters-<entity>')"`.
- CSV import with `/^[A-Z ]+$/i` name validation and `normalizeStatus`; CSV/Excel/PDF export of visible columns.
- `onBeforeUnmount(() => table.stop())`.

## 6. Icons

The app uses Iconify CSS-mask classes (`tabler-*`). `icons.css` is gitignored and regenerated by `npm run build:icons` (runs on postinstall). `resources/js/plugins/iconify/build-icons.js` scans only `resources/js` for icon usage; an icon referenced **only** from backend data (e.g. `menu_master.iconClass`) is silently missing. Add such icons to the explicit `getBackendOnlyIcons()` list in `build-icons.js`.

To check availability of an icon, grep `resources/js/plugins/iconify/icons.css`. A master with `iconClass: null` (e.g. City) needs no icon work; the page dialog avatar should reuse an icon already present in `icons.css`.

## 7. ACL / menu wiring

Everything is data-driven in the DB (persisted via the admin UI, matching rows in `db backup\cimhdb1.sql`):

- `menu_master` row: `hrefAction = 'masters-{entity}'`, `iconClass`, `description` (feeds `menuInfo()` page-header tooltip).
- `form_master` row with subject `masters-{entity}` and `permission_master` rows (`read:{entity}`, `data:{entity}`) linked to roles.

Authorization is enforced server-side by the `can:{action},masters-{entity}` middleware on every route; the frontend `$can()` guards only affect UI visibility.

## 8. Verification checklist

- `php artisan migrate` succeeds; on the table ONLY the PRIMARY key index remains.
- Each endpoint works for an authorized user and returns 403 for an unauthorized user.
- Edit conflict path returns 409 and "Reload Latest" recovers.
- `npm run build` succeeds (~1m40s, PWA generateSW) and assets are hard-refreshed in the browser.
- Search, sort, pagination, CSV import, and CSV/Excel/PDF exports work.
- Activity log rows are written on CREATE/UPDATE/DELETE with only changed fields on UPDATE.
- Creating a record with no logged-in user (direct model usage) stamps the admin user and current timestamps in all four audit columns; `createdUser`/`createdDateTime` survive later edits.

## 9. Reference implementation

- Backend: `app/Models/CountryMaster.php`, `app/Http/Controllers/Api/CountryMasterController.php`, `app/Services/CimhTableList.php`, `app/Services/OptimisticRecordUpdater.php`, `app/Services/ActivityLogger.php`, `app/Traits/Auditable.php`.
- Frontend: `resources/js/pages/masters/country.vue`, `resources/js/composables/useCimhTable.js`, `resources/js/@core/utils/validators.js`.
- Migrations: `database/migrations/2026_09_06_000001_create_country_master_table.php`, `2026_09_12_000002_add_version_to_country_master_table.php`, `2026_09_12_000004_drop_indexes_from_country_master_table.php`.