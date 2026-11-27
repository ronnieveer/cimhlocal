# Frontend Audit Report

**Scope:** `resources/js` (Vue 3 + Vuetify 3 SPA, file-based routing via unplugin-vue-router)
**Date:** 2026-11-19
**Auditor:** Senior frontend architect pass (Milestone 1)

## 1. Stack & conventions actually in use

| Item | Reality |
|---|---|
| Framework | Vue 3.5 (`<script setup>`, Composition API) |
| UI library | Vuetify 3.10 (NOT Tailwind) |
| Routing | Vue Router via `unplugin-vue-router` (`resources/js/pages`) |
| State | Pinia only where cross-page shared state is needed; local `ref`/`reactive` elsewhere |
| Tables | `CimhDataTable` + `useDataTable` + `useCimhTable` (server/local hybrid, cursor pagination) |
| Permissions | CASL `$can(action, subject)` |
| Notifications | `useToast` (replaces browser `alert`) |
| Forms | Inertia-style `useForm` is NOT used; project uses `$api` + local reactive models + Form Requests on backend |

> Note: earlier planning docs referenced Inertia.js/Tailwind. The application is in fact a Vuetify SPA. All frontend work follows the Vuetify conventions in `resources/js/plugins/vuetify`.

## 2. Inventory

- Vue SFCs (excluding `pages-build`): ~900
- Pages (`resources/js/pages`): ~140 route-level files
- Reusable components (`resources/js/components` + `@core/components`): ~60
- Composables (`resources/js/composables` + `@core/composable`): ~20
- Largest SFCs: `salary/emp-details.vue` (1920 lines), `salary/emp-extra-work.vue` (1519), `patients/details.vue` (1295), `acl/roles.vue` (1293).

## 3. Findings

### 3.1 Strengths (keep)
- Mature, well-architected `CimhDataTable`/`useCimhTable` with server+local hybrid mode, cursor pagination, chunked windowing, request deduplication and stale-response guards.
- Consistent CRUD pattern across all 33 `masters/*` pages (useDataTable + dialog form + dirty-check + optimistic concurrency via `version`).
- Vuetify theme tokens centralised in `resources/js/plugins/vuetify/theme.js` with light/dark support and cookie-persisted primary colour.
- Permission-aware UI via `$can` backed by server `can:` middleware.
- Auto-imports (unplugin) keep SFCs free of boilerplate imports.
- `PageTitle`, `ModulePlaceholder`, `CimhTable*` already exist as shared building blocks.

### 3.2 Gaps / risks
1. **No generic non-table state components.** `CimhTableEmpty`/`CimhTableLoading` are table-row specific. Pages that render non-table content (dashboards, settings, detail views) hand-roll `VProgressLinear`/`VAlert`/centered markup. → Added `EmptyState`, `LoadingState`, `ErrorState` in `resources/js/components/common/`.
2. **Oversized SFCs.** 25+ pages exceed 500 lines; several exceed 1000. These mix list + form + validation + conflict handling in one file. Recommend extracting a `useCrudForm` composable per module family (salary, masters) in a later milestone.
3. **Repeated boilerplate.** The agency/city/etc. master pages repeat ~120 lines of form-model/snapshot/dirty/conflict/save logic. A shared `useCrudForm` composable would remove duplication without changing behaviour.
4. **Inconsistent empty/loading/error states** across non-table views (some use `VAlert`, some use `ModulePlaceholder`, some nothing).
5. **`ModulePlaceholder` duplicated the empty-state markup.** Refactored to compose `EmptyState` (Milestone 1).
6. **TypeScript not used in SFCs.** All 900+ SFCs use plain `<script setup>`. TS is configured but not adopted. Recommendation: adopt TS only for NEW shared components (done) and new composables; do not mass-migrate.
7. **Performance watch items:** (a) some detail pages fetch entire related collections; (b) `pages-build` duplicates every page (doubles bundle source); (c) main CSS bundle ~3.2MB (Vuetify). Track in `docs/frontend-performance.md`.

### 3.3 Duplicates
- Route file names (`index.vue`, `[id].vue`, `[tab].vue`) are expected for file-based routing, not true duplicates.
- `dashboard.vue` exists in 3 locations (pages + 2 module dirs) — verify each is intentional.
- No duplicate shared component basenames beyond route files.

### 3.4 Accessibility / UX
- Most forms use Vuetify fields with labels; inline validation present on master forms.
- Keyboard navigation depends on Vuetify defaults; no project-wide focus-management utility.
- `confirm()`/`alert()` are not used for normal interactions (good); destructive actions use `Swal` or `ConfirmDialog`.

## 4. Milestone 1 deliverables (this pass)
- `docs/frontend-audit.md` (this file)
- Enriched `docs/frontend-architecture.md`, `docs/design-system.md`, `docs/vue-component-guidelines.md`, `docs/frontend-performance.md`, `docs/frontend-testing.md`
- New shared components: `components/common/EmptyState.vue`, `LoadingState.vue`, `ErrorState.vue`
- Refactored `components/ModulePlaceholder.vue` to compose `EmptyState`
- Verification: `npm run lint`, `npm run build`

## 5. Recommended next milestones
- M2: Standardise layouts/sidebar/header/responsive nav; improve dashboard widgets (replace placeholder stats).
- M3: Extract `useCrudForm` composable; standardise form field wrappers; add unsaved-changes guard reuse.
- M4: Optimise `CimhDataTable` consumers; audit N+1 endpoints with Laravel Boost.
- M5: Gradual refactor of oversized pages (salary/*, patients/details, acl/*).
- M6: Performance pass (bundle splitting, image optimisation, network audit via Chrome DevTools).
- M7: Playwright E2E for master CRUD + auth + responsive breakpoints.
