# Vuetify 4 Migration Compatibility (CIMH)

## Status
Phase 0 baseline complete. Phase 1 dependency audit complete (no dependency/code changes applied).

## Official references used (Phase 1)
- Vuetify MCP `get_upgrade_plan({from:"v3",to:"v4"})`
- Vuetify MCP `get_upgrade_rules({from:"v3",to:"v4"})` (22 rules)
- Vuetify MCP `get_installation_guide({platform:"vite"})`
- Context7 `/websites/vuetifyjs_en` (Vuetify 4 upgrade/install notes)

## Vuetify MCP v3->v4 rule summary (22 rules)
### High
- `v4/typography-classes` (MD2 -> MD3 typography classes, codemod available)
- `v4/grid-overhaul` (VRow/VCol props/offset behavior, codemod available)
- `v4/combobox-item-slot` (item slot renamed/internalItem, codemod available)
- `v4/css-layers` (CSS layers mandatory; unlayered custom CSS can override Vuetify unexpectedly)

### Medium
- `v4/elevation-levels`, `v4/snackbar-multi-line`, `v4/snackbar-queue`, `v4/form-slot-unreffed`, `v4/container-fill-height`, `v4/btn-text-transform`, `v4/theme-default` (default theme now `system`), `v4/breakpoints`, `v4/defaults-provider` (`undefined` skipped), `v4/vite-overlay-zindex`

### Low
- `v4/badge-dot-radius`, `v4/counter-color`, `v4/file-input-details`, `v4/radio-group-details`, `v4/text-field-details`, `v4/btn-display`, `v4/style-entry-points`, `v4/theme-unimportant`

## Codebase impact (initial scan)
- Typography classes (`text-h*`, `text-subtitle-*`, `text-body-1/2`, etc.): **many usages** across Vuexy pages/layouts/components/styles (high volume, mostly mechanical).
- Elevation: small usage found (`elevation-0/2/6`) in chat/messenger/front-page/navbar/core components.
- Grid: at least `VRow dense` in `resources/js/pages/application-rules.vue`; full VRow/VCol prop audit still needed in Phase 3.
- Snackbar `multi-line`: demo pages use it (`resources/js/views/demos/components/snackbar/*`, `resources/js/pages/components/snackbar.vue`); no app snackbar queue usage found.
- VForm slot unref pattern: no obvious `isValid.value` slot usage found; `AppDateTimePicker.vue` has local `isValid.value` (not VForm slot) — verify in Phase 3.
- VSelect/VAutocomplete/VCombobox item slot rename: no `v-slot:item="{ item... }"` matches found in quick scan; wrappers exist in `resources/js/plugins/vuetify/index.js` (must verify v4 slot API).
- VDatePicker/VDateInput: no direct usage found in quick scan.
- VDataTable: custom table uses Vuetify table components (`CimhDataTable.vue` includes `:items-per-page`); demo pages use `VDataTableServer/Virtual`.
- Theme: project sets explicit themes in `resources/js/plugins/vuetify/theme.js` and plugin; v4 default becomes `system` unless `defaultTheme` set.
- CSS layers: project has heavy custom SCSS (`resources/styles/@core-scss/**`, `resources/styles/_cimh-table.scss`, `resources/styles/vuetify-base.scss`) and `!important` usage likely; this is a major v4 risk.
- Styles import: currently imports `@core-scss/template/libs/vuetify/index.scss` and `@styles/vuetify-base.scss` (Vuexy-custom). Must preserve.

## Compatibility matrix (Phase 1)
| Package / Area | Current | Target (proposed) | Compatibility | Action | Risk |
|---|---:|---:|---|---|---|
| `vuetify` | 3.10.8 | 4.4.2 (latest v4 stable) | Breaking major upgrade | Upgrade in Phase 2 only | High |
| `vite-plugin-vuetify` | 2.1.2 | 2.1.3 (latest) | Likely compatible/needed with Vuetify 4 | Upgrade with Vuetify in Phase 2 | Medium |
| `vue` | 3.5.46 | keep 3.5.46 (optional patch 3.5.48 later) | Compatible | No change now | Low |
| `@vitejs/plugin-vue` | 6.0.1 | keep | Compatible with Vite 7 | No change now | Low |
| `vite` | 7.3.8 | keep 7.3.8 | Compatible | No change now | Low |
| `vue-router` | 4.5.1 | keep | Unrelated to Vuetify 4 | No change | Low |
| `pinia` | 3.0.3 | keep | Unrelated | No change | Low |
| `sass` | 1.76.0 | keep 1.x for now | Needs validation (v4 Sass/CSS layers behavior) | No change now; test in Phase 2 | Medium |
| `unplugin-vue-components` | 31.0.0 | keep | Used, but no Vuetify resolver detected | No change | Low |
| `unplugin-auto-import` | 20.3.0 | keep | Unrelated | No change | Low |
| `vue-i18n` | 11.4.24 | keep | Vuetify i18n adapter must be verified | No change; verify adapter API | Medium |
| `@mdi/font` | not installed | n/a | Project uses Iconify/tabler SVGs | No change | Low |
| `eslint-plugin-vuetify` | not installed | optional 2.x for migration assist | Helpful but not required | Optional in later phase, do not force | Low |
| Vuexy core/layout styles | customized | keep customized | High SCSS/CSS-layer risk | Manual migration only | Very High |

## Pre-existing baseline issues (not migration regressions)
- `tests/frontend/unit/tableCellText.spec.js` fails on baseline (`2026-12-23` => `23-12-2026`).
