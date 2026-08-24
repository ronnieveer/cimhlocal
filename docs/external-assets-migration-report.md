# External Assets Migration Report

Created            : 2026-08-20
Branch             : feature/localizeeveryrss
Pre-migration HEAD : `7b148c6` (checkpoint commit, clean tree)
Post-migration     : this report's commit
Approval           : Explicit user approval obtained 2026-08-20 before any
                     application file was modified (spec sec.6).

=====================================================================
SUMMARY
=====================================================================
2 external runtime assets were localized; 0 remain for the /myapp app.
- Public Sans v21 font (6 woff2 files)  -> self-hosted via Vite bundle
- Plyr demo trailer mp4 (49,900,386 B)  -> self-hosted in /public/videos
Legitimate services documented (not localizable): Mapbox tiles API,
Laravel /up vendor health page.
Outside scope by user rule: /build twin pages (pages-build/) keep their
original references; shared build bundle = same behavior both bases.

=====================================================================
FILES CHANGED / ADDED
=====================================================================
ADDED
- resources/fonts/vendor/public-sans/publicsans-v21-{normal,italic}-{latin,latin-ext,vietnamese}.woff2
  (6 files; EXACT Google binaries; no headers on binaries per spec sec.13.1)
- resources/css/vendor/public-sans/_public-sans.scss
  (exact @font-face mirror of Google Fonts CSS - 30 blocks, 6 files;
  CIMH Vendor Asset header, DO NOT EDIT)
- public/videos/view-from-a-blue-moon-trailer-576p.mp4
  (byte-identical copy of cdn.plyr.io file; REQUIRES MANUAL LICENSE
  REVIEW for production use)
- docs/vendor-assets-manifest.json      (sha256 + provenance for all 7)
- docs/third-party-licenses.md          (OFL-1.1 + video review flag)
- docs/external-assets-inventory.md     (scan + status)
- docs/external-assets-migration-report.md (this file)
- scripts/verify-vendor-assets.py       (integrity check; exit 0 = OK)

MODIFIED (myapp only)
- resources/js/plugins/webfontloader.js (v2.0.0)
    - removed webfontloader.load({google...}) runtime Google Fonts <link>
    - imports the local _public-sans.scss instead (Vite bundles + hashes)
    - webfontloader@1.6.28 npm package retained (unused) - no deps change
- resources/js/pages/apps/academy/course-details.vue (line 59)
    src: cdn.plyr.io ... -> /videos/view-from-a-blue-moon-trailer-576p.mp4
- resources/js/pages/apps/academy/my-course.vue (lines 167, 197)
    same replacement (2 occurrences)

NOT CHANGED (flagged by design)
- resources/js/pages-build/apps/academy/*.vue  (/build twins - CDN video
  refs remain; user rule: never touch /build resources)
- vendor/laravel/framework/.../health-up.blade.php (vendor view)
- mapbox-gl usage (legitimate external service)
- package.json / package-lock.json      (no dependency changes)
- vite.config.js / public/.htaccess     (no changes needed)

=====================================================================
IMPLEMENTATION NOTES
=====================================================================
1. Font files downloaded with exact URLs Google serves today
   (fonts.gstatic.com/s/publicsans/v21/..., family=Public+Sans,
   weights 300-700 both styles). Version v21 recorded from URL.
2. Google's served @font-face CSS captured verbatim (Chrome UA) and
   transcribed; ONLY the font URLs were rewritten to local relative
   paths (../../../fonts/vendor/public-sans/...). All 30 blocks kept:
   same family name, unicode-range per subset, font-display: swap.
3. Vite dev vs build: relative url() in CSS is resolved against the
   css file dir; the partial sits at resources/css/vendor/public-sans/
   so the fonts need THREE ../ levels (../../../fonts/...). The initial
   version (../../fonts/...) left the url unresolved at build time -
   reproduced in an isolated vite 7.1.12 repro, corrected, verified.
   Result: fonts emitted as /build/assets/publicsans-v21-*-<hash>.woff2
   and referenced with absolute /build/... urls in the bundled CSS.
4. webfontloader.js keeps its auto-load scope (registerPlugins eager
   glob) so the font still loads on every app start, exactly as before,
   but from first-party origin only.

=====================================================================
VERIFICATION (2026-08-20, headless Edge + CDP, https://cimh.test)
=====================================================================
| Check                                  | Result                              |
|----------------------------------------|-------------------------------------|
| /myapp/login network                   | 0 external asset requests           |
| /myapp/dashboards/analytics network    | 0 external asset requests           |
| /build/login network (shared bundle)   | 0 external asset requests           |
| fonts.googleapis.com / gstatic.com     | NONE requested on any page          |
| cdn.plyr.io / jsdelivr / unpkg / bunny | NONE requested on any page          |
| Local font request                     | /build/assets/publicsans-...woff2 200|
| Font @font-face in built CSS           | main-*.css, 30 blocks, local urls   |
| myapp academy video refs               | /videos/view-from-a-blue-moon-...   |
| /build academy video refs              | cdn.plyr.io (UNCHANGED - flagged)   |
| Video HTTP HEAD                        | 200, video/mp4, 49,900,386 B        |
| Login flow (fake-api)                  | page renders, admin demo creds ok   |
| scripts/verify-vendor-assets.py        | ALL OK (7/7 sha256 match)           |

ROLLBACK
- Font: revert webfontloader.js to the git pre-migration version and
  delete resources/fonts/vendor/public-sans/ + resources/css/vendor/
  public-sans/ + docs/vendor-assets-manifest.json.
- Video: revert the 2 academy vue files; delete public/videos/.
- No schema/config/dependency changes -> nothing else to undo.