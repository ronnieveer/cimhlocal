# Messenger / Ticket Platform — Implementation Report

Status: **Phase A complete, pending explicit review**. Phase B and Phase C remain blocked until the security gate and the separate Discord-storage/Chatify architecture decision are both reviewed. This report records actually executed work, commands, results, and unresolved issues.

## Phase 0 — Pre-install verification

Completed read-only on 2026-11-27. Results are in `architecture-audit.md` §9 and `implementation-plan.md` §Phase 0.

- No packages installed.
- No migrations run.
- No application code changed.
- Dedicated `testing` database confirmed.
- Baseline `composer audit`: 27 advisories / 10 packages.
- Baseline `npm audit`: 74 vulnerabilities.
- Phase 0 passed as a verification gate; installation remained blocked pending approval.

## Phase A — Security audit remediation

### Composer analysis (verified, not yet applied)

- All **27** advisories have published patched versions on the project's current major branches: Laravel 13.x, Symfony 8.1.x, PhpSpreadsheet 5.x, Commonmark 2.x and Flysystem 3.x. No major-version upgrade is required.
- Scope: 25 advisories affect production packages; 2 affect dev-only `symfony/yaml`. Direct affected packages are `laravel/framework` and `phpoffice/phpspreadsheet`; the rest are transitive.
- Severity breakdown: 1 critical, 6 high, 4 medium, 3 low, 13 unrated (FriendsOfPHP advisories with `severity: null` in `composer audit`).
- A naive `composer update ... --with-all-dependencies` dry run produced 60 package changes including unnecessary major bumps (Guzzle 7→8, PSR-7 2→3, Brick Math 0.18→1.0). It was **rejected**.
- The validated minimal command uses `--minimal-changes` and produces exactly **11 package updates, 0 installs, 0 removals**:

```powershell
composer update laravel/framework:13.40.0 laravel/prompts:0.3.25 league/commonmark:2.10.2 league/flysystem:3.35.3 phpoffice/phpspreadsheet:5.10.0 symfony/http-foundation:8.1.12 symfony/http-kernel:8.1.12 symfony/mailer:8.1.12 symfony/mime:8.1.12 symfony/routing:8.1.12 symfony/yaml:8.1.12 --minimal-changes --no-interaction
```

The dry run was executed successfully. The real update was then applied exactly as specified.

### Composer update result (applied)

Executed on 2026-11-27:

```powershell
composer update laravel/framework:13.40.0 laravel/prompts:0.3.25 league/commonmark:2.10.2 league/flysystem:3.35.3 phpoffice/phpspreadsheet:5.10.0 symfony/http-foundation:8.1.12 symfony/http-kernel:8.1.12 symfony/mailer:8.1.12 symfony/mime:8.1.12 symfony/routing:8.1.12 symfony/yaml:8.1.12 --minimal-changes --no-interaction
```

Result:

- `composer.lock` updated with exactly 11 package upgrades, 0 installs, 0 removals.
- Upgraded: `laravel/framework` 13.25.0→13.40.0, `laravel/prompts` 0.3.22→0.3.25, `league/commonmark` 2.10.0→2.10.2, `league/flysystem` 3.35.2→3.35.3, `phpoffice/phpspreadsheet` 5.9.0→5.10.0, `symfony/http-foundation` 8.1.4→8.1.12, `symfony/http-kernel` 8.1.4→8.1.12, `symfony/mailer` 8.1.2→8.1.12, `symfony/mime` 8.1.4→8.1.12, `symfony/routing` 8.1.2→8.1.12, `symfony/yaml` 8.1.2→8.1.12.
- Laravel remains on 13.x; PHP runtime remains 8.4.24; no Vue/Vuetify/Vite versions were changed.
- `composer audit --locked --format=summary`: **No security vulnerability advisories found**.
- `composer audit --locked --no-dev --format=summary`: **No security vulnerability advisories found**.
- `php artisan --version`: **Laravel Framework 13.40.0**.
- Full PHPUnit with the subprocess memory limit raised: `php -d memory_limit=512M vendor/bin/phpunit --configuration phpunit.xml --colors=never` → **532 tests, 3942 assertions, 6 failures**.
- All 6 failures were reproduced in the clean baseline worktree at `C:\Users\HP\AppData\Local\Temp\opencode\cimh-baseline` (HEAD `4de469f`), so they are pre-existing and unrelated to this remediation:
  - `AuthorizationTest::test_admin_can_read_all_masters` — 404 instead of 200.
  - `AuthorizationTest::test_doctor_can_read_but_not_write_users` — 422 invalid `role_id` instead of 403.
  - `AuthorizationTest::test_doctor_can_create_roles_but_not_update_them` — 200 instead of 403.
  - `AuthorizationTest::test_doctor_permission_service_rules` — 11 instead of 2.
  - `AuthorizationTest::test_doctor_can_service_respects_buttons` — 11 instead of 2.
  - `AuthorizationTest::test_doctor_gets_filtered_menu_tree` — 11 instead of 2.
- A default-memory full run still fails with `Allowed memory size of 134217728 bytes exhausted` in `maennchen/zipstream-php/src/File.php`; the target Excel-report test passes with 512M.

### NPM baseline remediation (applied)

Baseline `npm audit`: **74 vulnerable entries / 104 distinct advisories** (3 critical, 28 high, 41 moderate, 2 low; 24 direct and 50 transitive; production 41, both 5, dev-only 28).

Applied direct dependency changes in `package.json`:

| Package | Before | After |
|---|---|---|
| `@casl/ability` | 6.7.3 | 6.7.5 |
| `dompurify` | ^3.4.15 | ^3.4.17 |
| `shepherd.js` | 13.0.3 | 15.3.0 |
| `swiper` | 11.2.10 | 12.1.2 |
| `vue` | 3.5.22 | 3.5.46 |
| `vue-i18n` | 11.1.12 | 11.4.24 |
| `@iconify/tools` | 4.1.4 | 5.0.14 |
| `vite` | 7.1.12 | 7.3.8 |
| `xlsx` | ^0.18.5 | `https://cdn.sheetjs.com/xlsx-0.20.3/xlsx-0.20.3.tgz` |

Applied narrow `overrides` for transitive advisories: `js-yaml`, `markdown-it`, `prosemirror-view`, `source-map-js`, `fast-uri`, `follow-redirects`, `undici`, `serialize-javascript`, `colord`, scoped `postcss-selector-parser` 6/7, `@intlify/core-base`, `@intlify/message-compiler`, `@intlify/shared`, `vue-i18n`, scoped `minimatch` under `@typescript-eslint/typescript-estree` and `unplugin-*`, scoped `brace-expansion` under `minimatch` 3/5, `brace-expansion@5`, and `svgo@3`. The original `@tiptap/core: ^2` override was later removed during the dedicated Tiptap 3 migration; the original `prosemirror-view` mitigation was retained and moved to `1.42.6`.

`@iconify/tools` 5 removed the package-root exports used by `resources/js/plugins/iconify/build-icons.js`. Per current Iconify Tools docs, the imports were changed to the explicit ESM paths:

- `@iconify/tools/lib/colors/parse.js`
- `@iconify/tools/lib/import/directory.js`
- `@iconify/tools/lib/optimise/svgo.js`
- `@iconify/tools/lib/svg/cleanup.js`

`xlsx` was moved to the SheetJS CDN release 0.20.3 per user direction. The CDN is the authoritative SheetJS source; npm's registry copy is stale at 0.18.5. `package-lock.json` records the exact HTTPS tarball URL and npm-generated integrity value. `npm ls xlsx --all` reports only `xlsx@0.20.3`.

### Tiptap 2 → 3 dedicated migration

Advisory resolved: **GHSA-cp6q-959q-f8rh** / npm advisory **1158508**, moderate, affected `>=2.0.0-alpha.0 <3.30.4`, fixed in 3.35.0.

Inventory before migration:

- Installed Tiptap packages were 2.27.2 except `@tiptap/extension-table@2.27.3`.
- In-use imports were `StarterKit`, `Placeholder`, `TextAlign`, `Image`, `EditorContent`, `useEditor`, and `@tiptap/pm`; `Link`/`Underline` were imported separately in the category drawer and kanban editor.
- Stored document format is **HTML only**. No `getJSON()`/JSON persistence path exists in application source. The report layout row inspected in the testing database currently has `headerText`/`footerText` = `NULL`; no rich-text document was available there for a save/reopen round-trip.

Migration performed (root application code only; the copies under `New folder/...` were not touched):

- Pinned all retained `@tiptap/*` packages to exact `3.35.0`: `extension-image`, `extension-placeholder`, `extension-text-align`, `pm`, `starter-kit`, `vue-3`. Moved `extension-placeholder` into `dependencies`.
- Removed unused Tiptap packages: highlight, table, character-count, subscript, superscript, and underline.
- Kept standalone `Placeholder`, `TextAlign` and `Image`.
- Relied on StarterKit 3 for `Link`, `Underline`, `ListKeymap` and `UndoRedo` (replaces v2 `History`).
- Configured `StarterKit.configure({ link: { openOnClick: false } })` in `ECommerceAddCategoryDrawer.vue` and kept `setLink`/`unsetLink` commands.
- Updated two `setContent` watchers to `setContent(props.modelValue, { emitUpdate: false })` to prevent v2-style update loops.
- Removed the obsolete `@tiptap/core: ^2` override; set `prosemirror-view` override to `1.42.6`, preserving GHSA-c8x8-7fp4-3x9w mitigation while satisfying `@tiptap/pm@3.35.0`.
- Consulted the official Tiptap v2→v3 migration guide and v3 extension docs via Context7 before editing.

Files changed: `package.json`, `package-lock.json`, `resources/js/@core/components/TiptapEditor.vue`, `resources/js/@core/components/ProductDescriptionEditor.vue`, `resources/js/views/apps/ecommerce/ECommerceAddCategoryDrawer.vue`, `resources/js/views/apps/kanban/KanbanBoardEditDrawer.vue`, `resources/js/views/demos/forms/form-elements/editor/DemoEditorCustomEditor.vue`, `resources/js/views/demos/forms/form-elements/editor/demoCodeEditor.js`.

Verification:

- `npm ls @tiptap/core @tiptap/pm prosemirror-view --all`: all Tiptap packages `3.35.0`, `@tiptap/extensions@3.35.0`, `prosemirror-view@1.42.6`, no duplicate Tiptap 2.x.
- Post-migration audit: **0 critical, 0 high, 0 low, 11 moderate**; `npm audit --omit=dev`: **0 vulnerabilities**.
- Clean `npm ci --ignore-scripts --no-audit --no-fund` and `npm run build` succeeded.
- Scoped lint reported only the same 2 pre-existing findings (`useApi.js:130`, `AIMessage.vue:217`).
- Browser checks on `/myapp/forms/editors` and `/apps/ecommerce/product/category-list` confirmed: HTML compatibility (`h2`, `em`, `strong`, `ul`, `pre/code`, `blockquote`, `br`), typing, bold, underline, italic/strike toolbar rendering, bullet list, ordered-list toolbar rendering, link autolink and `setLink`, `openOnClick: false` (clicking a link did not navigate), image insertion, HTML paste, undo/redo, and no new console errors.
- Limitation: create/save→reopen persistence was not exercised end-to-end because the testing DB has no stored rich-text HTML and the browser harness uses a fetch override for authentication rather than a real backend session. The save path itself is unchanged except for `emitUpdate: false`, and the code path was reviewed.

### Independent build-plugin upgrades

Each plugin was upgraded and verified independently; no blanket `npm audit fix --force`, arbitrary override, or advisory suppression was used.

| Package | Before | After | Audit after step | Notes |
|---|---|---|---|---|
| `unplugin-auto-import` | overridden to an earlier release | `21.1.0` | 10 moderate, prod 0 | Clean `npm ci` and build passed. `auto-imports.d.ts` still contains Vue, Vue Router, VueUse, Pinia, i18n and custom composables including `usePwa`, `useApi`, `initPwa`, `pwaState`, `triggerPwaAction`, `useRoute`, `useRouter`, `defineStore`, `useI18n`. |
| `unplugin-vue-components` | `0.27.5` | `32.1.0` | 9 moderate, prod 0 | Clean `npm ci` and build passed. `components.d.ts` still resolves `VueApexCharts`, `TiptapEditor` and `ProductDescriptionEditor`; browser checks rendered both Tiptap editors and ApexCharts without console errors. |
| `vite-plugin-pwa` | `^1.3.0` | `2.0.0` | 9 moderate, prod 0 | Clean `npm ci` and build passed. Workbox 7.4.1 output changed only in the unregistered `/assets/pwa-sw.js`; the registered hand-rolled root worker is unchanged. |

PWA-specific verification after `vite-plugin-pwa@2.0.0`:

- Build output: `PWA v2.0.0`, `mode generateSW`, 1147 precache entries, generated `public/assets/pwa-sw.js` and `public/assets/workbox-6829fd8d.js`. The generated Workbox worker is **not registered** by the app, as before.
- `copy-pwa-sw-to-root` still writes root `/pwa-sw.js` and `/sw.js` with the production offline worker `v2.1.0`; no stub was written in production mode.
- HTTP checks: `/pwa-sw.js`, `/sw.js`, `/assets/pwa-sw.js`, `/manifest.webmanifest`, `/offline.html`, `/icons/pwa-192x192.png` all returned 200; manifest MIME type is `application/manifest+json; charset=UTF-8`.
- `navigator.serviceWorker.getRegistration('/')` reports active `https://cimhlocal.test/pwa-sw.js` at scope `/`; the page is controlled.
- Update prompt: changing the root worker and calling `registration.update()` produced the in-app snackbar **“New version available. Reload to update.”**; clicking **Update** triggered a reload. The worker file was restored afterwards and a final update check confirmed the test marker was gone.
- Offline behavior: with `networkConditions: Offline`, a cached navigation still served the cached HTML, but the registered root worker never precaches hashed JS/CSS, so a cold offline reload cannot fully render the SPA. This is pre-existing behavior of the unchanged hand-rolled worker, not a regression from the plugin upgrade. Cached navigation fallback and API pass-through remain as before. No console errors were observed online or during the update flow.

### Final NPM verification

- Final direct/build-tool versions: `unplugin-auto-import@21.1.0`, `unplugin-vue-components@32.1.0`, `vite-plugin-pwa@2.0.0`, Vite `7.3.8`, Vue `3.5.46`, Vuetify `3.10.8`, Tiptap `3.35.0`, `prosemirror-view@1.42.6`, `xlsx@0.20.3`.
- `package.json` and `package-lock.json` root entries were checked after every step; installed versions match the lock.
- Clean `npm ci --ignore-scripts --no-audit --no-fund` succeeded after each independent upgrade.
- `npm run build` succeeded after each independent upgrade.
- Audit progression: baseline 74 → 45 after baseline remediation → 11 after Tiptap 3 → 10 after auto-import → 9 after Vue components → 9 after PWA. Final `npm audit`: **0 critical, 0 high, 0 low, 9 moderate**. Final `npm audit --omit=dev`: **0 vulnerabilities**.
- The only remaining npm warnings during install are a pre-existing `stylelint-scss@6.14.0` peer warning for `stylelint@16.8.0` and upstream deprecation notices; no new ERESOLVE failure was introduced.
- `npm run lint` was not used because the project script runs `eslint . --fix` over generated `public/assets` and service-worker files. Read-only scoped lint was run instead: `npx eslint resources/js -c .eslintrc.cjs --ext ".ts,.js,.cjs,.vue,.tsx,.jsx"`. It reports only 2 pre-existing findings: `useApi.js:130 sonarjs/no-collapsible-if` and `AIMessage.vue:217 vue/no-v-html`.

### Temporary exceptions

These are dev-only, build-time advisories left open deliberately. They are not present in `npm audit --omit=dev` and are not shipped to browsers.

| Advisory | Package | Exposure | Justification | Mitigation | Deadline |
|---|---|---|---|---|---|
| `GHSA-3g3m-2fjr-6pw4` (moderate) | `glob` (via `workbox-build` → `vite-plugin-pwa`) | Build-time only; runs during `vite build` on local project files. | `workbox-build@7.4.1` is still the required peer/dependency of `vite-plugin-pwa@2.0.0`; npm's suggested “fix” is a semantic-major downgrade to `1.1.0`, which would undo the requested independent upgrade and does not fix upstream. No untrusted glob patterns are accepted from users. | Keep PWA plugin dev-only; do not run builds on untrusted inputs; pin exact plugin version; monitor upstream `workbox-build`/`glob` releases. | Reassess on the next upstream patched release, or by **2026-12-27**, whichever comes first. |
| `GHSA-g3hv-75wg-m249` (moderate) | `minimatch` (via `workbox-build`, `@typescript-eslint/*`) | Build/lint-time only; not in production bundle. | Same upstream constraint. `@typescript-eslint` packages are lint tooling pinned by the existing `@antfu/eslint-config@0.43.1`; upgrading them would require an unrelated ESLint/flat-config migration. | Production audit stays at 0; no user-controlled glob input; keep scoped `minimatch` overrides already applied where compatible; monitor upstream. | Reassess on the next upstream patched release, or by **2026-12-27**, whichever comes first. |

### Phase A gate verdict

- Critical/high advisories: **0** in both Composer and NPM audits.
- Production NPM advisories: **0** (`npm audit --omit=dev`).
- Composer advisories: **0** (full and `--no-dev`).
- Remaining NPM advisories: **9 moderate, dev-only**, covered by the explicit exceptions above.
- All requested independent upgrades and the dedicated Tiptap 3 migration were completed; no unrelated refactoring, framework upgrade, schema/production-data change, commit, or push was made.
- Phase A is ready for the user's security-gate review. Phase B must remain on hold until that review and the separate Discord-storage/Chatify architecture decision are both reviewed.

## Phase B — Chatify installation

Status: **not started**. Blocked until Phase A security gate and the separate Discord-storage/Chatify architecture decision are reviewed.

## Phase C — Messenger infrastructure

Status: **not started**. Blocked until Phase A security gate and the separate Discord-storage/Chatify architecture decision are reviewed.
