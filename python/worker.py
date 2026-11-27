#!/usr/bin/env python3
"""Specialist document worker for Laravel (DEFAULT OFF; enabled via AI_PYTHON_ENABLED).

Reads one stored file and prints a single JSON object on stdout:

    {"content": "...", "note": null or "..."}

It is invoked only by Laravel's PythonDocumentWorker with fixed positional
arguments (--input=..., --name=...) - never with free-form shell input.

The worker is intentionally minimal and replaceable:
  - PDF text layer   -> PyMuPDF (approved library)
  - Scanned PDF OCR  -> OCRmyPDF/pdf2image optional (NOT enabled by default)
  - Everything else  -> dry run: returns empty content so Laravel falls back
                        to the PHP AiFileReader.

Isolated environment (.venv) and pinned dependencies live in this folder
(pyproject.toml / requirements.txt). Nothing is installed globally.
"""

import argparse
import json
import sys


def extract_pdf_text(path: str) -> str:
    try:
        import fitz  # PyMuPDF
    except ImportError:
        return ""

    text: list[str] = []
    try:
        with fitz.open(path) as document:
            for page in document:
                page_text = page.get_text("text")
                if page_text:
                    text.append(page_text)
    except Exception:
        return ""

    return "\n".join(text).strip()


def main() -> int:
    parser = argparse.ArgumentParser(description="Specialist document worker")
    parser.add_argument("--input", required=True, help="Absolute path of the stored file")
    parser.add_argument("--name", required=True, help="Original filename")
    args = parser.parse_args()

    extension = (args.name.rsplit(".", 1)[-1] if "." in args.name else "").lower()

    content = ""
    note = None

    if extension == "pdf":
        content = extract_pdf_text(args.input)
        if not content:
            note = "scanned or image-only PDF (enable the Python OCR feature to read it)"

    print(json.dumps({"content": content, "note": note}, ensure_ascii=False))
    return 0


if __name__ == "__main__":
    sys.exit(main())