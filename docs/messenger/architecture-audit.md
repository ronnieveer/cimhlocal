# Messenger / Ticket Platform — Architecture Audit (Phase 1)

> **Superseded architecture notice (2026-11-27):** the Chatify v2 headless decision and the hybrid standard-chat/Discord split recorded below are historical only. The current direction is Discord-only storage for DMs, groups, saved messages, and support tickets, with Laravel storing metadata only. See `docs/messenger/discord-architecture-validation.md` for the current architecture validation, open questions, and go/no-go recommendation. Do not use this document as the implementation plan.

Status: **Phase 1 audit and Phase 0 pre-install verification complete; architecture decisions recorded and install path verified**. No packages installed, no migrations run, no application files changed. Installation requires explicit approval.

Sources: `prompts/chatbot prompt.txt`, `prompts/chatbot version 2 with discord.txt`, `prompts/chattify and vuetify prompt.txt`, and direct inspection of the repository and the local MySQL database (`cimhdb1`). Version evidence is from `composer.lock`, `package.json`, `php artisan --version`, and file/line references below.

---

## 1. Executive summary and blockers

| Finding | Impact |
|---|---|
| The task prompt assumes **Inertia.js + Tailwind CSS** and a “Chatify v2 with Vue 3 + Pinia + Tailwind architecture”. The actual application is a **Vue 3 + Vuetify 3 + Pinia single-page app** with file-based routing, no Inertia and no Tailwind. Git history shows commit `cdf81d6` explicitly “drop Inertia” on this branch. | The prompt cannot be followed literally. Inertia would be a new architecture layer, not a reuse of an existing one. |
| Chatify v2 (`v2.0.0`) is Composer-compatible with PHP 8.4 / Laravel 13, but its UI is a **separate embedded Vue 3 + Pinia 2 + Tailwind IIFE bundle mounted from Blade**. It has no Vuetify components and ships global Tailwind preflight CSS. | Its bundled messenger UI is excluded by your instruction and conflicts with the project design system. |
| Chatify v2 persists conversations, messages and attachments in its own MySQL `ch_*` tables (seven tables in one migration) and emits lifecycle events from those records. Its migration calls `dropIfExists()` first and there is no automated v1→v2 data path. | It duplicates the Discord-first persistence model: Discord must be the content archive; Laravel must keep only metadata, IDs and sync state. |
| There is **no broadcasting infrastructure** in the project: no `config/broadcasting.php`, no Reverb/Pusher/Echo packages, `BROADCAST_CONNECTION=log`, no events/listeners/`ShouldBroadcast`, and no frontend WebSocket listeners. | Real-time updates require a decision: add Reverb + Echo, or use an interim polling/SSE approach. Nothing existing can be reused. |
| There is **no tenant/organization model**. `center_master` / `user_center_access_details` are hospital centers, not client organizations. The live DB contains undocumented, empty legacy WhatsApp-shaped `conversations`, `messages`, `tickets`, `attachments`, `customers`, `whatsapp_groups` tables with no migrations or models. | New tables must use unambiguous names and every query/endpoint/channel must be tenant-scoped. Do not drop or reuse the legacy tables without explicit approval. |
| The existing AI chat is a working, per-user Laravel subsystem with **15 conversations / 99 messages** currently in the database. | It must be preserved unchanged and exposed through an adapter; no migration of AI history into messenger tables. |

**Phase gate:** the original audit stopped before implementation. The product decisions below have now been made and the pre-install verification in §9 passes. Installation still requires explicit approval; no Composer/npm install or migration has been run.

### Decision log (recorded after the audit)

| Topic | Decision |
|---|---|
| Chatify bundled UI | **Do not use.** Its Vue 3 + Pinia 2 + Tailwind IIFE conflicts with the Vuetify SPA. |
| Chatify backend | **Use Chatify v2 in headless mode** for standard messaging (private, groups, saved, attachments, read receipts, typing, voice notes). Its MySQL message store is accepted as the source of truth for standard chat only. |
| Ticket conversations | **Discord-only** for message bodies and attachments. Laravel stores ticket metadata, Discord IDs, sync status, assignments, work logs and reports. No message body/file copies in Laravel, logs, queue payloads or notifications. |
| Frontend | **Keep the existing Vue 3 + Vuetify SPA.** No Inertia migration, no Tailwind, no second CSS framework. |
| Real-time | **Add Laravel Reverb + Laravel Echo.** Polling only as fallback/recovery. |
| Authentication | Existing Laravel session auth remains primary; add Sanctum only for headless/API/mobile token access where required. |
| Tenant model | **New `organizations` + membership entity**, distinct from hospital `center_master`. |
| AI chat | Preserved as-is; exposed in the unified UI through an adapter only. |
| Mobile | Expose JSON APIs usable by a future Flutter app; Reverb payloads contain IDs, not content. |

---

## 2. Existing application architecture

### 2.1 Platform and dependencies

| Item | Actual value | Evidence |
|---|---|---|
| Laravel | **13.25.0** | `php artisan --version`; `composer.lock:1369-1370` |
| PHP requirement / runtime | `^8.3` / **8.4.24** | `composer.json:9`; `composer.lock:1408,9671-9673` |
| PHPUnit | 12.5.33 | `composer.lock` |
| Vue / Vuetify / Pinia / Router | 3.5.22 / 3.10.8 / 3.0.3 / 4.5.1 | `package.json:42,50,55,58` |
| Vite / laravel-vite-plugin | 7.1.12 / 2.0.0 | `package.json:113`; `vite.config.js:256-259` |
| Database | MySQL 9.7.1, `cimhdb1`, InnoDB, `utf8mb4_unicode_ci` | `.env.example:21-25`; read-only `SHOW CREATE TABLE` |
| Session / cache / queue | `database` / `database` / `database` | `.env.example:32,42,44` |
| Broadcasting | `BROADCAST_CONNECTION=log`, no project broadcasting config | `.env.example:40`; `config/` listing |

Unrelated nested template copies under `New folder/` have their own `package.json`/`composer.lock` and are **not** part of the running app (`vite.config.js:256-259` inputs only `resources/js/main.js` and `auth.js`).

### 2.2 Backend

- **Authentication:** session-only (`config/auth.php:16-19,38-43,62-66`); `web` middleware applied to API routes (`routes/api.php:83-93`); CSRF via `X-XSRF-TOKEN` (`resources/js/utils/api.js:19-23`). No Sanctum, no personal access tokens, no bearer guard. Login uses `Auth::attempt()` with email or `user_name`, rejects inactive users, regenerates session (`app/Http/Controllers/Api/AuthController.php:65-112`).
- **Authorization:** no Laravel Policies and no `Gate::define()`; custom `can:` alias maps to `CanAction` middleware (`bootstrap/app.php:37-42`, `app/Http/Middleware/CanAction.php:20-38`). Subjects are kebab-case form names (`acl-users`, `masters-country`, `ai-assistant`, …). `PermissionService` joins role allocations → form buttons → forms (`app/Services/PermissionService.php:23-33,75-121`); default role is admin (`Role::isDefault()`), `export` is admin-only. Frontend uses CASL (`$can`) but the backend is authoritative.
- **Middleware:** global `DatabaseReachability`, `CanonicalizeWebUrl`, `SecurityHeaders`; aliases `auth.active`, `can`, `idempotency`, `precognition.inline` (`bootstrap/app.php:23-56`). Custom middleware directory contains 7 classes.
- **Routes:** `routes/api.php` has two groups: `web` for auth endpoints (lines 93-100) and `web, auth, auth.active, idempotency` for everything else (line 102). No route prefixes (`/api` only, no `/api/v1`), no named API routes, no `Route::resource()`. AI routes are at lines 520-545. `routes/web.php` serves the SPA shell at `/myapp` and excludes `api` from its catch-all.
- **Structure:** ~76 API controllers, many models, services under `app/Services/` (including `Services/AI/`), one queued job (`app/Jobs/DocumentProcessingJob.php`), two providers, one console command. **Absent:** `app/Events`, `app/Listeners`, `app/Notifications`, `app/Policies`, `Console/Kernel.php`.
- **Queue/scheduler:** database queue with a `jobs` table and `queue:listen --tries=1` in the dev script (`composer.json:48-51`); schedule lives in `routes/console.php:12` (daily idempotency-key prune). Only one job class exists and it currently has no dispatch site.
- **Storage/uploads:** private `local` disk (`storage/app/private`, `serve => true`) and public disk (`config/filesystems.php:16-48`). Existing safe pattern: store privately, return a random token, re-check ownership at download, stream with `nosniff` (`AIController.php:174-215`); employee documents add MIME + 10 MB + `guessExtension()` checks (`SalaryEmployeeController.php:46-56,347-389`).
- **Errors/logging:** no `app/Exceptions/Handler.php`; DB failures render JSON 503 or a friendly view with no SQL/stack exposure (`bootstrap/app.php:57-74`, `app/Support/DatabaseFailure.php:12-34`); logs go to `storage/logs/laravel.log`.

### 2.3 Frontend

- Vue 3 `<script setup>`, Vuetify 3, Pinia 3, `vue-router/auto` file-based pages, meta layouts, SCSS (no Tailwind). Aliases and auto-imports configured in `vite.config.js:229-297,373-385`.
- Only app Pinia store is `stores/auth.js`; AI UI keeps local state.
- HTTP: `$api` = `ofetch` with `baseURL = VITE_API_BASE_URL || '/api'`, auth/CSRF/idempotency headers and 401 handling (`resources/js/utils/api.js:1-66`); `useApi` adds CASL checks and toasts; `useToast` + `ToastHost` provide notifications.
- Reusable primitives: `AppTextField`, `AppSelect`, `ConfirmDialog`, `CimhDataTable`, `EmptyState`/`LoadingState`/`ErrorState`, `IconBtn`, Vuetify `VDialog`/`VMenu`/`VChip`/`VAvatar`/`VBadge` etc. Design tokens live in `resources/js/plugins/vuetify/theme.js` and `resources/styles/variables/_vuetify.scss` (see `docs/design-system.md`).
- Responsive conventions: Vuetify utilities/grid, `useDisplay()`, scoped SCSS media queries. No second CSS framework is present or needed.
- `resources/js/pages/apps/chat.vue` is an **active demo route** backed by MSW fake handlers (`views/apps/chat/useChatStore.js`, `plugins/fake-api/handlers/apps/chat/`); there are no `/api/apps/chat/*` server routes. It is not a backend messenger.
- No `laravel-echo`, Pusher, WebSocket, EventSource or polling exists in `resources/js`.

### 2.4 Inertia question

Inertia is **not installed** in `package.json`, `composer.json`, `composer.lock` or `resources/js`; no `@inertiajs` package exists. The current branch history includes `cdf81d6 feat: lean auth SPA, drop Inertia`. Adding Inertia would mean either replacing the SPA router/entry and Blade shell or running a parallel Inertia entry alongside the SPA. Per the decision log in §1, the messenger stays in the existing Vue SPA and no Inertia layer is added.

---

## 3. Existing AI chat implementation (must be preserved)

### 3.1 Request/response flow

1. UI: floating assistant in default layout (`layouts/default.vue:52`) → `AIAssistant.vue` fetches `/api/ai/config` and checks `can_view`/`can_send`.
2. `AIChatWindow.vue` loads `/api/ai/conversations`, `/api/ai/conversations/{id}`, posts attachments to `/api/ai/attachments`, and sends `POST /api/ai/chat` with `{conversation_id, message, attachment_tokens, page}` (`@core/components/AIChatWindow.vue:91-371`).
3. `AIController::chat()` validates input, including `ai.max_message_length` and attachment limits (`AIController.php:144-167`).
4. `AIService::chat()` resolves/creates an owned conversation, builds bounded context, stores the user message, claims attachments, classifies the request (`AiRequestRouter`), generates via `AIProviderInterface` with cache (`AiResponseCache`), stores the assistant message, touches the conversation, and records sanitized usage/audit data (`app/Services/AI/AIService.php:42-141`).
5. Response is plain JSON (conversation + user message + assistant message). **No streaming, SSE or polling** exists.

### 3.2 Persistence and configuration

| Table | Purpose / key columns |
|---|---|
| `ai_conversations` | `user_id` FK→users CASCADE, `title`, `last_message_at`, `is_pinned`, `archived_at`; indexes `(user_id,updated_at)`, `(user_id,is_pinned,updated_at)` |
| `ai_messages` | `conversation_id`, `user_id`, `role`, `message` text, `metadata` JSON, feedback columns; indexes `(conversation_id,created_at)`, `user_id` |
| `ai_attachments` | private disk/path, unique 64-char token, ownership, MIME/size, expiry; indexes `(user_id,ai_message_id)`, `(user_id,expires_at)` |
| `ai_audit_logs`, `ai_downloads`, `ai_usage_events`, `ai_documents*`, `ai_document_chunks`, `ai_document_jobs` | audit, time-limited downloads, token/cost tracking, RAG document library |

Ownership is enforced server-side with `AiConversation::where('user_id', ...)` and `abort_unless($conversation->user_id === $user->id, 403)` (`AIService.php:225-237`). Provider selection (`legacy`/`bigpickle` → offline provider, `local` → Ollama-compatible provider) is in `config/ai.php:28-30,127-152` and `AIServiceProvider.php`. Prompts are stored in a version-controlled file (`config/ai.php:44-47`).

### 3.3 Preservation constraints

- Do not rename/drop AI tables, change prompts, replace providers, or move history into messenger tables.
- AI pause/resume for support tickets must be implemented as a **server-side gate in a messenger adapter before calling `AIService::chat()`**, not by changing AI internals or by replaying old messages.
- The AI tab in the unified UI must read these existing tables through an adapter, preserving `is_pinned`, `archived_at`, feedback and attachments.

---

## 4. Database assessment

- ~150 migrations are all marked `Ran` in the local database. AI history is live: `ai_conversations=15`, `ai_messages=99`, `ai_attachments=2`, `ai_audit_logs=145`, `ai_downloads=16`, `ai_usage_events=10`.
- The live DB contains **undocumented legacy WhatsApp tables** with 0 rows and no migrations/models: `conversations`, `messages`, `tickets`, `attachments`, `customers`, `whatsapp_groups` (see `db backup/cimhdb1.sql`). They already carry generic names (`conversations`, `messages`) that would collide with Chatify-style table names. Do not drop or repurpose them without explicit approval.
- Existing hospital billing (`billNo`, `patient_receipt_*`, `pay_voucher_master`, etc.) is unrelated to support-ticket billing; do not reuse it as ticket payment data.
- No `organizations`/tenants table exists. `users.main_center_id` and `user_center_access_details` are hospital-center scoping, not client-tenant scoping.
- No Discord configuration or tables exist. No support ticket / work log / sync status tables exist.
- **Name safety:** new tables should use explicit prefixes (e.g. `messenger_*`, `support_*`, `discord_*`) so they do not collide with the legacy generic tables or Chatify's `ch_*` namespace.

---

## 5. Chatify v2 compatibility and Discord-first evaluation

### 5.1 Version and stack verification (official sources)

- Packagist has a real tagged **v2.0.0** (plus betas); default branch is `main`, no `v2` branch.
- `v2.0.0/composer.json`: `php: ^8.2`, `illuminate/support: ^11.0|^12.0|^13.0` → **constraint-compatible** with this project, but CI only covers PHP 8.2/8.3 and the package lock resolves Laravel 12 / Testbench 10 / PHPUnit 11. There is **no Laravel 13 / PHP 8.4 CI evidence**.
- `frontend/package.json` builds an **IIFE** (`chatify.js` + `chatify.css`) from Vue 3.5, Pinia **2**, Tailwind CSS **4**, axios and laravel-echo/pusher-js. It mounts into a Blade `#chatify-app`; it is not composable into this app's Pinia 3 store or Vuetify components. Compiled CSS contains global Tailwind preflight rules.
- Backend: one migration creating seven `ch_*` tables (including `ch_messages`, `ch_favorites`, `ch_message_user_states`) whose `up()` starts with `dropIfExists()` on all seven; models `Conversation`, `ConversationParticipant`, `Message`, `Favorite`, `UserBlock`, `UserSetting`; ~40 REST routes under `api/chatify/v1`; private channels `chatify.conversation.*` / `chatify.user.*`; ten broadcast events; config-driven uploads; `ConversationPolicy`/`MessagePolicy`; `RecipientResolver` contract; documented headless mode (`CHATIFY_WEB_ENABLED=false`).

Sources: [Packagist](https://packagist.org/packages/munafio/chatify.json), [repository](https://github.com/munafio/chatify), [v2 composer.json](https://raw.githubusercontent.com/munafio/chatify/v2.0.0/composer.json), [v2 migration](https://raw.githubusercontent.com/munafio/chatify/v2.0.0/src/database/migrations/2026_07_18_000000_create_chatify_tables.php), [frontend package](https://raw.githubusercontent.com/munafio/chatify/v2.0.0/frontend/package.json), [official docs](https://chatifyphp.com/docs).

### 5.2 Evaluation against the Discord-first requirements

| Requirement | Chatify v2 behaviour | Fit |
|---|---|---|
| Discord is primary content/attachment store **for tickets** | Persists standard message bodies and attachment records in its own MySQL tables and emits events from them | Accepted for **standard chat only**; tickets remain Discord-only |
| Laravel stores only metadata, Discord IDs, sync state, assignments, work logs **for tickets** | No concept of Discord threads/message IDs/sync status/work logs | Custom ticket layer required; Chatify tables must never be used for tickets |
| Custom Vuetify UI, no bundled UI | Bundled IIFE UI only; documented headless mode exists | **Use headless mode + Vuetify client**; do not enable/load the bundled UI |
| Tenant isolation | No organization/tenant concept; participants are users/conversations | **Application-level tenant authorization layer required** on top of Chatify |
| Reuse existing auth/ACL | Supports session or Sanctum; ships its own policies | Reuse existing session auth; add Sanctum only for headless/mobile token access; wrap with app permissions |
| Real-time | Pusher/laravel-echo oriented | Reuse Reverb + Echo as the single transport for both systems |
| Migration safety | `dropIfExists()` in `up()`; no v1→v2 path | Review before running; no existing `ch_*` tables or data at present |

**Final decision (user):** use **Chatify v2 headless** as the standard-messaging engine, with a custom Vuetify interface. Do **not** use its bundled UI. Ticket conversations are a **separate system** backed by Discord; Chatify's message/attachment tables must not be reused for tickets. This is a deliberate hybrid: standard chat content lives in Laravel/private storage, ticket content lives only in Discord.

The original audit recommendation (“do not install”) was superseded by this decision. Migration scope and version constraints are now verified in §9; absence of published Laravel 13/PHP 8.4 CI evidence remains a residual risk to be checked by local tests after install.

---

## 6. Integration strategy (design only, not implemented)

Two conversation systems share one Vuetify interface and one authorization/real-time layer:

1. **System A — standard messaging (Chatify v2 headless):** private chats, groups, saved messages, favorites, attachments, read receipts, typing, voice notes and search are served by Chatify's API/services and stored in `ch_*` tables + private Laravel storage. The bundled UI stays disabled. A thin Laravel wrapper applies this app's tenant/membership authorization and validation before delegating to Chatify.
2. **System B — support tickets (Discord-only):** Laravel stores ticket metadata, status/assignment history, work logs, Discord guild/channel/thread IDs, Discord message IDs, sync state and report snapshots. Message bodies and attachment files remain in Discord; no copies in MySQL, local storage, logs, queue payloads, analytics or notification records.
3. **Existing AI chat:** unchanged. A read/send adapter maps it into the unified inbox and calls the existing `AIService`; a ticket-level server-side pause flag prevents AI replies when staff take over.
4. **Unified inbox contract:** `id`, `type` (`private|group|saved|ticket|ai|broadcast`), title, participant summary, last activity, unread count, badges, capability flags. Ticket entries are metadata-only (no body preview in Laravel). Standard-chat previews come from Chatify through authorized endpoints.
5. **Company broadcasts:** delivered privately to each authorized recipient, not as a shared group, so recipients do not see one another.
6. **Frontend:** Vuetify 3 only, in the existing file-based Vue SPA. Components live under `resources/js/components/messenger/` and `pages/messenger/`, reusing `$api`, `useToast`, `useDisplay`, theme tokens and existing state/dialog primitives. The same JSON APIs serve a future Flutter client.
7. **Real-time:** one Reverb + Echo layer for both systems, using private channels with authorization callbacks. Payloads contain IDs and event type only, never message bodies or ticket content; clients fetch authorized data from Laravel APIs.
8. **Tenant isolation:** new `organizations`/membership tables with scopes applied to ticket queries, Chatify wrapper endpoints, attachments, broadcast channels and reports. Organization IDs are always resolved from the authenticated user, never trusted from the request.

---

## 7. Conflicts and risks

| Risk | Mitigation / decision |
|---|---|
| Prompt says Inertia/Tailwind; app is Vuetify SPA | Keep Vuetify SPA; no Inertia migration, no Tailwind. |
| Chatify migration/table lifecycle | Headless install only; review the migration before running; do not enable bundled UI/assets; keep Chatify tables isolated from ticket data. |
| Legacy WhatsApp tables in live DB | Leave untouched; no migrations that rename/drop them without approval; Chatify's `ch_*` names do not collide. |
| No broadcasting infra | Add Reverb + Echo as approved; polling only as fallback. |
| No tenant model | Introduce explicit organization/membership tables/scopes before any ticket data exists; wrap every Chatify call with app authorization. |
| AI history preservation | Adapter-only; no schema changes to AI tables; existing UI continues working. |
| Ticket message-content storage rule | No `body`/`message` text column on Discord-backed tables; no attachment bytes in Laravel after sync; no bodies in logs/queue payloads/notifications. |
| Discord as external dependency | Queue all Discord calls, idempotency keys, retry/backoff, failure status visible to staff, no blocking of user requests. |
| Two systems with different search/retention behaviour | Keep separate APIs and storage rules; unify only at the frontend and notification layer. |
| New auth dependency (Sanctum) | Add only as an API token guard for headless/mobile clients; keep existing session auth unchanged. |

Files likely to be touched in later phases (not touched now): `composer.json`/`composer.lock`, `package.json`/`package-lock.json`, `bootstrap/app.php`, `routes/api.php`, `routes/channels.php` (new), `config/services.php`, `config/broadcasting.php` (new), `.env.example`, `app/Models/` (new ticket/tenant models), `app/Services/`, `app/Jobs/`, `app/Events/`, `resources/js/pages/` + `components/messenger/`, and new migrations under `database/migrations/`.

---

## 8. Security considerations

- Derive user, role, organization and ticket access from the session server-side; reject client-supplied ownership/Discord IDs unless mapped and authorized.
- Apply existing `can:` ACL subjects plus new tenant scopes; add policies/gates where the custom ACL is insufficient for per-record ownership.
- Validate all Discord gateway/webhook payloads; verify immutable Discord user IDs against an employee mapping; ignore bot-authored events; enforce idempotency on Discord message IDs.
- Keep Discord bot token/webhook secrets server-side; never return them or raw error details to clients; never log message bodies or attachment contents.
- Attachment URLs must be resolved through authorized Laravel routes; prevent SSRF when the bot downloads Discord CDN files; validate MIME/size and use safe paths.
- Do not surface ticket billing/internal notes to clients; broadcasts of sensitive events must use ID-only payloads.

---

## 9. Pre-install verification (completed, read-only)

All product decisions are resolved (see the decision log in §1). The checks below were completed on 2026-11-27 without installing packages, running migrations, or modifying application code. They are a gate for Phase 1, not permission to install.

| Check | Result |
|---|---|
| Chatify v2 headless install | `composer require munafio/chatify:^2.0` resolves to `v2.0.0` (MIT, released 2026-10-31, actively maintained). `php artisan chatify:install` **without** `--with-ui` publishes only `chatify-config`, `chatify-migrations` and `chatify-channels`. Views, compiled assets, patterns, sounds and frontend source are not published. `CHATIFY_WEB_ENABLED=false` prevents `routes/web.php` from loading, so no `/chatify` UI and no `chatify.js`/`chatify.css` enter the SPA. |
| Chatify API | Default prefix `api/chatify/v1` (`CHATIFY_API_PREFIX`). With web disabled, default middleware is `api,auth:sanctum`; to keep existing session auth for SPA wrapper endpoints set `CHATIFY_API_MIDDLEWARE=web,auth` or call Chatify services from session-authenticated `/api/messenger/*` wrappers. Recommended: keep Chatify's own API Sanctum-protected for future Flutter clients and use session wrappers for the Vuetify SPA. |
| Chatify migration | One migration (`2026_07_18_000000_create_chatify_tables.php`) creates exactly seven `ch_*` tables: conversations, participants, messages, user_settings, favorites, message_user_states, user_blocks. `dropIfExists()` targets only those seven. No `ch_*` table exists in `cimhdb1`; legacy generic `conversations`/`messages`/`tickets`/`attachments`/`customers`/`whatsapp_groups` remain empty and untouched. The service provider also loads the package migration path; verify `migrate:status` shows a single Chatify migration after install. |
| Sanctum | `laravel/sanctum v4.5.0`, MIT, released 2026-11-11, requires PHP `^8.2` and Illuminate 13 components. Compatible. |
| Reverb | `laravel/reverb v1.14.0`, MIT, released 2026-11-16, requires PHP `^8.2`. Compatible. |
| Echo / Pusher JS | Current `laravel-echo 2.6.3` and `pusher-js 8.6.0`; Echo 2.x supports a `reverb` broadcaster and injects Reverb-compatible pusher-js options. No declared Vite 7 conflict; actual bundling still to be verified with `npm run build`. |
| Test database | `phpunit.xml` sets `DB_DATABASE=testing`; the dedicated `testing` database exists on the configured MySQL server. No destructive command was run against `cimhdb1`. |
| Baseline `composer audit` | 27 advisories across 10 packages: 1 critical, 6 high, 4 medium, 3 low, 13 unrated. Pre-existing; includes Laravel 13.25.0 below patched 13.27/13.40. No dependency upgrade was performed. |
| Baseline `npm audit` | 74 vulnerabilities: 3 critical, 28 high, 41 moderate, 2 low. 24 direct packages affected (`@casl/ability`, `vue`, `vue-i18n`, `vite`, `dompurify`, `xlsx`, tiptap packages, etc.). Pre-existing; no npm package changes were made. |

**Decision required:** Phase 0 passes as a verification gate, but the baseline audit results are not clean. Proceeding with installs and migrations requires explicit user approval. Baseline vulnerability remediation should be handled as a separate maintenance task; do not upgrade Laravel, PHP, Vue, Vite or other major dependencies as part of this feature without a separate request.

`implementation-plan.md` contains the phased, verifiable work breakdown.
