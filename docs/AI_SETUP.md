# AI Setup

Guide for the local AI + RAG assistant. Work in progress - steps marked `[PENDING]` are not installed yet.

## 1. Current requirements

- Windows + Laravel Herd.
- PHP 8.4+, MySQL, Laravel 13.
- Queues: `QUEUE_CONNECTION=database` (already configured; worker: `php artisan queue:listen`).

## 2. Environment variables

Add to `.env` and `config/ai.php` (server-side only, never in the browser):

```env
# Provider switch: legacy (offline intent engine) | local (Ollama LLM)
AI_PROVIDER=legacy

# Local LLM (Ollama)
AI_LLM_MODEL=qwen3:1.7b
AI_EMBEDDING_MODEL=embeddinggemma
AI_LOCAL_API_STYLE=ollama        # ollama = native /api/chat (honours num_gpu at load) | openai = /v1/chat/completions
AI_LOCAL_NUM_GPU=0               # 0 = force CPU (this GPU's CUDA/PTX cannot run the models)
AI_LOCAL_KEEP_ALIVE=30m          # keep model loaded between requests
AI_LOCAL_TIMEOUT_SECONDS=300     # generous: a cold CPU model load can take ~3 minutes

# Qdrant
QDRANT_URL=http://127.0.0.1:6333
QDRANT_COLLECTION=application_knowledge

# RAG retrieval (keep off until Qdrant + embeddings are installed)
AI_RAG_ENABLED=false
AI_RAG_MAX_CONTEXT_CHARS=8000

# Python (optional specialist worker, disabled by default)
AI_PYTHON_ENABLED=false
AI_PYTHON_BIN=python
AI_PYTHON_TIMEOUT_SECONDS=60
```

`AI_RAG_ENABLED=false` (default) means the local provider sends no retrieved knowledge
(covered by tests). Turn it on only once Qdrant + embeddings (STEP 8) are actually installed.

Provide the same keys in `.env.example` (without secrets).

## 3. Ollama (INSTALLED - STEP 6 done)

Version: **0.33.3**, daemon on `http://127.0.0.1:11434`, exe at
`C:\Users\HP\AppData\Local\Programs\Ollama\ollama.exe` (added to the user PATH).

Models pulled (2026-09-07, replaced 2026-09-08):

```bash
ollama pull qwen3:1.7b     # qwen3 1.7B Q4_K_M (~1.4 GB) - chat (4B removed: too slow on CPU)
ollama pull embeddinggemma # gemma3 300M, 768-dim embeddings (~620 MB)
```

Verify: `ollama list`, `curl http://127.0.0.1:11434/api/tags`.
`embeddinggemma` embedding_length = **768** (the Qdrant collection dimension).

### Local model request style (`AI_LOCAL_API_STYLE`)

Default is `ollama` on this machine. The OpenAI-compatible
`/v1/chat/completions` endpoint ignores `options.num_gpu` at model load, so on
GPUs the model cannot run (older Maxwell) llama-server crashes even with
`num_gpu: 0`:

```text
CUDA error: the provided PTX was compiled with an unsupported toolchain
llama-server ... exit code 0xc0000409 (stack buffer overrun)
```

Ollama's native `/api/chat` honours `options.num_gpu` when *loading* the model,
so `AI_LOCAL_API_STYLE=ollama` loads fully on CPU and is stable. Anyone with a
CUDA-compatible GPU can instead keep `openai` (also LM Studio).

## 4. Qdrant (INSTALLED - STEP 7 done)

Version: **1.19.1**, native Windows binary (no Docker), API on `http://127.0.0.1:6333`.

- Binary: `storage/app/ai/qdrant/bin-exe/qdrant.exe`
- Config: `storage/app/ai/qdrant/qdrant.yaml` (storage path, ports)
- Data: `storage/app/ai/qdrant/data` (gitignored - `/storage/app/ai`)
- Logs: `storage/app/ai/qdrant/qdrant.log` / `qdrant.err.log`
- Running PID: `storage/app/ai/qdrant/qdrant.pid`

Restart after a reboot:

```powershell
Start-Process -FilePath "C:\herd\cimhlocal\storage\app\ai\qdrant\bin-exe\qdrant.exe" `
  -ArgumentList '--config-path','C:\herd\cimhlocal\storage\app\ai\qdrant\qdrant.yaml','--disable-telemetry' `
  -WorkingDirectory "C:\herd\cimhlocal\storage\app\ai\qdrant" -WindowStyle Hidden
```

Verify: `curl http://127.0.0.1:6333/healthz` → `healthz check passed`.
The `application_knowledge` collection is created by the retrieval pipeline
(STEP 8) using the embedding model's dimension (768).

## 5. Python (optional, default OFF) `[DONE - STEP 13]`

Only for OCR and difficult PDF/encoding extraction. Isolated environment:

```bash
python -m venv python/.venv
python -m pip install -e python/   # or install from pyproject.toml
```

The worker is only invoked when `AI_PYTHON_ENABLED=true` (fixed command args,
JSON stdout, timeout) and only for the configured features (`ai.python.features`,
default `[pdf]`). Every failure falls back to the PHP worker. Approved libraries
only (install when a feature needs them): PyMuPDF, pdfplumber, OCRmyPDF /
Tesseract, openpyxl, python-docx, Pillow. Record real versions in
`docs/library-registry.json`. No PyTorch/TensorFlow/CUDA. Never expose an
arbitrary-code endpoint.

## 6. Indexing documents `[API added - STEP 14]`

Document upload -> validation -> private storage -> `DocumentProcessor`
(`DocumentProcessingJob` when queued) -> extract -> chunk -> embed -> Qdrant bulk insert. Document versioning + checksum dedupe. See `docs/AI_ARCHITECTURE.md` and STEP 9-11.

Knowledge documents are managed through the same authenticated API as the chat UI (admin-only, re-checked via `PermissionService::isAdmin()`):

```text
GET    /api/ai/documents                        list knowledge documents
POST   /api/ai/documents                        upload + index a file
POST   /api/ai/documents/{id}/reindex           rebuild the vector index (new version)
DELETE /api/ai/documents/{id}                   delete document + chunks
```

`GET /api/ai/config` also reports the backend capabilities the existing UI can
use without redesign: `rag_enabled`, `python_enabled`, `can_manage_documents`, `provider`.

### Concurrency (STEP 16)

`/api/ai/chat` (and the other AI endpoints) are per-user rate limited
(`throttle:ai`, default 20/minute; `AI_RATE_LIMIT_PER_MINUTE`). A burst past
the limit returns `429` with `Retry-After`, and the bucket is isolated per user.

Verified end-to-end (24 simultaneous workers against the live local engine):
every request completes without data corruption; concurrent turns into the same
conversation persist every message without loss or duplication; when the local
model is slow or unavailable each request degrades gracefully to a friendly
fallback instead of failing.

`AI_LOCAL_KEEP_ALIVE` (default `30m`) keeps the LLM and embedding model loaded
between requests, which avoids the cold-load churn (and intermittent local
CUDA/PTX crashes on this machine) seen under bursts. Use `-1` to keep the model
loaded permanently.

## 7. Health checks `[PENDING]`

Admin-only diagnostics endpoint exposing provider, LLM/embedding models, Qdrant/Python/queue status and last processing failure - no secrets.

## 8. Switching provider / rollback (implemented, STEP 3/4)

```env
AI_PROVIDER=legacy   # previous offline behavior (default; bigpickle also resolves to it)
AI_PROVIDER=local    # new local LLM + RAG
```

No frontend change is required. Rollback = set `AI_PROVIDER=legacy` and run `php artisan config:clear`.

### STEP 17 - failure scenarios (verified)

Covered by `tests/Feature/AiFailureScenariosTest.php`. The assistant keeps the
rest of the application working no matter what the local stack does:

- Model connection refused / timeout -> friendly "couldn't reach the local AI
  model" reply (never a stack trace or SQL error).
- Qdrant down during retrieval -> chat still answers; retrieval degrades to
  "0 chunk(s)" and is audited.
- RAG disabled -> no embedding call is made.
- Qdrant unavailable on document upload -> document/job rows move to
  `status: failed` with a sanitized, readable `error_message`
  (`AiServiceException` messages only; any other exception becomes a generic
  line, full detail is logged server-side).
- AI disabled -> `/api/ai/chat` returns 503 while the rest of the app keeps
  working.

### STEP 18 - rollback (verified)

Switching `AI_PROVIDER=legacy` answers offline with `Http::assertNothingSent()`
- the legacy engine never touches the network. The config endpoint reports the
  active provider. Roll back by flipping the env var and clearing config.

### PHP web time limit

Local CPU inference can exceed Laravel Herd's default `max_execution_time=30`,
which kills the request as an *uncatchable* fatal. The chat, document upload and
re-index endpoints call `set_time_limit(0)` (their HTTP client timeouts still
bound each slow call).

## 9. Troubleshooting

- Blank chat / AI unavailable replies -> check Ollama (`ollama list`, `/api/tags`) and Qdrant (`/healthz`).
- Queue jobs stuck -> `php artisan queue:failed` and log inspection (no stack traces to users).
- Normal app must keep working whenever AI services are down. Isolate the dependency.