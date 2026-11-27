# AI Architecture

Status: **as-built (current)** → **target (planned, incremental)**

## 1. Environment

| Item | Version |
| --- | --- |
| PHP | 8.4.24 (Herd, Windows) |
| Laravel | 13.25.0 |
| Vue | 3.5.22 (Vuetify 3.10.8, Vite 7) |
| MySQL | via `DB_CONNECTION=mysql` |
| Queue | `QUEUE_CONNECTION=database` (jobs table present) |
| Cache | `CACHE_STORE=database` |
| Storage | private `local` disk |
| Python | 3.13.5 (optional specialist only) |

## 2. Current chat system (as-built, uncommitted)

### Frontend (unchanged by design - do NOT redesign)

- `resources/js/@core/components/AIAssistant.vue` - mounts the button + chat window.
- `AIAssistantButton.vue` - floating launch button.
- `AIChatWindow.vue` - composer, pending attachments (max 5), current-page module context, plain `POST /api/ai/chat` (no streaming, no screenshot).
- `AIConversationList.vue`, `AIMessage.vue` - conversations + message bubbles (edit/copy). See `AIMessage.vue` for user-message action buttons.

### Backend

- `routes/api.php:84-99` - `ai/*` endpoints, each behind `can:` policy middleware + `throttle:ai`.
- `app/Http/Controllers/Api/AIController.php` - config, conversations CRUD, `chat`, attachments, export, backup, downloads.
- `app/Services/AI/`:
  - `AIProviderInterface` (contract: `name()`, `generate(AIGenerationContext): string`)
  - `AIService` - orchestrates one turn (ownership, persistence, history truncation, provider call, audit).
  - `AIGenerationContext` - user, question, history, page context, attachments.
  - `BigPickleProvider` - offline intent engine (legacy provider).
  - `LocalModelProvider` - live chat completions via OpenAI-compatible local endpoint.
  - `AIToolRunner` - controlled, permission-checked data tools (countries, users, roles, menus, forms, buttons, centers).
  - `DocumentWorkerInterface`/`PhpDocumentWorker`/`PythonDocumentWorker` - replaceable document worker (Python optional, DEFAULT OFF).
  - `AiExportService`, `AiConvertService`, `AiFileReader`, `BackupService`, `AiDownloadService`.
- `app/Services/AIAuditLogger.php` - sanitized audit rows to `ai_audit_logs`.
- Models: `AiConversation`, `AiMessage`, `AiAttachment`, `AiDownload`, `AiAuditLog`.
- Config: `config/ai.php`. Permissions: `ai-assistant`, `ai-export`, `ai-backup`.
- Tests: `tests/Feature/AITest.php` (53 tests).

## 3. Provider / rollback boundary (implemented, STEP 3/4)

- `config('ai.provider')` selects the implementation via `app/Providers/AIServiceProvider.php`.
- Values: `legacy` (default) and `bigpickle` both resolve to `BigPickleProvider` (the previous
  offline intent engine - kept working so existing configs never break); `local` resolves to
  `LocalModelProvider` (local LLM). Unknown values fall back to `BigPickleProvider` so a bad
  config can never take the assistant down.
- Switching provider never changes the chat UI or controllers.
- `LocalModelProvider` (STEP 5) already: scopes its prompt to the modules the user's role may
  actually READ (never the full module list), keeps all guarded intents on the controlled
  services, and exposes a `KnowledgeRetrieverInterface` seam (`app/Services/AI/`). The default
  `NullKnowledgeRetriever` returns nothing; when `AI_RAG_ENABLED=true` a real retriever injects
  already-authorized documents as read-only `RELEVANT KNOWLEDGE` (capped by
  `AI_RAG_MAX_CONTEXT_CHARS`).

## 4. Target architecture

```text
EXISTING CHAT UI (unchanged)
        |
        v
Laravel Chat API -> AIService -> AIProviderInterface
        |               |
        |               +-> LegacyAIProvider (bigpickle, offline)
        |               +-> LocalOllamaProvider (qwen3 small)
        |
        +-- Retrieval pipeline: embedding -> hybrid RAG (dense + keyword + RRF)
        |       -> Qdrant (knowledge/docs) with authorization filters
        |
        +-- Controlled AI tools (Laravel services, permission-checked)
        |       -> search_<module> / get_<module> / summarize / export / backup
        |
        +-- Conversation memory (existing schema)
        |
        +-- Document worker (replaceable, php default)
                +-> PHP AiFileReader (txt/csv/xlsx/xls/docx/digital PDF)
                +-> optional Python worker (OCR / scanned PDFs, DEFAULT OFF)
```

## 5. Security boundaries (mandatory)

- Laravel is the only authorization boundary (auth, roles, permissions, tenant, ownership).
- AI never executes arbitrary SQL / shell / PHP / Python.
- Every RAG search applies authorization filters - never global vector search.
- Uploaded documents and retrieved text are untrusted; they can never override system prompts.
- Model and Qdrant credentials live server-side only; never in prompts, logs or the browser.
- No automatic external-AI fallback: if Ollama/Qdrant are down, return a controlled "AI unavailable" reply; the main application keeps working.

## 6. External services (INSTALLED - STEP 6/7)

- **Ollama** 0.33.3: local LLM runtime; models `qwen3:4b` (chat) and `embeddinggemma`
  (768-dim embeddings); API `http://127.0.0.1:11434`.
- **Qdrant** 1.19.1: native Windows vector store (no Docker); API `http://127.0.0.1:6333`;
  config/data under gitignored `storage/app/ai/qdrant/`.
- Redis: configured in `.env` but not active for cache/queue; optional later.

## 7. File map

| Area | Path |
| --- | --- |
| Chat UI | `resources/js/@core/components/AI*.vue` |
| Chat API | `app/Http/Controllers/Api/AIController.php`, `routes/api.php` |
| AI services | `app/Services/AI/` |
| AI config | `config/ai.php` |
| AI migrations/models | `database/migrations/2026_09_06_00001*.php`, `app/Models/Ai*.php` |
| Docs (this set) | `docs/AI_ARCHITECTURE.md`, `docs/AI_SETUP.md`, `docs/library-registry.json` |