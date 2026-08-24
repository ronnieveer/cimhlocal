# Third-Party Licenses - Localized Assets

Created  : 2026-08-20
Task     : Asset localization (branch feature/localizeeveryrss)
Scope    : Binary/derived files downloaded from external sources into this repo.

=====================================================================
1. Public Sans (fonts) - OFL-1.1
=====================================================================
- Library    : Public Sans (font family)
- Version    : v21
- Files      : resources/fonts/vendor/public-sans/*.woff2 (6 files)
- License    : SIL Open Font License 1.1 (OFL-1.1)
- Source     : https://fonts.google.com/specimen/Public+Sans
               (Google Fonts project, github.com/google/fonts)
- Terms      : OFL-1.1 permits free use, redistribution, embedding,
               modification, and sub-licensing, provided the font is not
               sold by itself, reserved font names are respected, and
               a copy of the license accompanies the font.
- Attribution: "Public Sans - Licensed under SIL Open Font License 1.1"
- Note       : Files are the EXACT binaries Google serves (byte-for-byte,
               verified by sha256 - see docs/vendor-assets-manifest.json).
               The @font-face CSS was transcribed verbatim from the CSS
               Google Fonts serves (resources/css/vendor/public-sans/
               _public-sans.scss).

Full license text:
    https://openfontlicense.org/ (OFL-1.1)

=====================================================================
2. Plyr demo video ('View From A Blue Moon' trailer) - MANUAL REVIEW
=====================================================================
- Library    : Plyr demo content (film trailer footage)
- Version    : unknown (unversioned demo asset)
- File       : public/videos/view-from-a-blue-moon-trailer-576p.mp4
- License    : **REQUIRES MANUAL LICENSE REVIEW**
- Source     : https://cdn.plyr.io/static/demo/View_From_A_Blue_Moon_Trailer-576p.mp4
- Status     : Downloaded locally at user's explicit request (2026-08-20).
- Risk       : The trailer is copyrighted film footage (Sun Films / Neal
               Casal) that plyr.io hosts solely as demo content. Local
               redistribution permission is NOT documented anywhere in
               the plyr repository or site.
- Action     : BEFORE shipping/production use, obtain written permission
               or replace the file with licensed content. Development/demo
               use at user's discretion.
- Note       : Byte-for-byte copy of the CDN file (sha256 verified, see
               docs/vendor-assets-manifest.json).

=====================================================================
3. Retained npm packages (no license changes)
=====================================================================
No npm dependency was added or changed by this task. The webfontloader
package (1.6.28, MIT) remains installed but is no longer executed.
mapbox-gl (3.5.2) remains an npm dependency (runtime tiles are a service,
see docs/external-assets-inventory.md sec.3).