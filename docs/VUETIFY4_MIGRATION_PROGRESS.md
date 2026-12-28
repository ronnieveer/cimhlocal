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
- Audited `package.json`/lock, Vuetify plugin/config, styles, component usage patterns.
- Official sources: Vuetify MCP `get_upgrade_plan/get_upgrade_rules/get_installation_guide` (v3→v4), Context7 Vuetify docs.
- Upgrade target proposed: `vuetify@4.4.2`, `vite-plugin-vuetify@2.1.3`; keep Vue/Vite/Router/Pinia/Sass/i18n unchanged for now.
- Identified 22 v4 rules / key risks: CSS layers mandatory, typography/grid renames, VBtn uppercase, theme default `system`, breakpoints, VSelect item slot, VForm slot unref, elevation scale, VVideo labs path, Sass variable removals.
- No dependency/code changes.

## Phase 2 — Vuetify 4 Configuration Migration (completed)

### Objective
Upgrade core Vuetify installation without redesigning the application; keep Laravel/Vite/Vuexy/PWA integration intact.

### Files inspected
- `package.json`, `package-lock.json`
- `vite.config.js`
- `resources/js/plugins/vuetify/index.js`, `defaults.js`, `theme.js`, `icons.js`
- `resources/styles/variables/_vuetify.scss` (via Vite config reference)
- `resources/styles/@core/base/libs/vuetify/_variables.scss`
- `resources/styles/@core/template/libs/vuetify/_variables.scss`
- `resources/styles/@core/base/_mixins.scss`
- `node_modules/vuetify/lib/components/VSwitch/_variables.scss` (diagnosis)
- `node_modules/vuetify/lib/components/VSelect/*` (diagnosis)

### Dependencies changed
| Package | Before | After | Why |
|---|---:|---:|---|
| `vuetify` | 3.10.8 | 4.4.2 | Vuetify 4 migration target (latest stable v4) |
| `vite-plugin-vuetify` | 2.1.2 | 2.1.3 | Align with Vuetify 4 / latest plugin |

No other dependencies changed intentionally.

### Files modified
- `package.json`, `package-lock.json` (vuetify + vite-plugin-vuetify only)
- `resources/js/plugins/vuetify/index.js` (VVideo import path updated for v4: `vuetify/labs/VVideo` -> `vuetify/components/VVideo`)
- `resources/styles/@core/template/libs/vuetify/_variables.scss` (v4 Sass compatibility fixes)
- `resources/styles/@core/base/libs/vuetify/_variables.scss` (removed v3 shadow-opacity forwards removed in v4)
- `resources/styles/@core/base/_mixins.scss` (legacy shadow map fallback for v4-removed Vuetify shadow Sass maps)
- `docs/VUETIFY4_MIGRATION_PROGRESS.md`, `docs/VUETIFY4_MIGRATION_COMPATIBILITY.md`

### Technical explanation
- Kept existing Vite/Laravel/PWA/auto-import/router/layouts config intact. Did **not** add optimizeDeps overlay include because existing config already has `optimizeDeps.exclude: ['vuetify']` (conflicting strategy); noted for follow-up if dev z-index issue appears.
- Kept Vuexy Vuetify SCSS entry (`styles.configFile: resources/styles/variables/_vuetify.scss`) and existing plugin structure (defaults/icons/themes/i18n adapter/global select wrappers/aliases).
- Preserved explicit `defaultTheme` from `resolveVuetifyTheme(themeConfig.app.theme)` (avoids v4 `system` default surprise).
- Sass fixes required for v4 build:
  - Switch inset vars changed rem -> px (v4 VSwitch size math uses px arithmetic).
  - Removed v3-only forwards/vars no longer declared by Vuetify 4: `$shadow-key-umbra-opacity`, `$shadow-key-penumbra-opacity`, `$shadow-key-ambient-opacity`, `$shadow-key-umbra/penumbra/ambient` maps, `$select-chips-margin-bottom`, `$switch-inset-thumb-off-width`.
  - `@core/base/_mixins.scss` `elevation()` now uses local legacy shadow maps (Vuetify 4 removed `$shadow-key-*` Sass maps).

### Tests performed
- `npm install vuetify@4.4.2 --save-exact`
- `npm install vite-plugin-vuetify@2.1.3 --save-dev --save-exact`
- `npm run build` (multiple attempts while fixing Sass compatibility; final PASS)
- Built-app smoke test via Playwright (headless) against `https://cimhlocal.test/myapp/login` with `public/hot` temporarily removed/restored.

### Test results
- **Final `npm run build`: PASS** (`✓ built in 1m 43s`, PWA generated; warnings only: chunk size/dynamic-import notices).
- **Login page smoke (built assets): PASS** (HTTP 200, title `Login | Chaitanya`, expected login UI text rendered, no console/page errors).
- **Unit tests:** not rerun in Phase 2 (Phase 0 baseline: 1 pre-existing fail in `tableCellText.spec.js`).
- **Lint:** not run (script uses `--fix`).

### Issues found
- v4 Sass incompatibilities in Vuexy Vuetify variable overrides (switch rem/px math; removed shadow/select variables).
- Vuexy elevation mixin depended on removed Vuetify v3 shadow Sass maps.

### Issues fixed
- Build-blocking Sass incompatibilities above (minimal compatibility fixes).
- VVideo labs import path for v4.

### Remaining risks
- **High:** CSS layers mandatory in v4 may cause visual/CSS override regressions (Phase 5).
- **High:** typography/grid/component API breaking changes not migrated yet (Phase 3+).
- **Medium:** VBtn uppercase default removed; theme default is now system by Vuetify but project sets explicit default (verify actual behavior).
- **Medium:** VDataTable/VSelect/VForm/dialog/menu API behavior changes need runtime verification.
- **Medium:** optimizeDeps exclude/include conflict not changed; dev overlay z-index issue may appear.
- **Known pre-existing:** `tableCellText.spec.js` baseline failure.

### Git commit
- Pending (Phase 2 code/config/dependency changes staged/ready to commit on approval).

## Next phase (blocked pending approval)
Phase 3 — Vuetify component API migration (deprecated/renamed props/slots/events, VDataTable/select/dialog/form/etc.), with careful manual review before codemods.
