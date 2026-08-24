// ============================================================================
// FILE    : webfontloader.js (app plugin)
// PURPOSE : Loads the app font (Public Sans). The font is now SELF-HOSTED:
//           the SCSS below (resources/css/vendor/public-sans/) declares the
//           exact @font-face set Google Fonts used to serve and Vite bundles
//           the woff2 files with hashed URLs - no fonts.googleapis.com /
//           fonts.gstatic.com requests are made anymore. The webfontloader
//           npm package (1.6.28) is retained in package.json but is no longer
//           called (previously it injected a Google Fonts <link> at runtime).
// ORIGIN  : App source (auto-loaded by registerPlugins via import.meta.glob,
//           same load scope as before: every app start).
// ORIGINAL : Template file (no prior version header; pre-change state
//           recoverable from git, commit 7b148c6). Original behavior:
//           loaded Public Sans from Google Fonts at runtime -
//           https://fonts.googleapis.com/css2?family=Public+Sans:ital,wght@0,300;0,400;0,500;0,600;0,700;1,300;1,400;1,500;1,600;1,700&display=swap
//           via the webfontloader@1.6.28 npm package.
// VERSION : 2.0.0
// CREATED : 2026-08-20
// UPDATED : 2026-08-20
// ============================================================================
import '../../css/vendor/public-sans/_public-sans.scss'

export default function () {}