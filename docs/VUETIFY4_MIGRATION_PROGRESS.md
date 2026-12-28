# Vuetify 4 Migration Progress (CIMH)

## Scope / Safety
- **Project:** CIMH (Laravel + Vue 3 SPA with Vue Router, customized Vuexy 9.5.x-based architecture) + Vuetify 3.
- **Migration branch (only):** `upgrade/vuetify-4` (tracking `origin/upgrade/vuetify-4`).
- **Stable backup (untouched):** `feature/inertia` commit `4892023`, tag `cimh-vuetify3-stable` pushed to origin.
- **`main` branch:** exists locally/remotely but was not used as the backup target in this session; no changes made to `main`.
- **No force-push / no reset / no clean / no merge performed.**

## Phase 0 — Environment and Baseline (completed, no migration changes)
- **Git:** `upgrade/vuetify-4` clean except preserved untracked `toArray()`; origin configured.
- **Runtime:** Node `v22.15.0`, npm `10.8.2`, PHP `8.4.24` (Herd), Laravel `13.40.0`.
- **Baseline checks:** `php artisan about --json` OK; Vite dev endpoint responded 200 (`public/hot` present); `npm run build` PASS (5m 25s, warnings only); `npm run test:unit` = 1 failed / 66 passed (pre-existing `tableCellText.spec.js` date-format expectation).
- **No app source/dependency changes.** Docs created.

## Phase 1 — Complete Vuetify Dependency Audit (completed, no migration changes)

### Objective
Identify every dependency that can affect Vuetify 4 compatibility and produce an upgrade plan (no dependency changes).

### Files inspected
- `package.json`, `package-lock.json`
- `vite.config.js`
- `resources/js/plugins/vuetify/index.js`, `defaults.js`, `theme.js`, `icons.js`
- `resources/js/components/tables/CimhDataTable.vue` (targeted)
- `resources/js/composables/usePrecognitiveValidation.js`, `resources/js/@core/components/app-form-elements/AppDateTimePicker.vue` (false-positive check)
- `resources/js/pages/application-rules.vue` (VRow dense)
- `resources/js/pages/components/snackbar.vue`, `resources/js/views/demos/components/snackbar/*` (multi-line)
- Scans across `resources/js/` and `resources/styles/` for typography/elevation/grid/snackbar/form-slot/item-slot/date-picker patterns

### Official audit sources
- Vuetify MCP: `get_upgrade_plan(v3->v4)`, `get_upgrade_rules(v3->v4)`, `get_installation_guide(vite)`
- Context7 Vuetify docs (`/websites/vuetifyjs_en`) for v4 upgrade notes (CSS layers, default theme `system`, breakpoints, Vite install)

### Dependency audit summary
| Package | Current | Required/Target | Compatibility | Action |
|---|---:|---:|---|---|
| vuetify | 3.10.8 | 4.4.2 (latest stable v4) | Major breaking upgrade | Phase 2 only |
| vite-plugin-vuetify | 2.1.2 | 2.1.3 | likely required/compatible | Phase 2 with vuetify |
| vue | 3.5.46 | keep 3.5.x (optional 3.5.48 patch) | compatible | no change |
| vite | 7.3.8 | keep | compatible | no change |
| @vitejs/plugin-vue | 6.0.1 | keep | compatible | no change |
| vue-router/pinia/vue-i18n | 4.5.1/3.0.3/11.4.24 | keep | unrelated | no change |
| sass | 1.76.0 | keep 1.x for now | validate with v4 | no change now |
| unplugin-* / eslint / vitest / playwright | current | keep | unrelated | no change |
| eslint-plugin-vuetify | not installed | optional migration aid | optional | do not auto-install |

### Key v4 breaking-change impacts identified
- **CSS layers mandatory** (high): custom Vuexy/CIMH SCSS and overrides may be overridden by layer order; must plan layer/order strategy.
- **Typography class rename** (high, codemod): widespread `text-h*`/`text-body-*`/`text-subtitle-*` usage in Vuexy pages/components.
- **Grid overhaul** (high, codemod): VRow/VCol prop changes; `VRow dense` found (`application-rules.vue`); full scan needed.
- **VSelect/VAutocomplete/VCombobox item slot** (high, codemod): no direct `#item="{ item ... }"` found in quick scan, but app wraps these components globally in Vuetify plugin.
- **Default theme becomes `system`** (medium): app has explicit themes but should set `defaultTheme` intentionally to preserve current UX.
- **Breakpoints changed** (medium): Vuexy layouts/responsive styles may shift.
- **VBtn uppercase removed** (medium): visual change unless restored via defaults/Sass.
- **Elevation scale 0-24 -> 0-5** (medium): limited usages found (`elevation-0/2/6`).
- **Snackbar multi-line removed** (medium): demo snackbar usages found.
- **VForm slot props unreffed** (medium): no obvious slot usage found; verify.
- **VDatePicker/VDataTable API**: VDatePicker no direct usage found; VDataTableServer/Virtual used in demo views; custom table wrapper uses `items-per-page` prop and must be validated.

### Validation
- No commands that modify deps/code were run.
- `git status --short` shows only intended Phase 0/1 docs + preserved `toArray()`.

### Files modified
- `docs/VUETIFY4_MIGRATION_PROGRESS.md`
- `docs/VUETIFY4_MIGRATION_COMPATIBILITY.md`

### Dependencies changed
- None.

### Remaining risks / blockers for Phase 2
- CSS layer/order strategy must preserve Vuexy + CIMH overrides without redesign.
- Vuetify plugin uses `VVideo` from `vuetify/labs/VVideo` and global component wrappers; v4 API/path must be verified before upgrade.
- Large typography/grid migration surface (mechanical but high-volume).
- No eslint-plugin-vuetify/codemods applied yet; codemods must be reviewed before use.

### Git commit
- Not committed (awaiting approval; can commit Phase 0+1 docs as a docs-only checkpoint). Untracked `toArray()` preserved.

## Next phase (blocked pending approval)
Phase 2 — Vuetify 4 configuration migration (upgrade only necessary packages; preserve Laravel/Vite/Inertia?N/A/Vuexy/PWA setup; verify build/start). **STOP after Phase 1 plan per task instructions.**
