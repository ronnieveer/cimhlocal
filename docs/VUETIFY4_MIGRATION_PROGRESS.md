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
- Upgraded `vuetify` 3.10.8 -> 4.4.2 and `vite-plugin-vuetify` 2.1.2 -> 2.1.3.
- Updated VVideo import (`vuetify/labs/VVideo` -> `vuetify/components/VVideo`).
- Preserved Vuexy Vite/Laravel/PWA/router/i18n/plugin structure and explicit default theme.
- Fixed v4 Sass compatibility blockers: switch inset rem->px, removed v3-only shadow/select vars, added legacy shadow map fallback in elevation mixin.
- **Build PASS** (`npm run build`), **login smoke PASS** (built assets, 0 console errors).
- Commit: `76f29b1`.

## Phase 3 — Vuetify Component API Migration (partial checkpoint)

### Objective
Migrate v3 component API usage to v4 safely (no blind mass rewrite).

### Files inspected
- Grep scans for typography/elevation/grid/snackbar/item-slot/form-slot/date-picker/table patterns across `resources/js` and `resources/styles`.
- `resources/js/plugins/vuetify/defaults.js`, `resources/js/pages/application-rules.vue`, snackbar demos, messenger/chat components, AI components.

### Files modified
- `resources/js/plugins/vuetify/defaults.js` (VBtn `text-capitalize` default to preserve existing style after v4 uppercase removal)
- `resources/js/pages/application-rules.vue` (`VRow dense` -> `density="compact"`)
- `resources/js/components/messenger/MessengerPopupComposer.vue` (`elevation-6` -> `elevation-2`)
- `resources/js/components/messenger/MessengerPopupChat.vue` (`elevation-2` -> `elevation-1`)
- `resources/js/views/apps/chat/ChatLog.vue` (`elevation-2` -> `elevation-1`)
- `resources/js/@core/components/AIChatWindow.vue` (`elevation-6` -> `elevation-2`)
- `resources/js/@core/components/AIAssistantButton.vue` (`elevation-6` -> `elevation-2`)
- `resources/js/views/demos/components/snackbar/DemoSnackbarMultiLine.vue` (`multi-line` -> `min-height="68"`)
- `resources/js/views/demos/components/snackbar/demoCodeSnackbar.js` (`multi-line` -> `min-height="68"`)
- `resources/styles/_cimh-vuetify4-compat.scss` (new legacy typography class compatibility layer)
- `resources/styles/styles.scss` (imports compat stylesheet)

### Technical explanation
- Applied low-risk official v4 mappings found by scan (elevation scale, VRow dense, snackbar multi-line).
- Preserved VBtn visual style via defaults class `text-capitalize`.
- Added typography compatibility CSS for legacy MD2 class names (1146 usages) to preserve visuals without blind mass rename; full MD3 key/Sass typography migration still pending (Phase 5).
- No codemods run.

### Tests performed
- `npm run build` (PASS)
- Built-app login smoke previously PASS after Phase 2 (same build pipeline)

### Issues remaining (Phase 3 not fully complete)
- Typography class names still mostly legacy (compat layer added; MD3 class/key migration pending decision).
- VSelect/VAutocomplete/VCombobox item slot `internalItem` migration not applied (no direct pattern found; global wrappers need runtime validation).
- VDataTable/VDataTableServer/VDataTableVirtual API behavior not fully validated.
- VForm slot unref/defaults-provider undefined->null/dialog/menu/select behavior need runtime/module audit.
- Demo pages still contain some v3 patterns.

### Git commit
- Pending (this checkpoint).

## Phase 4 � Vuexy Core and Layout Compatibility (completed)

### Objective
Inspect Vuexy core/layouts/theme for v4 incompatibilities.

### Findings
- No vuetify/labs imports, no VRow dense, no multi-line prop, no VForm slot .value usage, no data-table/date-picker usage in core/layouts.
- Offset matches were VMenu/VTooltip offsets (valid) or SVG gradient offsets (false positives), not VCol grid offsets.
- Shared elevation/Sass shadow issues already fixed in Phase 2.

### Files modified / tests
- Docs only; no code changes. Build was PASS at Phase 3 checkpoint.

### Remaining risks
- Runtime layout/drawer/app-bar/menu behavior needs browser regression (Phase 9).

## Next phases (remaining)
Phase 4 Vuexy core/layout compatibility, Phase 5 theme/typography/SCSS migration, Phase 6 custom CIMH table migration, Phase 7 module regression, Phase 8 global functionality regression, Phase 9 responsive/visual regression, Phase 10 build/security/production verification, Phase 11 final review/merge prep.
