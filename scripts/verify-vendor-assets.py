#!/usr/bin/env python3
# ============================================================================
# FILE    : verify-vendor-assets.py
# PURPOSE : Verify all localized vendor assets against docs/vendor-assets-
#           manifest.json (existence + sha256). Exit code 0 = all OK,
#           1 = missing/modified/corrupt, 2 = manifest missing/unreadable.
# ORIGIN  : Asset localization task (branch feature/localizeeveryrss)
# VERSION : 1.0.0
# CREATED : 2026-08-20
# UPDATED : 2026-08-20
# USAGE   : python scripts/verify-vendor-assets.py [--json]
# ============================================================================
import argparse
import hashlib
import json
import sys
from pathlib import Path

ROOT = Path(__file__).resolve().parent.parent
MANIFEST = ROOT / "docs" / "vendor-assets-manifest.json"


def sha256(path: Path) -> str:
    h = hashlib.sha256()
    with path.open("rb") as fh:
        for chunk in iter(lambda: fh.read(1024 * 1024), b""):
            h.update(chunk)
    return h.hexdigest()


def main() -> int:
    parser = argparse.ArgumentParser(description="Verify localized vendor assets.")
    parser.add_argument("--json", action="store_true", help="emit JSON report")
    args = parser.parse_args()

    if not MANIFEST.is_file():
        print(f"ERROR: manifest not found: {MANIFEST}", file=sys.stderr)
        return 2

    try:
        manifest = json.loads(MANIFEST.read_text(encoding="utf-8"))
    except json.JSONDecodeError as exc:
        print(f"ERROR: manifest is not valid JSON: {exc}", file=sys.stderr)
        return 2

    results = []
    failed = False
    for asset in manifest["assets"]:
        rel = asset["local_path"]
        path = ROOT / rel
        status = "ok"
        detail = ""
        if not path.is_file():
            status, detail = "missing", "file does not exist"
            failed = True
        else:
            actual = sha256(path)
            if actual != asset["sha256"]:
                status, detail = "modified", f"sha256 mismatch: expected {asset['sha256']}, got {actual}"
                failed = True
            else:
                detail = f"{path.stat().st_size} bytes"
        results.append(
            {
                "library": asset["library"],
                "path": rel,
                "status": status,
                "detail": detail,
            }
        )

    if args.json:
        print(json.dumps({"ok": not failed, "assets": results}, indent=2))
    else:
        for r in results:
            print(f"[{r['status'].upper():7}] {r['library']} :: {r['path']} ({r['detail']})")
        print("VERIFY: " + ("ALL OK" if not failed else "FAILURES FOUND"))

    return 0 if not failed else 1


if __name__ == "__main__":
    sys.exit(main())