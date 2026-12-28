# Revised Messenger Architecture — MySQL + Private Filesystem

Status: **architecture planning complete; Phase C NOT started.** This is a documentation-only change. No packages were installed, no migrations created or run, no application code changed, no production data modified, no commit or push performed.

Source verification date: **2026-11-27**.

Companion documents:

- `chatify-vs-custom-assessment.md` — Chatify v2.0.0 source evidence and A/B/C recommendation (the foundation decision)
- `revised-messenger-database-design.md` — table-level schema
- `revised-messenger-implementation-plan.md` — Phase C sequence, testing, rollback
- Prior Discord-era documents (`discord-architecture-validation.md`, `phase-b-*.md`) are **superseded** by this revised direction

Evidence labels: `[F-project]` verified repository/config/DB state, `[F-doc]` official Laravel/Reverb documentation, `[F-source]` inspected Chatify source, `[A]` assumption, `[O]` open question, `[R]` recommendation.

---

## 1. Confirmed baseline

| Item | Verified state | Classification |
|---|---|---|
| Laravel / PHP | Laravel Framework `13.40.0`; PHP `8.4.24`. | `[F-project]` |
| Frontend | Vue `3.5.46`, Vuetify `3.10.8`, Pinia `3.0.3`, Vite `7.3.8`; no Inertia/Tailwind/Livewire entries. | `[F-project]` |
| Auth / ACL | Session `web` guard, CSRF via `X-XSRF-TOKEN`, `auth.active`, `can:{action},{subject}` middleware, `PermissionService`. | `[F-project]` |
| Filesystem | `config/filesystems.php` defines `local` → `storage/app/private` and `public` → `storage/app/public`; AI config uses `local` as its private disk. | `[F-project]` |
| Queue / cache / session | `database` drivers; MySQL default connection. | `[F-project]` |
| Realtime | No `config/broadcasting.php`, no `ShouldBroadcast`/Echo/Pusher/Reverb usage yet. | `[F-project]` |
| Idempotency | `EnsureIdempotency` middleware with `idempotency_keys` table; `PruneIdempotencyKeys` command is the existing retention-job precedent. | `[F-project]` |
| Legacy tables | `conversations`, `messages`, `tickets`, `attachments`, `whatsapp_groups`, `customers` exist with FK chains and WhatsApp JID columns; `ai_*` tables exist for the AI feature. **All preserved untouched.** | `[F-project]` |
| Messenger tables | `information_schema` query for `messenger%` and `ch_%` returned **zero rows** — no messenger schema exists yet. | `[F-project]` |

`[R]` All new objects use `messenger_*` names; legacy WhatsApp tables and AI tables are never repurposed, renamed, dropped or migrated.

---

## 2. Storage architecture

### 2.1 Authoritative stores

| Content | Store | Notes | Classification |
|---|---|---|---|
| Conversations, participants, roles, messages, replies, edit history, read states, delivery state, search index | **MySQL** (`messenger_*` tables) | Message bodies are first-class durable rows. | `[R]` |
| Attachment binaries | **Private Laravel filesystem disk** `messenger`, rooted under `storage/app/private/messenger` | Separate from the AI `local` disk root so retention jobs cannot collide. Never the public disk or `public/storage` symlink. | `[R]` |
| Typing, online presence | Ephemeral cache/Reverb state with TTL | No durable rows required. | `[R]` |
| Audit/retry/deletion evidence | MySQL, IDs and outcomes only | No tokens, file bytes or secrets. | `[R]` |

`[R]` A dedicated `messenger` filesystem disk is recommended rather than reusing the existing `local` disk: it gives independent retention scope, avoids mixing messenger files with AI RAG uploads, and makes backup/restore policies explicit. The disk stays private: no public URL, no `public/storage` symlink, and all bytes are delivered through an authorized Laravel endpoint.

### 2.2 Component diagram

```mermaid
flowchart LR
    UI[Vue 3 + Vuetify SPA] -->|session + CSRF| API[Laravel API routes]
    API --> AUTH[auth / auth.active / can: ACL]
    AUTH --> SVC[Messenger services]
    SVC --> DB[(MySQL messenger_* tables<br/>messages + metadata)]
    SVC --> FS[(Private messenger disk<br/>storage/app/private/messenger)]
    SVC --> Q[(Database queue<br/>notifications / retention)]
    SVC --> REV[Laravel Reverb]
    REV -->|ID + state events| UI
    UI -.->|authorized file endpoint| API
    Q --> RET[messenger:prune<br/>dry-run + permanent delete]
    RET --> DB
    RET --> FS
```

### 2.3 Service boundaries

| Layer | Responsibility | Classification |
|---|---|---|
| API controllers | Thin; delegate to services; Form Requests for validation/authorization. | `[F-project]` / `[R]` |
| Messenger services | ConversationService, ParticipantService, MessageService, AttachmentService, ReadStateService, PresenceService, SearchService, RetentionService, NotificationService. | `[R]` |
| Models | `MessengerConversation`, `MessengerParticipant`, `MessengerMessage`, `MessengerAttachment`, etc., with project-standard audit columns and status constants. | `[F-project]` / `[R]` |
| Realtime events | `ShouldBroadcast` on private channels; payloads carry IDs and minimal state. | `[F-doc]` / `[R]` |
| Scheduled/queued jobs | Unread notification fan-out, retention pruning, attachment cleanup, search index maintenance if introduced. | `[R]` |

---

## 3. Feature architecture (all 16 requirements)

| # | Requirement | Implementation | Classification |
|---:|---|---|---|
| 1 | Direct messages | One `messenger_conversations` row of type `dm` with two participants; unique pair constraint for a user’s DMs. | `[R]` |
| 2 | Group conversations | Type `group` conversation with a title/avatar metadata row and N participants. | `[R]` |
| 3 | Group admins, roles, permissions | Per-participant `role` (`owner`/`admin`/`member`) plus explicit group permission keys enforced in Laravel services/policies; application `PermissionService` remains authoritative. | `[F-project]` / `[R]` |
| 4 | Participant add/remove | `messenger_participants` lifecycle (`invited`, `active`, `left`, `removed`) with server-side authorization checks; removed users lose access immediately. | `[R]` |
| 5 | Saved messages / self-chat | Type `saved` conversation owned by one user with a single participant; distinct from DMs, no duplicate-pair conflicts. | `[R]` |
| 6 | Message replies | `reply_to_message_id` self-FK on `messenger_messages`; reply metadata returned with the message, no duplicated body. | `[R]` |
| 7 | Edit / delete | Store current body in `messenger_messages.body` with `version` and `edited_at`; optional `messenger_message_revisions` for retained history; delete as tombstone plus physical purge under retention policy. | `[R]` |
| 8 | Typing indicators | Echo `whisper('typing', …)` on private conversation channel; ephemeral TTL, no DB row. | `[F-doc]` / `[R]` |
| 9 | Read receipts | `messenger_read_states` per user/conversation with `last_read_message_id` and `last_read_at`; broadcast `message.read` ID events. | `[R]` |
| 10 | Presence | Presence channel or connection-state events with ephemeral status; no Discord/presence vendor dependency. | `[F-doc]` / `[R]` |
| 11 | Attachments | Validated upload → private disk → `messenger_attachments` metadata; authorized download endpoint; images/documents/audio/video supported. | `[R]` |
| 12 | Message and attachment search | MySQL `FULLTEXT` index on `messenger_messages.body` via Query Builder; attachment search on filename/MIME/metadata columns; filters by conversation, sender and date. Revisit with a search service only if volumes justify it. | `[A]` / `[R]` |
| 13 | Notifications / unread counts | Queue fan-out to Reverb plus local unread counters; no third-party push provider in initial scope. | `[R]` |
| 14 | Support ticket conversations | Type `ticket` conversation linked to an application ticket reference via a non-destructive metadata column; does **not** touch legacy `tickets`/`messages` tables. | `[F-project]` / `[R]` |
| 15 | Configurable retention | `messenger_retention_policies` + `messenger:prune` scheduled command with dry-run, legal hold and permanent deletion of rows and files. | `[R]` |
| 16 | Responsive UI | Existing Vue 3 + Vuetify components and breakpoints; no new UI framework. | `[F-project]` / `[R]` |

---

## 4. Conversation and permission model

| Conversation type | Participants | Ownership | Key rule | Classification |
|---|---|---|---|---|
| `dm` | Exactly two app users | None | Unique `(user_a, user_b)` pair to prevent duplicate DMs. | `[R]` |
| `group` | Many; roles `owner`, `admin`, `member` | Owner | Group permission keys gate invite/remove, edit title, delete messages, etc.; checked server-side. | `[R]` |
| `saved` | One (owner) | Owner | One row per user; cannot be added to or shared. | `[R]` |
| `ticket` | Requester plus assigned staff | Application ticket owner | Access derived from existing app ACL plus ticket assignment; legacy ticket tables untouched. | `[F-project]` / `[R]` |

`[R]` Discord-style role inheritance is not required: group permissions are application data resolved by Laravel policies/services. Frontend hiding is UX only; every operation is authorized server-side through existing `can:` middleware, `PermissionService` and group-role checks.

---

## 5. Message lifecycle

### 5.1 Send

1. Vue posts to `/api/messenger/conversations/{id}/messages` with session cookie + `X-XSRF-TOKEN`, `client_request_id`, optional `reply_to_message_id` and attachment tokens. `[F-project]`
2. `auth` + `auth.active` + `can:` authorize; service verifies conversation membership and group permissions. `[F-project]` / `[R]`
3. Form Request validates body length, attachment count/size/MIME/extension, and reply target belongs to the same conversation. `[R]`
4. Existing `EnsureIdempotency` claims the mutating request, preventing double submits. `[F-project]`
5. In a `DB::transaction`, insert `messenger_messages` (`status=pending`), attach metadata rows, claim uploaded files, then mark `sent` after commit. `[F-project]` / `[R]`
6. Dispatch `message.created` broadcast event and queue unread notifications. `[F-doc]` / `[R]`

`[R]` Because MySQL is now authoritative, `sent` means committed in MySQL, not confirmed by an external provider. `failed`/`retrying` apply only to notification/delivery-side work, not to message persistence.

### 5.2 Edit, delete and replies

`[R]` Edits update the body with optimistic `version` checking; revisions are retained only if the applicable retention policy requires history. Deletes are tombstones first (`status=deleted`) so realtime clients can invalidate; physical row and file deletion happens in the retention job. Replies reference the parent message ID and are cascaded by the same retention rule.

### 5.3 Read receipts and typing

`[R]` Read state is updated by an authorized endpoint that accepts a `last_read_message_id` belonging to the caller’s conversation; unread counts are derived from local data, not trusted from the client. Typing whispers are ephemeral and rate-limited on the server via channel authorization and client throttle.

---

## 6. Attachment lifecycle

| Phase | Design | Classification |
|---|---|---|
| Upload | Laravel validates size, extension and MIME (server-detected), stores under `storage/app/private/messenger/{yyyy/mm}/{random}.{ext}`, writes metadata with a random storage name. | `[R]` |
| Access | Authorized controller streams bytes after checking conversation membership/ACL; use short-lived signed URLs only if they route through the authorization check. Never expose a public path or guessable ID. | `[R]` |
| Preview | Images rendered through the authorized endpoint; documents/audio/video use native Vuetify/media components. | `[R]` |
| Malware | Optional server-side scanning step before commit; requires explicit approval and a chosen scanner. | `[O]` / `[R]` |
| Delete | Retention job deletes filesystem objects after DB tombstone; reconciliation handles DB-deleted/files-remaining and file-deleted/DB-remaining cases. | `[R]` |
| Backup | Private disk is included in backups; deletion must be replayed against backups or allowed to expire under a documented backup window. | `[R]` |

---

## 7. Realtime architecture and compatibility validation

`[R]` Use Laravel Reverb + Laravel Echo, installed only after approval via `php artisan install:broadcasting --reverb` (installs Composer/NPM packages and `.env` entries). `[F-doc]`

| Need | Mechanism | Persistence | Classification |
|---|---|---|---|
| New message | `message.created` on `private-conversation.{id}` | MySQL row | `[F-doc]` / `[R]` |
| Typing | Echo `whisper('typing')` | None (TTL) | `[F-doc]` / `[R]` |
| Read receipts | `message.read` | `messenger_read_states` | `[R]` |
| Presence | Presence channel callbacks | None | `[F-doc]` / `[R]` |
| Conversation updates | `conversation.updated` | MySQL row | `[R]` |
| Attachment completion | `attachment.updated` | MySQL row | `[R]` |
| Delivery/status | `message.status` | MySQL row | `[R]` |

**Channel authorization:** define callbacks in `routes/channels.php` using the authenticated session user plus messenger membership/ACL checks; use the existing session/CSRF stack rather than Sanctum. `[F-project]` / `[R]`

**Compatibility validation checklist (Phase C0, not performed here):**

| Check | Requirement | Status |
|---|---|---|
| Reverb package version supports Laravel 13 / PHP 8.4 | `composer show laravel/reverb` after install | Not installed `[O]` |
| Echo client works with Vite 7 + Vue 3 SPA and existing `$api` CSRF authorizer | Browser smoke test | Not installed `[O]` |
| No Pusher/hosted provider required | Reverb local server | `[F-doc]` / `[R]` |
| Redis not mandatory | Single-server Reverb needs no Redis; scaling is a separate decision | `[F-doc]` / `[R]` |
| Private channel authorization denied for non-members | Feature + browser test | Pending `[R]` |

---

## 8. Retention, deletion and backup implications

### 8.1 Retention design

`[R]` `messenger_retention_policies` stores per-conversation-type rules: `message_retention_days`, `attachment_retention_days`, `revision_retention_days`, `delete_on_conversation_delete`, `legal_hold`, and `backup_delete_after_days`. A scheduled `messenger:prune` command mirrors the existing `idempotency:prune` pattern: `[F-project]`

1. `--dry-run` reports eligible rows/files and byte counts, deleting nothing.
2. Chunked selection of expired rows; transactions for DB changes.
3. Tombstone/mark rows, delete filesystem objects, then physically delete rows in a later pass once reconciliation confirms.
4. Audit records contain IDs and outcomes only.
5. Legal-hold conversations are excluded regardless of age.

### 8.2 Backup implications

| Issue | Implication | Classification |
|---|---|---|
| DB backups contain message bodies | Retention is not effective until backups expire or are purged; privacy policy must state the backup window. | `[R]` |
| Filesystem backups contain attachment binaries | Same window; deletion logs must be replayed on restore or deleted content can reappear. | `[R]` |
| Restore procedure | After any restore, re-run `messenger:prune` and apply the deletion-request log before bringing the app online. | `[R]` |
| Long-term archive | Only metadata/audit IDs should be archived; do not keep indefinite body/file archives outside the policy. | `[R]` |
| Encryption at rest | Recommended for the private disk and DB backups; not end-to-end encryption. | `[O]` / `[R]` |

---

## 9. Security and privacy

| Control | Design | Classification |
|---|---|---|
| Authentication | Existing session auth only; never trust client-supplied user/role IDs. | `[F-project]` / `[R]` |
| Authorization | Existing `can:` middleware, `PermissionService`, policies, plus conversation membership and group-role checks. | `[F-project]` / `[R]` |
| File access | Private disk, random names, authorized stream endpoint, MIME/extension/size validation, no public symlink. | `[R]` |
| SQL | Eloquent/Query Builder and parameterized queries only. | `[F-project]` / `[R]` |
| Audit | IDs, actors, actions, results; no bodies or file bytes in logs. | `[R]` |
| Rate limiting | Throttle send/upload/read endpoints and typing whispers. | `[F-project]` / `[R]` |
| Secrets | No credentials in Vue, logs or repositories. | `[F-project]` / `[R]` |
| Encryption claim | Do not claim end-to-end encryption; if application-layer encryption is desired it is a separate architecture. | `[R]` |
| AI boundary | Existing AI functionality untouched; messenger content is not fed into AI features without a separate decision. | `[F-project]` / `[R]` |

---

## 10. Performance and scaling

| Concern | Approach | Classification |
|---|---|---|
| Conversation lists | Indexed `(organization_id, status, last_activity_at)` queries with pagination; no full-table loads. | `[A]` / `[R]` |
| Message timelines | Keyset pagination by `(conversation_id, id)`; eager-load author and attachments to avoid N+1. | `[F-project]` / `[R]` |
| Unread counts | Stored counters updated transactionally; periodic reconciliation job if needed. | `[R]` |
| Search | MySQL FULLTEXT with indexes; add a dedicated search service only if measured need arises. | `[A]` / `[R]` |
| Large datasets | Chunked retention jobs, `select()` column limiting, aggregation in SQL, no unbounded PHP loops. | `[F-project]` / `[R]` |
| Realtime fan-out | Queue notification jobs; keep broadcast payloads small. | `[R]` |

---

## 11. Preservation boundaries

| Must preserve | How |
|---|---|
| Laravel 13, PHP 8.4 | No framework/dependency upgrades. |
| Vue 3 + Vuetify 3 SPA | New components use existing Vuetify patterns; no Inertia/Tailwind/Livewire. |
| Existing auth + `PermissionService` | Reused, not replaced; no Sanctum for this task. |
| Existing AI chat and services | No changes to `ai_*` tables, routes or services. |
| Legacy WhatsApp tables | No migration touches `conversations`, `messages`, `tickets`, `attachments`, `customers`, `whatsapp_groups`. |
| Production data | No data changes in Phase B. |
| Redis | Not mandatory unless separately justified and approved. |

---

## 12. Unverified items and approvals

| Item | Status | Classification |
|---|---|---|
| Final foundation decision (A/B/C) | See `chatify-vs-custom-assessment.md`; no package installed. | `[O]` |
| Malware-scanning requirement and scanner choice | Not specified; approval needed. | `[O]` |
| Reverb/Echo compatibility validation | Packages not installed; validation is Phase C0. | `[O]` |
| Backup retention window and restore replay procedure | Must be agreed with operations. | `[O]` |
| Whether attachment encryption at rest is required | Not specified. | `[O]` |
| Group permission key catalogue | Must be defined with product owner. | `[O]` |

`[R]` Phase B ends here. No Phase C work, package installation, migration, code change or Discord configuration was performed.
