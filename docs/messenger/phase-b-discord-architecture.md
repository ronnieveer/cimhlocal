# Phase B — Discord-Backed Messenger Architecture

Status: **Phase B planning complete for this document; Phase C implementation NOT started.** This document is read-only architecture validation. No packages were installed, no migrations were created or run, no application code was changed, no Discord guild/channel/thread/message was created, and nothing was committed or pushed.

Source verification date: **2026-11-27**.

Related documents:

- Evidence base and official-source facts: `docs/messenger/discord-architecture-validation.md`
- Chatify source assessment: `docs/messenger/phase-b-chatify-assessment.md`
- Table-level schema: `docs/messenger/phase-b-database-design.md`
- Phased implementation plan: `docs/messenger/phase-b-implementation-plan.md`
- Approval checklist: `docs/messenger/phase-b-decision-summary.md`

Evidence labels (same as the validation report):

- `[F-official]` — documented fact from current official Discord documentation.
- `[F-project]` — fact verified from the inspected repository/configuration.
- `[F-doc]` — documented fact from current official Laravel/Reverb documentation (via Laravel Boost `search-docs`).
- `[A]` — architecture assumption, not a Discord guarantee.
- `[E]` — estimate derived from documented limits plus stated assumptions.
- `[O]` — open question requiring written confirmation before production.
- `[R]` — project recommendation; not Discord approval.

---

## 1. Confirmed project baseline

| Requirement from the Phase B brief | Verified state | Classification |
|---|---|---|
| Laravel 13 | `php artisan --version` reports `Laravel Framework 13.40.0`; `composer.json` requires `laravel/framework ^13.0`. | `[F-project]` |
| PHP 8.4 | `php -v` reports `PHP 8.4.24 (cli)`. | `[F-project]` |
| Vue 3 SPA + Vuetify 3 + Pinia + Vite | `package.json` pins `vue 3.5.46`, `vuetify 3.10.8`, `pinia 3.0.3`, `vite 7.3.8`. | `[F-project]` |
| No Inertia / Tailwind / Livewire | No such entries in `package.json`; no Inertia adapter in Composer dependencies. | `[F-project]` |
| Session authentication and CSRF | `config/auth.php` default guard is `web`; `routes/api.php` uses `web` middleware plus `auth`, `auth.active`, `idempotency` and `can:{action},{subject}`; `resources/js/utils/api.js` sends the `XSRF-TOKEN` cookie as `X-XSRF-TOKEN`. | `[F-project]` |
| Custom ACL | `app/Services/PermissionService.php` and `app/Http/Middleware/CanAction.php`; alias `can` registered in `bootstrap/app.php`. | `[F-project]` |
| Existing AI functionality untouched | AI routes in `routes/api.php` (~lines 521–545), AI models/migrations/services already present. `app/Http/Controllers/Api/AIController.php` uploads to a private disk via `config('ai.attachments.max_size_kb')`; this remains unchanged. | `[F-project]` |
| Existing idempotency infrastructure | `app/Http/Middleware/EnsureIdempotency.php` atomically claims `idempotency_keys` rows for mutating requests; the messenger reuses this table instead of adding a competing idempotency store. | `[F-project]` |
| Current infrastructure | `session.driver=database`, `queue.default=database`, `cache.default=database`, `database.default=mysql`. No `config/broadcasting.php`, no broadcast driver, no `ShouldBroadcast`, Echo, Pusher or Reverb usage in application PHP. | `[F-project]` |
| Legacy tables preserved | `conversations`, `messages`, `tickets`, `attachments`, `customers`, `whatsapp_groups` exist and were counted at `0` rows during investigation. They are **not** repurposed, renamed or dropped. | `[F-project]` |

`[R]` All messenger objects therefore use new `messenger_*` tables (see `phase-b-database-design.md`), new namespaced services, and the existing `web` session/CSRF/ACL middleware stack. No Sanctum installation is required for this task.

---

## 2. End-to-end architecture

### 2.1 Diagram

```mermaid
flowchart LR
    UI[Vue 3 + Vuetify SPA] -->|session cookie + CSRF| API[Laravel API routes]
    API --> AUTH[auth / auth.active / can: ACL]
    AUTH --> SVC[Messenger services<br/>conversation, message, attachment, sync]
    SVC --> META[(MySQL metadata only<br/>messenger_* tables)]
    SVC --> OUT[Outbox / sync jobs<br/>idempotency_keys reuse]
    SVC --> PROV[MessengerProvider contract]
    PROV --> DISC[Discord adapter]
    DISC -->|REST: create/edit/delete/fetch/upload| DAPI[(Discord messages + attachments)]
    DISC -->|Gateway: events / resume| DAPI
    DISC --> INBOX[Event inbox + dedupe]
    INBOX --> SVC
    SVC --> REV[Laravel Reverb]
    REV -->|ID + state events only| UI
    API -.->|on-demand authorized fetch| DAPI
```

### 2.2 Component responsibilities

| Component | Responsibility | Classification |
|---|---|---|
| Vue 3 + Vuetify SPA | Renders conversation list, composer, message timeline, attachment previews, reply UI, search, typing/read/presence indicators. Never receives a bot token or a Discord user token. | `[F-project]` / `[R]` |
| Laravel API layer | Authenticates the session, applies `auth.active` and `can:`, validates requests through Form Requests, resolves organization/user IDs server-side. | `[F-project]` / `[R]` |
| Messenger services | Conversation/participant lifecycle, metadata projections, read states, unread counts, outbox operations, retention orchestration. | `[R]` |
| `MessengerProvider` contract | Provider-neutral operations: create/edit/delete/fetch message, create/list/archive conversation, upload attachment, normalize provider events. Keeps Discord types out of controllers and Vue. | `[R]` |
| Discord adapter | Bot token handling, REST calls, per-bucket and global rate limiting, nonce/idempotency, multipart upload, event normalization, signed-URL refresh, error classification, Gateway heartbeat/resume. | `[R]` |
| Metadata store | IDs, mappings, statuses, cursors, tombstones, audit records. **No message bodies and no attachment binaries as durable history.** | `[R]` |
| Reverb / Echo | Realtime events carrying IDs and state only; content is fetched on demand through Laravel. | `[F-project]` / `[R]` |

### 2.3 Provider boundary rule

`[R]` Controllers and Vue components depend only on the `MessengerProvider` contract and application metadata models. Discord channel IDs, message IDs, thread state and CDN URLs are normalized at the adapter boundary. This keeps the door open to a different provider and prevents Discord-specific assumptions from leaking into the SPA.

---

## 3. Discord resource mapping

### 3.1 Guild and parent-channel topology

`[R]` **One Discord guild is sufficient for the initial pilot** under the assumptions in the validation report §6.1 (one bot, one guild, one logical conversation per active user, no bulk imports). The proposed top-level structure is a small number of parent channels, each acting as a namespace for one conversation type:

| Parent channel (proposed) | Purpose | Storage primitive | Classification |
|---|---|---|---|
| `#app-dm-relay` | Namespace for direct-message relay threads | Private thread per user pair, or a DM channel per pair where a supported Discord-user mapping exists | `[R]` / `[O]` |
| `#app-groups` | Namespace for group conversations | Private thread (type `12`) per group | `[F-official]` / `[R]` |
| `#app-saved` | Namespace for saved / self-chat | Private thread per app user acting as surrogate self-chat | `[R]` / `[O]` |
| `#app-tickets` | Namespace for support tickets | Private thread per ticket | `[R]` |

`[R]` Use **guild private threads** (type `12`) as the default per-conversation store. Group DMs are explicitly rejected as the group primitive: they require `gdm.join` access tokens, are documented as intended for the deprecated GameBridge SDK, and are capped at `10 active` group DMs. `[F-official]`

`[O]` The thread approach assumes Discord will confirm that a bot may use private threads as durable per-conversation stores for an external application whose users may not have Discord accounts, and will confirm the exact active-thread cap. Thread creation requirements (including whether Level 2 boosting or `CREATE_PRIVATE_THREADS` is required for this exact bot flow) are also unconfirmed.

### 3.2 Conversation type mapping

| Application conversation | Discord mapping | Notes | Classification |
|---|---|---|---|
| Direct message | One Discord DM channel per authenticated user pair, **or** one private thread in `#app-dm-relay` when both users are mapped to Discord users. | Create DM returns an existing DM if one exists; bots may be rate limited or blocked when opening many DMs. Unsolicited-DM policy risk remains open. | `[F-official]` / `[O]` |
| Group conversation | One private thread per group in `#app-groups`; bot plus invited members. | Threads allow up to `1,000` members; private threads require invitation or `MANAGE_THREADS` to view/participate. Guild active-thread cap is undocumented. | `[F-official]` / `[O]` |
| Saved messages / self-chat | No dedicated Saved Messages API is documented. Surrogate: one private thread per app user in `#app-saved`, visible only to the bot identity. | Must be confirmed in writing; if rejected, the saved-messages feature cannot be offered on Discord-only storage. | `[F-official]` / `[R]` / `[O]` |
| Support ticket | One private thread per ticket in `#app-tickets`, with metadata linking ticket → thread. | Sensitive-data restrictions (PHI, financial information, other sensitive information) are a hard policy risk. | `[F-official]` / `[O]` |

### 3.3 Conversation lifecycle rules

`[R]` All lifecycle operations go through Laravel services and the provider adapter; no Discord object is created directly from Vue.

| Operation | Laravel-side action | Discord-side action | Classification |
|---|---|---|---|
| Create conversation | Insert `messenger_conversations`, `messenger_participants`, Discord mapping row; outbox op `create_conversation`. | Bot creates DM or private thread; store returned channel/thread ID. | `[R]` |
| Send message | Validate + authorize + claim idempotency + write outbox op; status `pending`. | Bot posts with `nonce`; on successful response store `discord_message_id`, status `sent`. | `[F-official]` / `[R]` |
| Archive conversation | Set `state=archived`, `archived_at`; UI becomes read-only. | Archive thread where permitted; do not attempt bulk sync of archived history up front. | `[F-official]` / `[R]` |
| Restore conversation | Outbox op `unarchive_thread`; set `state=active` only after Discord confirms. | Send message or explicit unarchive; locked threads require `MANAGE_THREADS`. | `[F-official]` / `[R]` |
| Delete conversation | Tombstone + retention job; audit record with IDs only. | Delete thread/messages through authorized adapter call, or clear mapping if deletion is contractually unavailable. | `[F-official]` / `[R]` |

`[F-official]` Only active threads can be manipulated; archived threads are not synced up front by Gateway; thread deletion cannot be recovered by Discord Support. `[O]` Exact attachment behavior after thread deletion remains unconfirmed.

### 3.4 Single guild vs multiple guilds

`[R]` Start with **one guild and one bot identity**. Trigger a documented re-evaluation (not an automatic shard/guild expansion) when any of these are approached:

| Trigger | Documented limit | Classification |
|---|---|---|
| Active threads in the guild | Cap exists, exact number not publicly documented | `[F-official]` / `[O]` |
| Guilds per shard | `2500` max; sharding mandatory at `2500+` | `[F-official]` |
| Thread members | `1000` per thread | `[F-official]` |
| Group DMs | `10 active` (therefore not used) | `[F-official]` |
| Global REST budget | `50 requests/second` per bot | `[F-official]` |
| Gateway outbound | `120 events per connection per 60 seconds` | `[F-official]` |
| Session starts | `1000 IDENTIFY` per 24 hours, global across shards | `[F-official]` |
| Invalid requests | `10,000 per 10 minutes` | `[F-official]` |
| Message Content review | `10,000` unique users who can see the app | `[F-official]` / `[O]` |

Under the pilot assumptions, 20 and 100 concurrent users are defensible; 500 and 1,000 are estimates only and are **not** approved until the active-thread cap, mixed-operation rate-limit headroom and intent-counting rule are confirmed in writing. `[E]` / `[O]` / `[R]`

### 3.5 Discord API constraint checklist

| Constraint addressed | Finding | Classification |
|---|---|---|
| REST API | Create/Edit/Delete/Get Message and thread endpoints express all required operations; Create Message returns the message object; Delete returns `204`. | `[F-official]` |
| Gateway events | Message Create/Update/Delete plus thread events; Resume replays missed events in order and ends with Resumed. | `[F-official]` |
| Private threads | Type `12`; guild-private, invitation or `MANAGE_THREADS` required. | `[F-official]` |
| Parent channels | Four parent namespaces proposed above; parent channel is a routing/ACL namespace, not a content store. | `[R]` |
| Membership and access | Bot must be a member with channel/thread visibility; Laravel ACL remains authoritative. | `[F-official]` / `[F-project]` / `[R]` |
| Bot permissions | `VIEW_CHANNEL`, `READ_MESSAGE_HISTORY`, `SEND_MESSAGES`, `ATTACH_FILES`, `SEND_MESSAGES_IN_THREADS`, `MANAGE_THREADS`, `CREATE_PRIVATE_THREADS`; `MANAGE_MESSAGES` only if deletion of others’ messages is genuinely required. `SEND_MESSAGES` has no effect in threads. | `[F-official]` / `[R]` |
| Archived threads | Read-only in UI by default; on-demand HTTP fetch when authorized; degraded sync label. | `[F-official]` / `[R]` |
| Rate limits | Parse all `X-RateLimit-*` headers; per-bucket limiter keyed by `X-RateLimit-Bucket` plus global limiter; honor `retry_after` / `Retry-After`; never hard-code route limits. | `[F-official]` / `[R]` |
| Message length | Message content up to `2000` characters. | `[F-official]` |
| Attachment size | Default `20 MiB` per file; `25 MiB` maximum Create Message request. | `[F-official]` |
| Message Content Intent | `MESSAGE_CONTENT (1 << 15)` is privileged; missing/unapproved intent closes Gateway with code `4014` and empties content/embeds/attachments/components fields. Functionally required for this design. | `[F-official]` / `[A]` / `[O]` |
| CDN URL expiration | Attachment URLs are signed (`ex`, `is`, `hm`) and expire; they are not durable storage. | `[F-official]` |
| Outage and recovery | No availability warranty; expected disconnects; heartbeat, ACK, RESUME before re-IDENTIFY; circuit breaker and never report false delivery. | `[F-official]` / `[R]` |
| Scaling limits | See §3.4. | `[F-official]` / `[O]` |

---

## 4. Laravel metadata architecture (summary)

`[R]` Full table definitions are in `docs/messenger/phase-b-database-design.md`. The metadata layer provides:

- Conversation lists, participants and organization scoping from `messenger_conversations` / `messenger_participants`.
- Discord IDs and thread state from `messenger_discord_mappings`.
- Message references, delivery/sync state and reply references from `messenger_messages` (no body column).
- Attachment IDs and metadata from `messenger_attachments` (no binary, no durable signed URL).
- Unread counts and read receipts from `messenger_read_states` (Discord read-state API support unresolved `[O]`).
- Preferences from `messenger_user_preferences`.
- Outbox/retry/dead-letter and Gateway cursors from `messenger_sync_jobs`.
- Audit and retention evidence from `messenger_audit_logs`.
- Reuse of the existing `idempotency_keys` table for mutating API replay protection. `[F-project]`

**Metadata-only vs Discord query:**

| Feature | Metadata alone | Requires Discord query |
|---|---|---|
| Conversation list, participant permissions, delivery status, unread counts (from local read cursors), audit/report counts | Yes | No |
| Message pagination (IDs/order/status) | Partial | Yes, for content |
| Message content rendering, edit history, search | No | Yes — no local body store |
| Attachment preview bytes | No | Yes — fresh signed URL from Discord |
| Read receipts from other users | Local only | Unresolved `[O]` |
| Typing / presence | No (ephemeral) | No — Reverb only |

---

## 5. Message lifecycle

### 5.1 Outgoing message flow

`[R]` The brief's nine steps are implemented as follows:

| # | Step | Implementation | Classification |
|---:|---|---|---|
| 1 | Vue sends message | `POST /api/messenger/conversations/{id}/messages` via existing `$api` (session cookie + `X-XSRF-TOKEN`), with a stable client request ID/idempotency key. | `[F-project]` / `[R]` |
| 2 | Authenticate | Existing `auth` + `auth.active` middleware; user resolved server-side. | `[F-project]` |
| 3 | Authorize | `can:{action},{subject}` plus `PermissionService` and conversation-membership check. | `[F-project]` / `[R]` |
| 4 | Validate | Form Request: content length ≤ `2000`, attachment count/size/MIME/extension, reply reference belongs to the same conversation. | `[F-official]` / `[R]` |
| 5 | Durable sync operation | Insert `messenger_sync_jobs` outbox row and `messenger_messages` row with `state=pending`, `client_request_id`, `nonce`; existing `idempotency_keys` claim prevents duplicate submissions. | `[F-project]` / `[R]` |
| 6 | Bot posts | Queue worker dispatches through `MessengerProvider` → Discord adapter; multipart upload when attachments exist; `nonce` supplied for dedupe; per-bucket/global limiter consulted before the call. | `[F-official]` / `[R]` |
| 7 | Discord confirms | Adapter receives the created message object with `discord_message_id`. | `[F-official]` |
| 8 | Record IDs and status | Idempotent upsert sets `discord_message_id`, `state=sent`, `confirmed_at`, attachment IDs; outbox marked complete. | `[R]` |
| 9 | Reverb broadcast | `ShouldBroadcast` event on a private conversation channel carrying IDs and status only; clients re-fetch content through Laravel. | `[F-project]` / `[R]` |

**Delivery rule:** `[R]` Never show `sent`/`delivered` before step 7. Until then the UI shows `queued`, `sending`, `failed` or `retrying`. `[F-official]` Create Message returns a message object on success; therefore confirmation is observable.

### 5.2 State machine

| State | Meaning | Entry | Exit |
|---|---|---|---|
| `pending` | Validated and durably queued; no Discord call attempted yet. | Step 5 | `sending` when worker claims the operation |
| `sending` | Discord request in flight. | Worker claim | `sent` on message object; `failed`/`retrying` on error |
| `sent` | Discord returned a message ID. | Step 7 | `edited`, `deleted` or `archived` |
| `failed` | Terminal failure under retry policy (invalid token, authorization error, dead-letter). | Error classification | Operator resolution or user re-submission |
| `retrying` | Transient failure; backed off with `retry_after`/exponential delay and attempt cap. | 429, 5xx, network, Gateway outage | `sending` or `failed` |

`[R]` `edited` and `deleted` are version/tombstone states derived from Discord events and reconciliation, not local content states.

### 5.3 Idempotency, duplicates and partial failures

| Risk | Design response | Classification |
|---|---|---|
| Double-click / proxy retry | Existing `Idempotency-Key` middleware on mutating routes; `client_request_id` unique per conversation. | `[F-project]` / `[R]` |
| Discord duplicate messages | `nonce` (≤25 characters) with `enforce_nonce`; Discord documents uniqueness checking within the past few minutes. | `[F-official]` / `[R]` |
| Gateway duplicate/missing/out-of-order events | Idempotent upsert keyed by `discord_message_id`; event inbox dedupe by event ID; version/tombstone for edits/deletes; periodic reconciliation by ID. Discord documents eventual consistency and possible duplicate/missing events. | `[F-official]` / `[R]` |
| Bot’s own events echoing back | Tag outbound messages by bot author ID + nonce and skip self-originated events from creating new local messages; reconcile by ID instead. | `[A]` / `[R]` |
| Discord succeeded, Laravel write failed | Reconcile via `client_request_id`/nonce and Discord message ID; upsert metadata idempotently. | `[F-official]` / `[R]` |
| Laravel queued, Discord failed | No Discord ID exists; remain `failed`/`retrying`; never show delivered. | `[R]` |
| Rate limit | Per-bucket and global limiters; honor `retry_after`/`Retry-After`; dead-letter after attempt cap; count invalid requests against the `10,000/10m` budget. | `[F-official]` / `[R]` |

`[O]` Automatic retry of body-bearing operations requires a short-lived encrypted spool. The brief forbids **permanent** local bodies but does not settle transient spooling; written approval is required. If forbidden, remove automatic retry for payload-bearing operations and require explicit user re-submission. `[A]` / `[R]`

### 5.4 Incoming messages and external edits

| Event | Handling | Classification |
|---|---|---|
| Message Create | Normalize, skip self-originated events, upsert `messenger_messages` by `discord_message_id`, broadcast ID-only event. | `[F-official]` / `[R]` |
| Message Update | Compare version/timestamp, update metadata (`edited_at`, version), invalidate cached content, broadcast `message.updated` ID event. | `[F-official]` / `[R]` |
| Message Delete | Write tombstone, mark attachment availability gone, audit IDs only, broadcast `message.deleted`. | `[F-official]` / `[R]` |
| Externally authored message where permitted | Only accepted from authenticated, authorized participants mapped to Discord users; otherwise rejected or shown as unavailable. | `[O]` / `[R]` |
| Gateway resume | Persist `session_id` and last sequence; prefer RESUME over IDENTIFY to protect the `1000/24h` budget. | `[F-official]` / `[R]` |

### 5.5 Discord unavailable

`[R]` Discord is treated as unavailable-by-design:

- Keep outbox rows `pending`/`retrying`; circuit-break the adapter; never invent a message ID or show delivery.
- Continue Gateway heartbeats/ACKs during an open-but-silent outage; resume when possible. `[F-official]`
- Serve cached conversation metadata and clear `unavailable`/`degraded` states to users; history and content fetches return a friendly error.
- Dead-letter after the approved attempt cap; alert operators with IDs and error classes only (no content).
- After recovery, run reconciliation by message ID and sequence cursor before marking the system healthy.

---

## 6. Attachment lifecycle

### 6.1 Supported types and limits

`[F-official]` Default per-file upload is `20 MiB` (potentially higher with Nitro/Boost); maximum Create Message request is `25 MiB`; message content is limited to `2000` characters. `[R]` Validate server-side with extension + MIME + size rules before upload; enforce a conservative application limit at or below the documented default so Nitro-dependent limits are not assumed.

| Type | Handling | Classification |
|---|---|---|
| Images | Multipart upload to Discord; metadata only locally; preview via fresh signed URL. | `[F-official]` / `[R]` |
| PDFs, Office documents | Same path; document preview rendered by the SPA from a fresh authorized URL. | `[R]` |
| Audio | Same path; MIME/extension allow-list. | `[R]` |
| Video | Same path; conservative size gate because `20 MiB` default applies. | `[F-official]` / `[R]` |
| Multiple attachments | Single multipart Create Message where total request ≤ `25 MiB`; otherwise reject with a clear message. | `[F-official]` / `[R]` |

`[O]` Malware scanning: no approved scanner is configured in the project. If scanning is required by policy, it must be an explicit backend step before upload, with its own approval and dependency decision; it is not implied by this architecture.

### 6.2 Upload and retrieval

| Phase | Flow | Classification |
|---|---|---|
| Upload | Laravel validates file, stores it only in a short-lived encrypted spool if approved, adapter sends multipart with the message, Discord returns `discord_attachment_id`, Laravel records metadata only. | `[F-official]` / `[O]` / `[R]` |
| Metadata | `messenger_attachments` stores filename, size, MIME, extension, upload state and `discord_attachment_id`; **no binary and no durable signed URL**. | `[R]` |
| Retrieval | On request, Laravel fetches a fresh Discord message payload through the adapter, extracts the current signed URL, authorizes the requesting app user, and returns a short-lived redirect/proxy response. | `[F-official]` / `[R]` |
| URL expiry | Signed URLs contain `ex`/`is`/`hm`. Expired URLs are refreshed by re-fetching the message; never cached as permanent URLs. | `[F-official]` / `[R]` |
| Edit | Discord requires the `attachments` array to include all retained and new files; omitted files are removed. Laravel must rebuild this list from metadata plus Discord state, not from a stale local URL. | `[F-official]` / `[R]` |
| Delete/retention | Delete through the adapter where available; mark local metadata `missing`/`deleted`; audit IDs only. Exact attachment retention after message/thread/guild deletion or URL expiry is unconfirmed. | `[R]` / `[O]` |

---

## 7. Realtime architecture

### 7.1 Reverb + Echo plan

`[R]` Use Laravel Reverb + Laravel Echo as the realtime layer. Installation command (Phase C only): `php artisan install:broadcasting --reverb`, which installs the required Composer/NPM packages and updates `.env`. `[F-doc]` Private channel authorization callbacks belong in `routes/channels.php`; the existing session/CSRF stack is used rather than Sanctum. `[F-project]` / `[R]`

`[F-doc]` Laravel docs confirm: `ShouldBroadcast` events with `broadcastOn()` returning `PrivateChannel`; Echo `whisper` for client events such as typing; `REVERB_SCALING_ENABLED=true` with a central Redis only for horizontal scaling. Therefore **Redis is not a mandatory dependency for a single Reverb server**. `[F-doc]` / `[R]`

| Realtime need | Mechanism | Persistent store | Payload | Classification |
|---|---|---|---|---|
| New message notification | `ShouldBroadcast` `message.created` on `private-conversation.{id}` | `messenger_messages` row | message ID, conversation ID, sender ID, state | `[R]` |
| Typing indicator | Echo `whisper('typing', …)` on the private conversation channel | None (ephemeral) | user ID + boolean; TTL in client/cache | `[F-doc]` / `[R]` |
| Read receipts | `message.read` on conversation channel | `messenger_read_states` | conversation ID, reader ID, last read message ID | `[R]` |
| Online/offline presence | Presence channel or Echo connection callbacks | None (ephemeral) | user ID + status; no Discord presence intent | `[F-doc]` / `[R]` |
| Conversation updates | `conversation.updated` | `messenger_conversations` | conversation ID + state | `[R]` |
| Attachment completion | `attachment.updated` | `messenger_attachments` | attachment ID + upload state | `[R]` |
| Delivery status | `message.status` | `messenger_messages` | message ID + state + failure class | `[R]` |

**Rules:** `[R]` No message bodies, attachment bytes, signed URLs, tokens or Discord payloads in broadcast events. Events are invalidation signals; the client re-fetches content through an authorized Laravel endpoint. No Pusher or other hosted realtime provider unless a documented technical reason is approved. Redis is introduced only if horizontal Reverb scaling is separately justified and approved.

---

## 8. Security, privacy and retention

### 8.1 Bot token and environment

| Control | Requirement | Classification |
|---|---|---|
| Token storage | Official bot token only; encrypted at rest server-side; injected via server environment/secret store; never in Vue, logs, queue payloads, notifications, screenshots or error responses. | `[F-official]` / `[R]` |
| No personal tokens | Personal Discord user tokens are prohibited. | `[F-official]` / `[R]` |
| Credential rotation | Rotation runbook and immediate revocation on suspected exposure; no credentials in repository or open-source artifacts. | `[F-official]` / `[R]` |
| Environment separation | Distinct bot/application credentials per environment; pilot guild isolated from production. | `[R]` |

### 8.2 Least privilege

`[R]` Grant the bot only the permissions listed in §3.5, avoid `MANAGE_MESSAGES` unless deletion of other authors’ messages is required, and deny `VIEW_CHANNEL` implicitly where visibility is not needed. `[F-official]` Discord permissions are transport visibility only; **application authorization stays in Laravel** (`PermissionService`, policies, `can:` middleware, `auth.active`). `[F-project]` / `[R]`

### 8.3 Gateway and webhook security

| Control | Requirement | Classification |
|---|---|---|
| Gateway | Validate `session_id`/sequence, persist resume state, heartbeat/ACK handling, re-identify budget protection. | `[F-official]` / `[R]` |
| Inbound HTTP/webhooks | If any webhook endpoint is used, verify signature/secret, apply CSRF/session rules as applicable, validate payload schema, rate-limit, and never trust client-supplied user/role IDs. | `[F-project]` / `[R]` |
| Rate limiting | Application-level throttles on messenger endpoints plus adapter-side Discord bucket/global limiters. | `[F-project]` / `[F-official]` / `[R]` |
| Audit logging | IDs, actors, actions, results, timestamps only; no bodies, filenames with sensitive content, tokens, SQL, stack traces or signed URLs. | `[R]` |

### 8.4 Retention, deletion and backups

| Item | Design | Classification |
|---|---|---|
| Data retention | Per-conversation `retention_policy_id`; metadata retained only as long as needed for app functionality/sync/reporting; Discord content governed by its own lifecycle. | `[R]` |
| User deletion | Backend service deletes Discord messages/attachments where applicable through the adapter, writes tombstones and proof records without bodies, and purges local metadata per policy. | `[F-official]` / `[R]` / `[O]` |
| Trigger conditions | Delete API Data when no longer necessary, on user request, on stopping operation, on Discord request, or when law requires. | `[F-official]` |
| Backups | Metadata backups may contain IDs and status only. They must not become a shadow message archive; restore procedures must reconcile with Discord. | `[R]` |
| Privacy disclosure | Privacy policy must describe business conversations stored in Discord, collection/use/sharing/retention and deletion paths. | `[F-official]` / `[R]` |
| Sensitive data | No PHI, financial information or other sensitive information in API Data unless specifically allowed in writing; ticket content is the highest-risk area. | `[F-official]` / `[O]` |
| AI/ML | Existing AI chat tables/services unchanged; Discord message content must not be used for AI/ML training without Discord’s express written permission. | `[F-official]` / `[F-project]` / `[R]` |
| Encryption claim | `[R]` Do **not** claim end-to-end encryption. Ordinary Discord bot messages are accessible to Discord. End-to-end or application-layer encryption would be a separate architecture and feasibility exercise; do not implement in Phase C. | `[R]` |

---

## 9. Validation verdict

`[R]` The architecture is **technically expressible** with documented Discord APIs: REST can create/edit/delete/fetch messages and upload attachments, Gateway can deliver and resume events, private threads can namespace conversations, and Reverb/Echo can provide ID-only realtime updates while Laravel keeps metadata only.

`[R]` The architecture remains **NO-GO for production** until the material `[O]` items are answered in writing by Discord — chiefly: policy permissibility of Discord-only storage, users without Discord accounts, saved-message mapping, exact active-thread cap and durability, attachment retention, Message Content Intent approval/counting, read-state support, sensitive-data exception for tickets, deletion semantics, and event-ordering guidance. See validation report §9.1 for the full numbered list and §9.2 for the conditional-GO gate and narrow design-spike requirements.

`[R]` Phase B ends here. No Discord infrastructure was created and no Phase C work was performed.
