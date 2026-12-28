# Revised Messenger Database Design — MySQL Authoritative Storage

Status: **design only. No migration was created or run; no table, column, index or record was changed.** Phase C remains blocked pending explicit approval.

Source verification date: **2026-11-27**.

Companion documents:

- `chatify-vs-custom-assessment.md` — foundation decision with source evidence
- `revised-messenger-architecture.md` — architecture and lifecycles
- `revised-messenger-implementation-plan.md` — Phase C sequencing, testing, rollback

Evidence labels: `[F-project]` verified repository/database state, `[F-doc]` official documentation, `[A]` assumption, `[O]` open question, `[R]` recommendation.

---

## 1. Design rules and verified constraints

1. `[R]` MySQL is authoritative for conversations, participants, **message bodies**, replies, read states, notifications and metadata. This reverses the previous Discord-only metadata-only rule.
2. `[R]` Attachment **bytes** live on a private filesystem disk `messenger` under `storage/app/private/messenger`; MySQL stores metadata and the storage path only. `[F-project]` The existing `local` disk already uses `storage/app/private`, so a dedicated messenger disk is a small, isolated addition.
3. `[R]` No legacy table is touched: verified legacy tables and their FK chains — `customers` → `conversations`/`tickets`/`whatsapp_groups` → `messages`/`attachments` — remain exactly as-is, as do `ai_*` tables. `[F-project]`
4. `[R]` Follow project conventions from inspected models: `status` with `STATUS_*` constants, `version` for optimistic concurrency, and audit columns `createdUser`, `createdDateTime`, `modifiedUser`, `modifiedDateTime` with `CREATED_AT`/`UPDATED_AT` overrides. `[F-project]`
5. `[R]` Use `unsignedBigInteger` FKs, explicit indexes on join/filter/order columns, `DB::transaction()` for multi-step writes, chunking for retention jobs, and `select()` to limit payloads. `[F-project]`
6. `[R]` Reuse the existing `idempotency_keys` table and `EnsureIdempotency` middleware; do not create a replacement. `[F-project]`
7. `[R]` All new tables are `messenger_*`. A query of `information_schema.tables` for `messenger%` and `ch_%` returned **zero** tables. `[F-project]`
8. `[R]` This document contains **no migration**. Migrations are Phase C work after approval.

---

## 2. Core schema

### 2.1 `messenger_conversations`

**Purpose:** one row per DM, group, saved-message self-chat or support-ticket conversation. `[R]`

| Column | Type | Notes |
|---|---|---|
| `id` | `BIGINT UNSIGNED` PK AI | |
| `organization_id` | `BIGINT UNSIGNED NULL` | Existing organization/center scope; exact source column confirmed in Phase C `[A]` |
| `type` | `ENUM('dm','group','saved','ticket')` | |
| `title` | `VARCHAR(255) NULL` | Group name or ticket subject; no message content |
| `avatar_path` | `VARCHAR(255) NULL` | Private-disk path |
| `status` | `TINYINT` | `STATUS_ACTIVE=1`, `STATUS_ARCHIVED=2`, `STATUS_DELETED=0` |
| `owner_user_id` | `BIGINT UNSIGNED NULL` | Required for `saved`, optional for `group`/`ticket` |
| `ticket_reference` | `VARCHAR(64) NULL` | Non-destructive link to an application ticket; legacy `tickets` untouched `[F-project]` |
| `retention_policy_id` | `BIGINT UNSIGNED NULL` | FK → retention policies |
| `last_message_at` | `DATETIME(6) NULL` | List ordering |
| `version` | `UNSIGNED INT NOT NULL DEFAULT 1` | Optimistic concurrency |
| `createdUser`, `modifiedUser` | `BIGINT UNSIGNED NULL` | Audit actor IDs |
| `createdDateTime`, `modifiedDateTime` | `DATETIME(6)` | Audit timestamps |

**PK/FK:** PK `id`; FK `retention_policy_id`. **Unique:** `(type, owner_user_id)` where `type='saved'` (enforced via application check plus partial index where supported); `(organization_id, type, ticket_reference)` for ticket conversations. `[R]`

**Indexes:** `(organization_id, status, last_message_at)`, `(type, status)`, `owner_user_id`. `[R]`

**Relationships:** `hasMany` participants, messages, attachments, read states, notifications. `[R]`

**Retention:** archive sets `status=STATUS_ARCHIVED`; delete is tombstone then physical deletion by `messenger:prune` according to policy. `[R]`

---

### 2.2 `messenger_participants`

**Purpose:** membership and per-conversation role; authoritative for access decisions. `[R]`

| Column | Type | Notes |
|---|---|---|
| `id` | `BIGINT UNSIGNED` PK AI | |
| `conversation_id` | `BIGINT UNSIGNED` NOT NULL | FK → conversations |
| `app_user_id` | `BIGINT UNSIGNED` NOT NULL | Existing `users.id` `[F-project]` |
| `role` | `ENUM('owner','admin','member')` | Group/admin roles requirement |
| `status` | `TINYINT` | `invited=3`, `active=1`, `left=2`, `removed=0` |
| `joined_at`, `left_at` | `DATETIME(6) NULL` | Membership window |
| `invited_by` | `BIGINT UNSIGNED NULL` | Actor user ID |
| `version`, audit columns | As §1 | |

**PK/FK:** PK `id`; FK `conversation_id`. **Unique:** `(conversation_id, app_user_id)`. **Indexes:** `(app_user_id, status)`, `(conversation_id, role)`. `[R]`

**Relationships:** belongs to conversation and app user; hasOne read state. `[R]`

**Retention:** on user deletion request, mark `removed` then purge with conversation retention; audit IDs only. `[R]`

---

### 2.3 `messenger_group_permissions`

**Purpose:** explicit group role → permission catalogue for requirement 3; server-side enforcement. `[R]`

| Column | Type | Notes |
|---|---|---|
| `id` | `BIGINT UNSIGNED` PK AI | |
| `conversation_id` | `BIGINT UNSIGNED` NOT NULL | FK → conversations |
| `role` | `ENUM('owner','admin','member')` | |
| `permission_key` | `VARCHAR(64) NOT NULL` | e.g. `group.invite`, `group.remove`, `group.rename`, `message.delete_others` |
| `allowed` | `BOOLEAN NOT NULL DEFAULT TRUE` | Explicit deny supported |
| audit columns | As §1 | |

**PK/FK:** PK `id`; FK `conversation_id`. **Unique:** `(conversation_id, role, permission_key)`. **Index:** `(permission_key)`. `[R]`

**Relationships:** belongs to conversation; consulted by policies/services together with `PermissionService`. `[F-project]` / `[R]`

**Retention:** deleted with the conversation. `[R]`

---

### 2.4 `messenger_messages`

**Purpose:** message bodies and delivery/edit/reply metadata. `[R]`

| Column | Type | Notes |
|---|---|---|
| `id` | `BIGINT UNSIGNED` PK AI | Keyset pagination anchor |
| `conversation_id` | `BIGINT UNSIGNED` NOT NULL | FK → conversations |
| `sender_user_id` | `BIGINT UNSIGNED NOT NULL` | Server-resolved sender `[F-project]` |
| `body` | `TEXT NULL` | Message content; nullable for attachment-only messages |
| `reply_to_message_id` | `BIGINT UNSIGNED NULL` | Self-FK → messages; requirement 6 |
| `status` | `TINYINT` | `pending`, `sent`, `edited`, `deleted` — use constants |
| `version` | `UNSIGNED INT NOT NULL DEFAULT 1` | Optimistic concurrency for edits |
| `edited_at`, `deleted_at` | `DATETIME(6) NULL` | |
| `client_request_id` | `CHAR(36) NULL` | Duplicate-submission guard alongside `idempotency_keys` |
| `search_vector` | `TEXT NULL` | Optional generated/normalized text for FULLTEXT if needed `[A]` |
| audit columns | As §1 | |

**PK/FK:** PK `id`; FKs `conversation_id`, `reply_to_message_id`. **Unique:** `(conversation_id, client_request_id)` where non-null. `[R]`

**Indexes:** `(conversation_id, id)` for keyset timeline; `(sender_user_id, createdDateTime)`; `(status, createdDateTime)` for pruning; `FULLTEXT(body)` (or `search_vector`) for message search. `[A]` / `[R]`

**Relationships:** belongs to conversation and sender; `hasMany` attachments, revisions, notifications; `belongsTo` reply parent. `[R]`

**Retention:** delete is tombstone (`status=deleted`) then physical removal by policy; attachments handled in the same job. `[R]`

---

### 2.5 `messenger_message_revisions`

**Purpose:** optional edit history for requirement 7/15; retained only when policy requires it. `[R]`

| Column | Type | Notes |
|---|---|---|
| `id` | `BIGINT UNSIGNED` PK AI | |
| `message_id` | `BIGINT UNSIGNED` NOT NULL | FK → messages |
| `body` | `TEXT NULL` | Previous version content |
| `version` | `UNSIGNED INT NOT NULL` | Version being replaced |
| `edited_by` | `BIGINT UNSIGNED NULL` | Actor user ID |
| `createdDateTime` | `DATETIME(6)` | |

**PK/FK:** PK `id`; FK `message_id`. **Unique:** `(message_id, version)`. **Index:** `(createdDateTime)` for pruning. `[R]`

**Retention:** pruned independently with `revision_retention_days`; legal-hold conversations excluded. `[R]`

---

### 2.6 `messenger_attachments`

**Purpose:** attachment metadata and private-disk location. `[R]`

| Column | Type | Notes |
|---|---|---|
| `id` | `BIGINT UNSIGNED` PK AI | |
| `message_id` | `BIGINT UNSIGNED NULL` | FK → messages; NULL while upload pending |
| `conversation_id` | `BIGINT UNSIGNED` NOT NULL | FK → conversations |
| `uploader_user_id` | `BIGINT UNSIGNED NOT NULL` | |
| `storage_disk` | `VARCHAR(32) NOT NULL DEFAULT 'messenger'` | Private disk |
| `storage_path` | `VARCHAR(512) NOT NULL` | Random generated path, no user-supplied name |
| `original_filename` | `VARCHAR(255) NULL` | Untrusted display string; escape on render |
| `mime_type` | `VARCHAR(128) NOT NULL` | Server-detected |
| `extension` | `VARCHAR(16) NOT NULL` | Allow-list validated |
| `size_bytes` | `BIGINT UNSIGNED NOT NULL` | Size gate |
| `kind` | `ENUM('image','document','audio','video','other')` | |
| `checksum` | `CHAR(64) NULL` | Optional dedupe/integrity |
| `status` | `TINYINT` | `pending`, `attached`, `deleted`, `missing` |
| audit columns / `version` | As §1 | |

**PK/FK:** PK `id`; FKs `message_id`, `conversation_id`. **Unique:** `storage_path`. **Indexes:** `(conversation_id, id)`, `(message_id)`, `(status, createdDateTime)`, `(kind)`. `[R]`

**Relationships:** belongs to message and conversation. `[R]`

**Retention:** delete row and private-disk object in the same prune job; reconciliation for orphans on either side. `[R]`

---

### 2.7 `messenger_read_states`

**Purpose:** per-user read cursors and unread counts. `[R]`

| Column | Type | Notes |
|---|---|---|
| `id` | `BIGINT UNSIGNED` PK AI | |
| `conversation_id` | `BIGINT UNSIGNED` NOT NULL | FK → conversations |
| `app_user_id` | `BIGINT UNSIGNED` NOT NULL | |
| `last_read_message_id` | `BIGINT UNSIGNED NULL` | FK → messages |
| `last_read_at` | `DATETIME(6) NULL` | Read receipt timestamp |
| `unread_count` | `UNSIGNED INT NOT NULL DEFAULT 0` | Maintained server-side |
| audit columns | As §1 | |

**PK/FK:** PK `id`; FKs `conversation_id`, `last_read_message_id`. **Unique:** `(conversation_id, app_user_id)`. **Index:** `(app_user_id, unread_count)`. `[R]`

**Retention:** deleted with conversation/user deletion; no content. `[R]`

---

### 2.8 `messenger_user_preferences`

**Purpose:** per-user/per-conversation settings (mute, notifications, layout). `[R]`

| Column | Type | Notes |
|---|---|---|
| `id` | `BIGINT UNSIGNED` PK AI | |
| `app_user_id` | `BIGINT UNSIGNED` NOT NULL | |
| `conversation_id` | `BIGINT UNSIGNED NULL` | FK → conversations; `0` sentinel for global |
| `key` | `VARCHAR(64) NOT NULL` | |
| `value` | `JSON NULL` | Preferences only, never message bodies |
| audit columns | As §1 | |

**Unique:** `(app_user_id, conversation_id, key)`. **Index:** `(app_user_id)`. `[R]`

---

### 2.9 `messenger_notifications`

**Purpose:** notification fan-out state for unread alerts and realtime delivery. `[R]`

| Column | Type | Notes |
|---|---|---|
| `id` | `BIGINT UNSIGNED` PK AI | |
| `app_user_id` | `BIGINT UNSIGNED` NOT NULL | Recipient |
| `conversation_id` | `BIGINT UNSIGNED` NOT NULL | FK → conversations |
| `message_id` | `BIGINT UNSIGNED NULL` | FK → messages |
| `channel` | `ENUM('in_app','realtime')` | Initial scope; no external push provider |
| `status` | `TINYINT` | `pending`, `sent`, `read`, `failed` |
| `read_at`, `sent_at` | `DATETIME(6) NULL` | |
| audit columns | As §1 | |

**Indexes:** `(app_user_id, status, createdDateTime)`, `(conversation_id, message_id)`. `[R]`

**Retention:** pruned with conversation/message retention; no content in payload. `[R]`

---

### 2.10 `messenger_sync_jobs`

**Purpose:** retryable side effects (notification fan-out, search-index work, retention steps) — **not** a message store. `[R]`

| Column | Type | Notes |
|---|---|---|
| `id` | `BIGINT UNSIGNED` PK AI | |
| `operation` | `VARCHAR(64) NOT NULL` | `notify`, `index_message`, `prune_message`, `prune_attachment` |
| `subject_type`, `subject_id` | `VARCHAR(64)`, `BIGINT UNSIGNED` | Polymorphic local subject |
| `status` | `TINYINT` | `pending`, `retrying`, `completed`, `failed` |
| `attempts` | `SMALLINT UNSIGNED NOT NULL DEFAULT 0` | |
| `next_attempt_at` | `DATETIME(6) NULL` | |
| `last_error_code` | `VARCHAR(64) NULL` | Code only |
| audit columns | As §1 | |

**Indexes:** `(status, next_attempt_at)`, `(subject_type, subject_id)`. `[R]`

---

### 2.11 `messenger_audit_logs`

**Purpose:** security and retention evidence; IDs/outcomes only. `[R]`

| Column | Type | Notes |
|---|---|---|
| `id` | `BIGINT UNSIGNED` PK AI | |
| `actor_user_id` | `BIGINT UNSIGNED NULL` | Server-resolved |
| `action` | `VARCHAR(128) NOT NULL` | e.g. `participant.removed`, `message.purged`, `file.deleted` |
| `subject_type`, `subject_id` | `VARCHAR(64)`, `VARCHAR(64)` | IDs only |
| `result` | `ENUM('success','failure','denied','partial')` | |
| `error_code` | `VARCHAR(64) NULL` | |
| `context` | `JSON NULL` | No bodies, file bytes, tokens or secrets |
| `createdDateTime` | `DATETIME(6)` | Append-only |

**Indexes:** `(actor_user_id, createdDateTime)`, `(action, createdDateTime)`, `(subject_type, subject_id)`. `[R]`

---

### 2.12 Governance tables

#### `messenger_retention_policies`

| Column | Type | Notes |
|---|---|---|
| `id` | `BIGINT UNSIGNED` PK AI | |
| `name` | `VARCHAR(128) NOT NULL` | Unique |
| `applies_to_type` | `ENUM('dm','group','saved','ticket','all')` | |
| `message_retention_days` | `UNSIGNED INT NOT NULL` | |
| `attachment_retention_days` | `UNSIGNED INT NOT NULL` | |
| `revision_retention_days` | `UNSIGNED INT NOT NULL` | |
| `delete_on_conversation_delete` | `BOOLEAN NOT NULL DEFAULT TRUE` | |
| `legal_hold` | `BOOLEAN NOT NULL DEFAULT FALSE` | Overrides all ages |
| `backup_delete_after_days` | `UNSIGNED INT NOT NULL` | Backup window disclosure |
| audit columns | As §1 | |

#### `messenger_deletion_requests`

| Column | Type | Notes |
|---|---|---|
| `id` | `BIGINT UNSIGNED` PK AI | |
| `app_user_id` | `BIGINT UNSIGNED NOT NULL` | |
| `conversation_id` | `BIGINT UNSIGNED NULL` | NULL = all user conversations |
| `requested_by` | `ENUM('user','admin','legal','system')` | |
| `status` | `ENUM('pending','in_progress','completed','failed','partial')` | |
| `delete_requested_at`, `completed_at` | `DATETIME(6) NULL` | |
| `proof_ref` | `VARCHAR(255) NULL` | Audit IDs only |
| audit columns | As §1 | |

**Indexes:** `(status, delete_requested_at)`, `(app_user_id)`. `[R]`

---

## 3. Feature support matrix

| Requirement | Tables involved | Fully local? | Classification |
|---|---|---|---|
| DMs, groups, saved, tickets | conversations, participants, group_permissions | Yes | `[R]` |
| Group admins/roles/permissions | participants, group_permissions + `PermissionService` | Yes | `[F-project]` / `[R]` |
| Add/remove participants | participants | Yes | `[R]` |
| Replies | messages.reply_to_message_id | Yes | `[R]` |
| Edit/delete | messages, message_revisions | Yes | `[R]` |
| Typing | none (ephemeral) | N/A | `[F-doc]` / `[R]` |
| Read receipts / unread | read_states, notifications | Yes | `[R]` |
| Presence | none (ephemeral) | N/A | `[F-doc]` / `[R]` |
| Attachments | attachments + private disk | Yes (bytes on disk) | `[R]` |
| Message search | messages FULLTEXT | Yes | `[A]` / `[R]` |
| Attachment search | attachments indexed columns | Yes | `[R]` |
| Retention | retention_policies, deletion_requests, sync_jobs, audit_logs | Yes | `[R]` |

---

## 4. Backup and deletion implications

| Topic | Decision | Classification |
|---|---|---|
| DB backups contain message bodies | Treat backups as in-scope for retention; document the window in the privacy policy. | `[R]` |
| Filesystem backups contain binaries | Same window; prune job must delete both DB rows and disk objects. | `[R]` |
| Restores | Re-run `messenger:prune` and apply `messenger_deletion_requests` before reopening the app, otherwise deleted content can reappear. | `[R]` |
| Legal hold | `legal_hold=TRUE` excludes conversations from all pruning and physical deletion. | `[R]` |
| Encryption at rest | Recommended for private disk and backups; separate from end-to-end encryption. | `[O]` / `[R]` |
| Dry-run | `--dry-run` reports eligible rows/bytes before any permanent deletion. | `[R]` |

---

## 5. Verification and completion

`[R]` This is a design document only. No migration was created, no schema was changed, and no production data was touched. The schema must be approved before any `messenger_*` table is created in Phase C.
