# External Assets Inventory - CIMH (myapp)

Created  : 2026-08-20
Branch   : feature/localizeeveryrss
Baseline : commit `7b148c6` (pre-migration Git checkpoint)
Scope    : READ-ONLY scan. NO application files were modified to produce this inventory.
Method   : source grep (resources/, config/, routes/, database/, vendor views, .env.example)
           + live browser network scan (headless Edge/CDP, https://cimh.test/myapp/)
           + Google Fonts CSS API capture (exact @font-face set served today)

Per the localization spec (localization-prompt.txt):
- This inventory must be APPROVED before any application file is modified.
- Project rule: work on /myapp ONLY - the /build twin pages are NOT to be changed.
  (When a shared file must change, /build behavior is verified and flagged first.)

=====================================================================
SUMMARY
=====================================================================
TOTAL external runtime assets found        : 2 (1 font + 1 demo video)
TOTAL legitimate external runtime services : 2 (Mapbox tiles API + Laravel /up health page)
TOTAL non-asset URLs (hyperlinks)          : many (documented, NOT touched)
TOTAL external frontend assets to localize : 1 (Public Sans font, all 6 woff2 files)

=====================================================================
1. PUBLIC SANS FONT  (TO LOCALIZE)
=====================================================================
| Field          | Value                                                      |
|----------------|------------------------------------------------------------|
| Asset          | Public Sans font family (webfontloader-loaded)            |
| Type           | font (woff2) + font CSS (@font-face)                      |
| Version        | v21 (from gstatic URL: /publicsans/v21/...)              |
| Source domain  | fonts.googleapis.com (CSS) / fonts.gstatic.com (woff2)    |
| Original CSS   | https://fonts.googleapis.com/css2?family=Public+Sans:ital,wght@0,300;0,400;0,500;0,600;0,700;1,300;1,400;1,500;1,600;1,700&display=swap |
| Used in        | resources/js/plugins/webfontloader.js (loadFonts) -      |
|                | auto-loaded by registerPlugins on every app start        |
| References     | 1 code ref (+ font-family name "Public Sans" used across |
|                | SCSS variables and ApexCharts config - name unchanged)  |
| Loading        | webfontloader@1.6.28 npm package, dynamic import,        |
|                | injects <link> to Google Fonts at runtime                |
| Criticality    | HIGH - app's primary UI font                            |
| Scope          | GLOBAL (app start)                                      |
| Conditional    | No (always loads)                                       |
| npm package    | webfontloader@1.6.28 (loader - retained);               |
|                | @fontsource/public-sans exists but NOT used (avoids new |
|                | dependency + keeps exact v21 static files)              |
| License        | OFL-1.1 (SIL Open Font License) - Public Sans is        |
|                | Google's open-source font, redistribution permitted     |
| License source | https://fonts.google.com/specimen/Public+Sans (OFL-1.1) |
| SRI            | None present                                            |
| Safe to local. | YES                                                      |
| Strategy       | Download the 6 exact woff2 files Google serves (v21,    |
|                | 2 styles x 3 subsets) into resources/fonts/vendor/      |
|                | public-sans/; mirror the EXACT @font-face declarations  |
|                | (same unicode-range / weight range / display:swap) in   |
|                | resources/css/vendor/public-sans/; import via Vite from |
|                | webfontloader.js plugin (preserves load scope + timing);|
|                | drop the webfontloader google.load() call; the          |
|                | webfontloader package stays installed (unused)          |
| Dependencies   | None                                                    |

Exact files served by Google today (weight range 300-700 per style/subset,
same file reused for weights 300,400,500,600,700):
  normal / latin       https://fonts.gstatic.com/s/publicsans/v21/ijwRs572Xtc6ZYQws9YVwnNGfJ4.woff2
  normal / latin-ext   https://fonts.gstatic.com/s/publicsans/v21/ijwRs572Xtc6ZYQws9YVwnNIfJ7Cww.woff2
  normal / vietnamese  https://fonts.gstatic.com/s/publicsans/v21/ijwRs572Xtc6ZYQws9YVwnNJfJ7Cww.woff2
  italic / latin       https://fonts.gstatic.com/s/publicsans/v21/ijwTs572Xtc6ZYQws9YVwnNDTJzaxw.woff2
  italic / latin-ext   https://fonts.gstatic.com/s/publicsans/v21/ijwTs572Xtc6ZYQws9YVwnNDTJLax9k0.woff2
  italic / vietnamese  https://fonts.gstatic.com/s/publicsans/v21/ijwTs572Xtc6ZYQws9YVwnNDTJPax9k0.woff2

=====================================================================
2. DEMO VIDEO (REQUIRES MANUAL REVIEW - awaiting user decision)
=====================================================================
| Field          | Value                                                      |
|----------------|------------------------------------------------------------|
| Asset          | "View From A Blue Moon" trailer demo video                |
| Type           | mp4 (video) - 47,900,386 bytes (~45.7 MB)                |
| Version        | UNKNOWN (plyr demo content, not versioned)               |
| Source domain  | cdn.plyr.io                                              |
| Original URL   | https://cdn.plyr.io/static/demo/View_From_A_Blue_Moon_Trailer-576p.mp4 |
| Used in        | resources/js/pages/apps/academy/course-details.vue:59    |
|                | resources/js/pages/apps/academy/my-course.vue:167,197   |
|                | (myapp) PLUS the /build twin pages-build/... (NOT to be |
|                | changed per project rule)                                |
| References     | 3 (myapp) + 3 (/build twins - out of scope)              |
| Loading        | Plain <video src> tag (no player library)               |
| Criticality    | LOW - demo content on Academy pages only                |
| Scope          | PAGE (Academy course pages)                             |
| Conditional    | No                                                     |
| npm package    | None (no plyr player installed)                         |
| License        | REQUIRES MANUAL LICENSE REVIEW - trailer is copyrighted |
|                | film footage supplied by plyr for demo purposes; local  |
|                | redistribution permission unclear                       |
| Safe to local. | UNKNOWN - pending review/decision                        |
| Strategy       | OPTION A: keep external (document as legitimate demo     |
|                | content). OPTION B: download locally (~46 MB, adds a big |
|                | binary to the repo). RECOMMENDED: OPTION A.             |
| Dependencies   | None                                                    |

=====================================================================
3. LEGITIMATE EXTERNAL RUNTIME SERVICES (NOT localizable assets)
=====================================================================
| # | Asset                    | Detail                                                        |
|---|--------------------------|---------------------------------------------------------------|
| 1 | Mapbox tiles/styles API  | mapbox-gl@3.5.2 (npm, bundled locally - no CDN script). At   |
|   |                          | runtime the map fetches tiles/style from api.mapbox.com      |
|   |                          | (style "mapbox://styles/mapbox/light-v9") using              |
|   |                          | VITE_MAPBOX_ACCESS_TOKEN. Used in pages/apps/logistics/      |
|   |                          | fleet.vue. Class: F - legitimate external service (map       |
|   |                          | tiles cannot be self-hosted without a tile server).          |
| 2 | Laravel /up health page  | vendor/laravel/framework/.../health-up.blade.php references   |
|   |                          | fonts.bunny.net (Figtree) + cdn.jsdelivr.net                 |
|   |                          | (@tailwindcss/browser@4). VENDOR file - not modified per     |
|   |                          | rules. Only affects the /up health page, not myapp.          |
|   |                          | Localizing would require overriding the vendor view -        |
|   |                          | documented as exception unless user requests otherwise.      |

=====================================================================
4. NON-ASSET URLs (hyperlinks / user content - NOT touched)
=====================================================================
- https://1.envato.market/vuexy_admin (BuyNow.vue, front-page-navbar) - hyperlink
- https://tablericons.com/ (pages/icons.vue) - hyperlink
- https://vuetifyjs.com/ (demo code blocks) - hyperlink
- https://twitter.com/abc, facebook.com/abc, linkedin.com/abc, plus.google.com/abc
  (form wizard demo icons/placeholders) - placeholder user URLs
- https://www.youtube.com/channel/... (front-page-footer social) - hyperlink
- https://pixinvent.com/ (front-page-footer) - hyperlink
- https://themeforest.net/licenses/standard (Footer) - hyperlink
- Documentation/comment URLs (github.com, css-tricks.com, mswjs.io, casl.js.org,
  developer.mozilla.org, getcomposer.org, registry.npmjs.org in package-lock) - non-runtime

=====================================================================
5. VERIFIED-CLEAN AREAS (no external assets)
=====================================================================
- Blade templates (application.blade.php): no CDN <script>/<link> - all assets
  via Laravel Vite (@vite directive). Only <link rel=manifest> (local) + PWA metas.
- SCSS/CSS: no @import url(http), no external url(), no external @font-face.
- public/: no external refs; .htaccess = standard Laravel (no CSP headers).
- CSP: NO CSP middleware/config present (bootstrap/app.php has empty withMiddleware).
  Nothing to change; no CDN whitelists to remove.
- PWA: manifest icons local (/icons/*), workbox precaches only /build/assets,
  /offline.html, /icons/* - all local. navigateFallbackDenylist excludes /api/,
  /storage/, mockServiceWorker. No external refs in SW config.
- fake-api demo data: images use local BASE_URL paths (images/avatars/*.png).
- No SRI/integrity=, no import maps, no Web/Shared Workers, no WASM.
- npm packages used by the app (apexcharts, fullcalendar, mapbox-gl, vuetify,
  vue3-apexcharts, msw, webfontloader, etc.) are bundled locally by Vite.
- "New folder/" (3822 tracked files) = original Vuexy template archive, NOT part
  of the running app - excluded from scan scope.

=====================================================================
6. STATUS UPDATE (2026-08-20 - after approval + implementation)
=====================================================================
- Public Sans (item 1): LOCALIZED. 6 woff2 in resources/fonts/vendor/
  public-sans/ (sha256-verified), @font-face mirror in
  resources/css/vendor/public-sans/_public-sans.scss, webfontloader.js
  now imports it via Vite. Verified live: /myapp and /build produce ZERO
  external requests; fonts served from /build/assets/*.woff2 (200).
- Demo video (item 2): DOWNLOADED LOCALLY (user decision).
  public/videos/view-from-a-blue-moon-trailer-576p.mp4 (49,900,386 B,
  byte-identical to CDN, sha256-verified). myapp academy pages
  (course-details.vue, my-course.vue x2) now use /videos/... Verified:
  HTTP 200, video/mp4. STATUS: REQUIRES MANUAL LICENSE REVIEW (see
  docs/third-party-licenses.md sec.2).
- /build twin pages (pages-build/) were NOT changed (project rule) -
  their chunks still reference cdn.plyr.io. Flagged for the record.
- Mapbox (item 3) + /up health page (item 4): unchanged (documented
  exceptions).
- Provenance: docs/vendor-assets-manifest.json (sha256),
  docs/third-party-licenses.md, scripts/verify-vendor-assets.py (ALL OK),
  docs/external-assets-migration-report.md.
- Pre-existing (NOT introduced by this task): broken css ref
  resources/assets/images/front-pages/icons/section-title-icon.png
  (file does not exist; left unchanged).

=====================================================================
7. PROPOSED PLAN (as approved)
=====================================================================
1. Download the 6 Public Sans v21 woff2 files (exact Google files) into
   resources/fonts/vendor/public-sans/ (binary, no edits).
2. Add resources/css/vendor/public-sans/_public-sans.scss mirroring the exact
   @font-face declarations Google serves (family "Public Sans", weight range
   300 700, italic, 3 subsets with unicode-range, font-display: swap).
3. Modify resources/js/plugins/webfontloader.js: import the SCSS (Vite bundles +
   hashes the fonts) and remove the webfontloader.load({google...}) call so no
   fonts.googleapis.com / fonts.gstatic.com request is made. Keep the npm
   package webfontloader@1.6.28 installed (unused) - no dependency changes.
4. Provenance: manifest docs/vendor-assets-manifest.json + sha256 for the 6
   files, docs/third-party-licenses.md (OFL-1.1), scripts/verify-vendor-assets.py.
5. Rebuild (npm run build), verify /myapp renders + Network shows ZERO
   third-party asset requests; verify /build pages unchanged (shared bundle:
   /build gets the same localized font - behavior identical).
6. Demo video (item 2) + Mapbox (item 3) + /up health page: as documented -
   awaiting decision on the video only.