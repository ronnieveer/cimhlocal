# Phase B — Messenger Metadata Database Design

Status: **design only; no migrations were created or run, no table was created or modified, no production data was touched.** Phase C implementation remains blocked pending explicit approval.

Source verification date: **2026-11-27**.

Companion documents:

- Architecture and lifecycles: `docs/messenger/phase-b-discord-architecture.md`
- Evidence base: `docs/messenger/discord-architecture-validation.md`
- Implementation sequencing: `docs/messenger/phase-b-implementation-plan.md`
- Approvals: `docs/messenger/phase-b-decision-summary.md`

Evidence labels: `[F-project]` verified repository state, `[F-official]` official Discord docs, `[A]` assumption, `[O]` open question, `[R]` recommendation.

---

## 1. Design rules

1. `[R]` **No durable message body and no attachment binary** in any `messenger_*` table. There is no `body`, `content`, `text`, `file`, `blob` or cached signed-URL column. Content is fetched on demand from Discord through the adapter.
2. `[R]` **No repurposing of legacy tables.** `conversations`, `messages`, `tickets`, `attachments`, `customers` and `whatsapp_groups` remain untouched, with their existing structure and records. `[F-project]`
3. `[R]` Reuse the existing `idempotency_keys` table and `EnsureIdempotency` middleware for mutating API replay protection; do not create a second idempotency store. `[F-project]`
4. `[R]` All tables are new `messenger_*` names, created only in Phase C after approval. This document contains **no migration**.
5. `[R]` Every `discord_*` ID is stored as a string (snowflakes exceed 32-bit integers; use `VARCHAR(32)` or `CHAR(32)`), never as an auto-increment local ID.
6. `[R]` Every table carrying Discord-derived data includes a retention classification and is covered by the deletion job.
7. `[R]` Audit and error columns store codes, IDs and outcomes only — never content, filenames with sensitive data, tokens, signed URLs, SQL or stack traces.
8. `[R]` MySQL 8 / Laravel 13 conventions: `bigIncrements` local IDs, `unsignedBigInteger` foreign keys, explicit indexes, `DATETIME(6)` timestamps, soft-delete only as metadata tombstone (never as a content archive).

### Naming note

The names in the brief are treated as proposals. `[R]` Keep them for clarity, with two additions required by the lifecycle design: `messenger_event_inbox` / `messenger_gateway_state` for safe Gateway processing, `messenger_dead_letters` for terminal failures, and `messenger_retention_policies` / `messenger_deletion_requests` for deletion governance. These additions contain metadata only.

---

## 2. Core tables

### 2.1 `messenger_conversations`

**Purpose:** one row per application conversation (DM, group, saved, ticket); local identity, type, state and retention binding. `[R]`

| Column | Type | Notes |
|---|---|---|
| `id` | `BIGINT UNSIGNED` PK auto-increment | Application conversation ID |
| `organization_id` | `BIGINT UNSIGNED` NOT NULL | Existing application organization scope (exact column source verified in Phase C) `[F-project]` / `[A]` |
| `type` | `ENUM('dm','group','saved','ticket')` | Conversation primitive |
| `title` | `VARCHAR(255) NULL` | Application-side label only; no message content |
| `state` | `ENUM('active','archived','deleting','deleted')` | Lifecycle state |
| `owner_app_user_id` | `BIGINT UNSIGNED` NULL | Owner/creator app user; required for `saved` |
| `source_type` / `source_id` | `VARCHAR(64) NULL` / `VARCHAR(64) NULL` | Optional link to a ticket or other app entity; does not touch legacy `tickets` table `[F-project]` / `[R]` |
| `retention_policy_id` | `BIGINT UNSIGNED NULL` | FK → `messenger_retention_policies.id` |
| `archived_at` | `DATETIME(6) NULL` | Set when conversation archived |
| `last_activity_at` | `DATETIME(6) NULL` | Conversation-list ordering |
| `created_at` / `updated_at` | `DATETIME(6)` | Laravel timestamps |

**Keys/indexes:** PK `id`; FK `retention_policy_id`; index `(organization_id, state, last_activity_at)` for conversation lists; index `(type, state)`; unique `(organization_id, type, source_type, source_id)` where source link is used (nullable columns mean MySQL permits multiple NULLs — enforce non-null source link in application logic for ticket conversations). `[R]`

**Relationships:** `hasMany` participants, messages, read states, Discord mappings, sync jobs. `[R]`

**Status fields:** `state`, `archived_at`. **Discord refs:** none directly — they live in `messenger_discord_mappings` so a conversation can be re-mapped without rewriting history. `[R]`

**Retention:** on conversation deletion, tombstone state, cascade soft-delete of dependent metadata and enqueue Discord deletion through the adapter; retain audit IDs only. `[R]`

---

### 2.2 `messenger_participants`

**Purpose:** application users attached to a conversation and their application-level role; authoritative for application authorization. `[R]`

| Column | Type | Notes |
|---|---|---|
| `id` | `BIGINT UNSIGNED` PK | |
| `conversation_id` | `BIGINT UNSIGNED` NOT NULL | FK → conversations |
| `app_user_id` | `BIGINT UNSIGNED` NOT NULL | Existing application user ID `[F-project]` |
| `role` | `ENUM('owner','admin','member','guest')` | Application role, not a Discord role |
| `permission_set_id` | `VARCHAR(64) NULL` | Hint into existing `PermissionService` keys; Laravel ACL remains authoritative `[F-project]` / `[R]` |
| `joined_at` / `removed_at` | `DATETIME(6) NULL` | Membership window |
| `invite_state` | `ENUM('none','pending','accepted','revoked')` | Invitation lifecycle |
| `created_at` / `updated_at` | `DATETIME(6)` | |

**Keys/indexes:** PK `id`; FK `conversation_id`; index `(app_user_id, removed_at)` for “my conversations”; unique `(conversation_id, app_user_id)`; index `(conversation_id, role)`. `[R]`

**Relationships:** belongs to conversation; belongs to app user (no new user table). `[R]`

**Status fields:** `invite_state`, `removed_at`. **Discord refs:** none — Discord membership is transport visibility only. `[F-project]` / `[R]`

**Retention:** delete or anonymize on user deletion request; audit IDs only. `[R]`

---

### 2.3 `messenger_messages`

**Purpose:** message **reference and synchronization metadata only**. **This table has no content column.** `[R]`

| Column | Type | Notes |
|---|---|---|
| `id` | `BIGINT UNSIGNED` PK | Application message ID |
| `conversation_id` | `BIGINT UNSIGNED` NOT NULL | FK → conversations |
| `author_app_user_id` | `BIGINT UNSIGNED NULL` | Local author; NULL for external/bot/system where permitted `[O]` |
| `discord_message_id` | `VARCHAR(32) NULL` | Discord snowflake; set only after confirmation |
| `discord_channel_id` | `VARCHAR(32) NULL` | Channel/thread that holds the message |
| `reply_to_message_id` | `BIGINT UNSIGNED NULL` | Self-FK → messages; reply reference, no reply body |
| `client_request_id` | `CHAR(36) NOT NULL` | Stable client-generated UUID for duplicate prevention |
| `nonce` | `VARCHAR(25) NULL` | Discord nonce (documented max 25 characters) `[F-official]` |
| `version` | `UNSIGNED INT NOT NULL DEFAULT 1` | Edit version for out-of-order events |
| `state` | `ENUM('pending','sending','sent','failed','retrying','edited','deleted')` | Delivery/sync state |
| `failure_class` | `VARCHAR(64) NULL` | Error category code only |
| `confirmed_at` | `DATETIME(6) NULL` | Discord confirmation timestamp |
| `edited_at` / `deleted_at` | `DATETIME(6) NULL` | Event-derived metadata |
| `sent_at` | `DATETIME(6) NULL` | Client submission time |
| `created_at` / `updated_at` | `DATETIME(6)` | |

**Keys/indexes:** PK `id`; FKs `conversation_id`, `reply_to_message_id`; unique `(conversation_id, client_request_id)`; unique `(discord_channel_id, discord_message_id)` where both non-null; index `(conversation_id, id DESC)` for pagination; index `(state, updated_at)` for retry sweeps; index `author_app_user_id`. `[R]`

**Relationships:** belongs to conversation; hasMany attachments; belongsTo reply parent; hasOne sync job. `[R]`

**Status fields:** `state`, `version`, `failure_class`, `confirmed_at`, `edited_at`, `deleted_at`. **Discord refs:** `discord_message_id`, `discord_channel_id`, `nonce`. `[F-official]` / `[R]`

**Retention:** deletion is a tombstone (`state=deleted`, `deleted_at`) plus adapter-driven Discord deletion where available; **no local content to purge**. A periodic job reconciles tombstones with Discord and records proof in `messenger_audit_logs`. `[R]`

**Explicitly absent:** `body`, `content`, `text`, `embeds`, `components`, `attachments_json`, `signed_url`, `raw_payload`. `[R]`

---

### 2.4 `messenger_attachments`

**Purpose:** attachment metadata and upload state; binaries live only in Discord. `[R]`

| Column | Type | Notes |
|---|---|---|
| `id` | `BIGINT UNSIGNED` PK | |
| `message_id` | `BIGINT UNSIGNED` NOT NULL | FK → messages; a placeholder message row is created in step 5 of the lifecycle so the FK is satisfied during upload. `[R]` |
| `discord_attachment_id` | `VARCHAR(32) NULL` | Set after Discord confirms upload |
| `original_filename` | `VARCHAR(255) NULL` | Treat as untrusted; escape on display; no sensitive names in logs |
| `size_bytes` | `UNSIGNED BIGINT NOT NULL` | Gate at ≤ documented `20 MiB` default `[F-official]` |
| `mime_type` | `VARCHAR(128) NOT NULL` | Validated server-side, not trusted from client |
| `extension` | `VARCHAR(16) NOT NULL` | Extension allow-list |
| `kind` | `ENUM('image','document','audio','video','other')` | UI rendering hint |
| `upload_state` | `ENUM('pending','uploading','attached','failed','missing','deleted')` | |
| `missing_state` | `ENUM('none','url_expired','not_found','removed_upstream') NULL` | CDN/availability state |
| `width` / `height` | `UNSIGNED INT NULL` | Optional image metadata if safely derivable |
| `created_at` / `updated_at` | `DATETIME(6)` | |

**Keys/indexes:** PK `id`; FK `message_id`; unique `(message_id, discord_attachment_id)` where non-null; index `(upload_state, updated_at)`; index `(kind, message_id)`. `[R]`

**Relationships:** belongs to message. `[R]`

**Status fields:** `upload_state`, `missing_state`. **Discord refs:** `discord_attachment_id`, `discord_message_id` via parent message. `[R]`

**Retention:** no binary to delete locally; on upstream deletion mark `deleted`/`missing`, audit ID only. Signed URLs are always freshly derived, never stored. `[F-official]` / `[R]`

**Explicitly absent:** `path`, `disk`, `binary`, `url`, `signed_url`, `cached_content`. `[R]`

---

### 2.5 `messenger_read_states`

**Purpose:** local read cursors and unread counts; supports conversation lists and read receipts. `[R]`

| Column | Type | Notes |
|---|---|---|
| `id` | `BIGINT UNSIGNED` PK | |
| `conversation_id` | `BIGINT UNSIGNED` NOT NULL | FK → conversations |
| `app_user_id` | `BIGINT UNSIGNED` NOT NULL | |
| `last_read_message_id` | `BIGINT UNSIGNED NULL` | FK → messages (local ID) |
| `unread_count` | `UNSIGNED INT NOT NULL DEFAULT 0` | Maintained by service, not trusted from client |
| `last_read_at` | `DATETIME(6) NULL` | Read receipt timestamp |
| `created_at` / `updated_at` | `DATETIME(6)` | |

**Keys/indexes:** PK `id`; FKs `conversation_id`, `last_read_message_id`; unique `(conversation_id, app_user_id)`; index `(app_user_id, unread_count)`. `[R]`

**Status fields:** `unread_count`, `last_read_at`. **Discord refs:** none. `[R]`

**Open item:** `[O]` Discord read-state API support for private threads is unresolved; these rows are application-local cursors, not a claim of Discord read-state parity.

**Retention:** delete with conversation/user deletion; no content. `[R]`

---

### 2.6 `messenger_user_preferences`

**Purpose:** user-level messenger preferences and notification settings. `[R]`

| Column | Type | Notes |
|---|---|---|
| `id` | `BIGINT UNSIGNED` PK | |
| `app_user_id` | `BIGINT UNSIGNED` NOT NULL | |
| `conversation_id` | `BIGINT UNSIGNED NULL` | FK → conversations; NULL means global default |
| `key` | `VARCHAR(64) NOT NULL` | e.g. `notifications`, `muted`, `compact_layout` |
| `value` | `JSON NULL` | Preferences only; **must never contain message content** |
| `created_at` / `updated_at` | `DATETIME(6)` | |

**Keys/indexes:** PK `id`; FK `conversation_id`; unique `(app_user_id, conversation_id, key)` — use a sentinel `0` for global rows so the unique constraint is enforceable. `[R]`

**Status fields:** none beyond timestamps. **Discord refs:** none. `[R]`

**Retention:** delete on user deletion request. `[R]`

---

### 2.7 `messenger_sync_jobs`

**Purpose:** durable outbox for operations against Discord; retry, rate-limit and sync cursor state. `[R]`

| Column | Type | Notes |
|---|---|---|
| `id` | `BIGINT UNSIGNED` PK | |
| `operation` | `VARCHAR(64) NOT NULL` | `create_conversation`, `send_message`, `edit_message`, `delete_message`, `upload_attachment`, `archive_thread`, `unarchive_thread`, `delete_conversation`, `fetch_message`, `refresh_attachment` |
| `subject_type` / `subject_id` | `VARCHAR(64)` / `BIGINT UNSIGNED` | Polymorphic local subject (conversation/message/attachment) |
| `idempotency_key` | `CHAR(36) NOT NULL` | Stable unique key; pairs with Discord `nonce` |
| `status` | `ENUM('pending','sending','retrying','completed','failed','dead_letter')` | |
| `attempts` | `UNSIGNED SMALLINT NOT NULL DEFAULT 0` | Attempt cap enforced by policy |
| `next_attempt_at` | `DATETIME(6) NULL` | Backoff schedule |
| `retry_after_ms` | `UNSIGNED INT NULL` | Last Discord `retry_after`/`Retry-After` value |
| `rate_limit_bucket` | `VARCHAR(128) NULL` | `X-RateLimit-Bucket` for per-bucket limiter state `[F-official]` |
| `last_error_code` | `VARCHAR(64) NULL` | Code only, no body or stack trace |
| `payload_ref` | `VARCHAR(255) NULL` | Reference to a short-lived encrypted spool **if approved**; otherwise NULL and no body-bearing retry `[O]` |
| `dispatched_at` / `completed_at` | `DATETIME(6) NULL` | |
| `created_at` / `updated_at` | `DATETIME(6)` | |

**Keys/indexes:** PK `id`; unique `idempotency_key`; index `(status, next_attempt_at)` for worker claims; index `(subject_type, subject_id)`; index `(rate_limit_bucket)`; index `(created_at)`. `[R]`

**Relationships:** belongs to local subject; related message retains `state`. `[R]`

**Status fields:** `status`, `attempts`, `next_attempt_at`, `retry_after_ms`, `last_error_code`. **Discord refs:** `rate_limit_bucket`, and Discord IDs via subject rows. `[F-official]` / `[R]`

**Retention:** completed/failed rows retained for the configured audit window; after that, delete rows and keep aggregates/audit IDs only. The outbox is **never** used as a message archive. `[R]`

---

### 2.8 `messenger_discord_mappings`

**Purpose:** durable mapping between application conversations and Discord guild/channel/thread resources; also stores Gateway sync cursors. `[R]`

| Column | Type | Notes |
|---|---|---|
| `id` | `BIGINT UNSIGNED` PK | |
| `conversation_id` | `BIGINT UNSIGNED NULL` | FK → conversations; nullable for global/guild-level cursor rows |
| `discord_guild_id` | `VARCHAR(32) NULL` | |
| `discord_parent_channel_id` | `VARCHAR(32) NULL` | Parent namespace channel |
| `discord_channel_id` | `VARCHAR(32) NULL` | DM channel or thread ID |
| `discord_thread_id` | `VARCHAR(32) NULL` | Same as channel ID when thread; kept explicit for clarity |
| `thread_type` | `TINYINT UNSIGNED NULL` | `12` private / `11` public `[F-official]` |
| `mapping_state` | `ENUM('pending','active','archived','unavailable','deleted')` | |
| `last_synced_sequence` | `VARCHAR(32) NULL` | Gateway sequence cursor |
| `last_full_sync_at` | `DATETIME(6) NULL` | Reconciliation cursor |
| `archived_sync_state` | `ENUM('not_synced','partial','current') NULL` | Archived threads are not up-front synced by Gateway `[F-official]` |
| `created_at` / `updated_at` | `DATETIME(6)` | |

**Keys/indexes:** PK `id`; FK `conversation_id`; unique `(conversation_id, discord_guild_id, discord_channel_id)` where non-null; unique `(discord_channel_id)` where non-null; index `(mapping_state, updated_at)`; index `(discord_guild_id)`. `[R]`

**Relationships:** belongs to conversation. `[R]`

**Status fields:** `mapping_state`, `archived_sync_state`. **Discord refs:** all `discord_*` columns plus sequence cursor. `[F-official]` / `[R]`

**Retention:** on conversation deletion set `mapping_state=deleted` and clear volatile cursor values; retain IDs for audit proof only. `[R]`

---

### 2.9 `messenger_audit_logs`

**Purpose:** security and retention evidence; IDs and outcomes only. `[R]`

| Column | Type | Notes |
|---|---|---|
| `id` | `BIGINT UNSIGNED` PK | |
| `actor_app_user_id` | `BIGINT UNSIGNED NULL` | Server-resolved actor; NULL for system jobs |
| `action` | `VARCHAR(128) NOT NULL` | e.g. `message.created`, `message.deleted`, `conversation.archived`, `user.data_deleted`, `token.rotated` |
| `subject_type` / `subject_id` | `VARCHAR(64)` / `VARCHAR(64)` | IDs only |
| `discord_ref` | `VARCHAR(32) NULL` | Discord ID where relevant |
| `result` | `ENUM('success','failure','denied','partial')` | |
| `error_code` | `VARCHAR(64) NULL` | Code only |
| `context` | `JSON NULL` | Non-content metadata only; no bodies, filenames with sensitive data, tokens, signed URLs, SQL or stack traces |
| `created_at` | `DATETIME(6)` | Append-only |

**Keys/indexes:** PK `id`; index `(actor_app_user_id, created_at)`; index `(action, created_at)`; index `(subject_type, subject_id)`. `[R]`

**Retention:** configured audit window, then archive/delete per policy; append-only (no updates). `[R]`

---

## 3. Supporting tables

### 3.1 `messenger_event_inbox`

**Purpose:** deduplicate Gateway events so missing/duplicate/out-of-order delivery is safe. Discord documents eventual consistency and possible duplicate events. `[F-official]` / `[R]`

| Column | Type | Notes |
|---|---|---|
| `id` | `BIGINT UNSIGNED` PK | |
| `event_id` | `VARCHAR(64) NULL` | Provider event ID when available |
| `event_type` | `VARCHAR(64) NOT NULL` | `MESSAGE_CREATE`, `MESSAGE_UPDATE`, `MESSAGE_DELETE`, `THREAD_*` |
| `dedupe_key` | `VARCHAR(255) NOT NULL` | Hash of provider event ID + message ID + version |
| `discord_message_id` | `VARCHAR(32) NULL` | |
| `status` | `ENUM('received','processing','applied','skipped','failed')` | |
| `received_at` / `applied_at` | `DATETIME(6)` | |

**Keys/indexes:** PK `id`; unique `dedupe_key`; index `(status, received_at)`; index `(event_type, received_at)`. **Retention:** retain for audit window, then prune. `[R]`

### 3.2 `messenger_gateway_state`

**Purpose:** one row per bot connection/shard holding resume credentials. `[R]`

| Column | Type | Notes |
|---|---|---|
| `id` | `BIGINT UNSIGNED` PK | |
| `shard_id` | `UNSIGNED SMALLINT NOT NULL DEFAULT 0` | |
| `session_id` | `VARCHAR(128) NULL` | Persisted for RESUME `[F-official]` |
| `resume_gateway_url` | `VARCHAR(255) NULL` | |
| `last_sequence` | `VARCHAR(32) NULL` | |
| `connection_state` | `ENUM('disconnected','identifying','connected','resuming','failed')` | |
| `last_heartbeat_at` / `updated_at` | `DATETIME(6)` | |

**Keys/indexes:** PK `id`; unique `shard_id`. **Retention:** clear volatile values on bot decommission; no content. `[R]`

### 3.3 `messenger_dead_letters`

**Purpose:** terminal failures requiring operator decision; no payload bodies by default. `[R]`

| Column | Type | Notes |
|---|---|---|
| `id` | `BIGINT UNSIGNED` PK | |
| `sync_job_id` | `BIGINT UNSIGNED` NOT NULL | FK → sync jobs |
| `failure_class` | `VARCHAR(64) NOT NULL` | |
| `operator_note` | `TEXT NULL` | Human note; must not contain message content |
| `replay_allowed` | `BOOLEAN NOT NULL DEFAULT FALSE` | |
| `dead_letter_at` / `resolved_at` | `DATETIME(6) NULL` | |

**Keys/indexes:** PK `id`; FK `sync_job_id`; index `(failure_class, dead_letter_at)`; index `(resolved_at)`. **Retention:** resolve or delete per policy; no content archive. `[R]`

### 3.4 `messenger_retention_policies`

**Purpose:** named retention rules bound to conversations and deletion requests. `[R]`

| Column | Type | Notes |
|---|---|---|
| `id` | `BIGINT UNSIGNED` PK | |
| `name` | `VARCHAR(128) NOT NULL` | |
| `applies_to` | `ENUM('dm','group','saved','ticket','all')` | |
| `metadata_retention_days` | `UNSIGNED INT NOT NULL` | |
| `audit_retention_days` | `UNSIGNED INT NOT NULL` | |
| `discord_delete_enabled` | `BOOLEAN NOT NULL DEFAULT FALSE` | Dry-run first; no automatic production deletion without approval |
| `created_at` / `updated_at` | `DATETIME(6)` | |

**Keys/indexes:** PK `id`; unique `name`. **Retention:** policy rows retained while referenced. `[R]`

### 3.5 `messenger_deletion_requests`

**Purpose:** track user/operator deletion requests and proof of completion. `[R]`

| Column | Type | Notes |
|---|---|---|
| `id` | `BIGINT UNSIGNED` PK | |
| `app_user_id` | `BIGINT UNSIGNED NOT NULL` | |
| `conversation_id` | `BIGINT UNSIGNED NULL` | FK → conversations; NULL means all conversations for the user |
| `requested_by` | `ENUM('user','admin','discord','legal','system')` | |
| `status` | `ENUM('pending','in_progress','completed','failed','partial')` | |
| `eligible_at` / `delete_requested_at` / `deleted_at` | `DATETIME(6) NULL` | |
| `proof_ref` | `VARCHAR(255) NULL` | Reference to audit record IDs only; no bodies |
| `created_at` / `updated_at` | `DATETIME(6)` | |

**Keys/indexes:** PK `id`; FKs `app_user_id`, `conversation_id`; index `(status, delete_requested_at)`; unique partial key on pending user+conversation where applicable. `[R]`

---

## 4. Explicit non-schema items

| Item | Decision | Classification |
|---|---|---|
| Transient encrypted spool for retry | **Not part of the default schema.** Required only if automatic retry of body-bearing operations is approved; would be a separate table with strict TTL, encrypted payload, no indexing/search/logging, deleted on confirmation or dead-letter. | `[O]` / `[R]` |
| Message search index | No local full-text index on content. Search queries Discord through the adapter and returns authorized message IDs; local metadata can filter by conversation/participant/date. | `[F-official]` / `[R]` |
| Attachment binary store | None. Discord is the only binary store. | `[R]` |
| Legacy table reuse | None. Legacy `conversations`, `messages`, `tickets`, `attachments`, `customers`, `whatsapp_groups` are untouched. | `[F-project]` / `[R]` |
| Migrations | None created in Phase B. Migrations are Phase C work and require approval. | `[R]` |

---

## 5. Feature support matrix

| Feature | Supported by metadata alone | Requires Discord query | Notes | Classification |
|---|---|---|---|---|
| Conversation list | Yes | No | `messenger_conversations` + participants + read states | `[R]` |
| Unread counts | Yes | No | Local cursors; may lag external Discord activity until next event/reconciliation | `[R]` / `[O]` |
| Read receipts | Local only | Unresolved | Discord read-state API for private threads is not documented for this use | `[O]` / `[R]` |
| Participant permissions | Yes | No | `messenger_participants` + existing `PermissionService` | `[F-project]` / `[R]` |
| Message pagination | IDs/order/status only | Yes, for content | Metadata gives stable local IDs and Discord message IDs | `[R]` |
| Search | No | Yes | No local body store; filter metadata locally, fetch content from Discord | `[F-official]` / `[R]` |
| Notifications | Yes (ID events) | No content | Reverb events carry IDs; client re-fetches | `[R]` |
| Reporting | Yes (counts/status) | No content | Aggregate metadata only; no message bodies in reports | `[R]` |
| Synchronization and retries | Yes | Yes for actual operations | Outbox + mappings + event inbox + gateway state | `[R]` |
| Attachment preview | No | Yes | Fresh signed URL from Discord on demand | `[F-official]` / `[R]` |
| Audit / retention proof | Yes | No | Audit rows contain IDs and outcomes only | `[R]` |

---

## 6. Verification and completion statement

`[R]` This document defines the schema design only. No migration file, model, factory, seeder, or configuration file was created or changed during Phase B. The schema must be reviewed and approved, and all blocking `[O]` items answered, before any `messenger_*` table is created in Phase C.
