# Discord-Only Messenger Architecture — PRE-PHASE B Validation Report

Status: **PRE-PHASE B validation complete; Phase B and Phase C remain ON HOLD**. This is a documentation-only change. No packages were installed, no migrations were run, no application code or database data was changed, no Discord channels/threads were created, and nothing was committed or pushed.

Source verification date: **2026-11-27**.

Evidence labels used throughout:

- `[F-official]` — documented fact from current official Discord documentation.
- `[F-project]` — documented fact from inspected project files/repository state.
- `[A]` — architecture assumption; not a Discord guarantee.
- `[E]` — estimate derived from `[F-official]` limits plus stated `[A]` assumptions.
- `[O]` — open question requiring written confirmation from Discord.
- `[R]` — recommendation/decision for this project; not Discord approval.

This report **does not claim that Discord has approved this architecture or that the design is policy-cleared**.

Official sources consulted:

- `https://docs.discord.com/llms.txt`
- `https://docs.discord.com/developers/policies/developer-terms-of-service.md`
- `https://docs.discord.com/developers/policies/developer-policy.md`
- `https://docs.discord.com/developers/topics/rate-limits.md`
- `https://docs.discord.com/developers/events/gateway.md`
- `https://docs.discord.com/developers/reference.md`
- `https://docs.discord.com/developers/resources/message.md`
- `https://docs.discord.com/developers/resources/channel.md`
- `https://docs.discord.com/developers/resources/user.md`
- `https://docs.discord.com/developers/topics/threads.md`
- `https://docs.discord.com/developers/topics/permissions.md`
- `https://docs.discord.com/developers/gateway/you-might-not-need-a-privileged-intent.md`
- `https://docs.discord.com/developers/gateway/getting-started-with-privileged-intent-review.md`
- `https://support.discord.com/hc/en-us/articles/4403205878423-Threads-FAQ`

---

## 1. Scope, method, and headline conclusion

| Item | Classification |
|---|---|
| Validate the proposed Discord-only storage direction against current official Discord docs. | `[F-official]` |
| Keep Laravel session auth, Vue 3 + Vuetify SPA, custom ACL, Reverb/Echo, and existing AI chat untouched. | `[F-project]` |
| Do not install Chatify or any package; do not implement Phase B/C. | `[F-project]` / `[R]` |
| Treat all earlier Chatify v2 headless decisions as stale/superseded by the Discord-only direction. | `[F-project]` / `[R]` |
| Separate documented Discord behaviour from project assumptions and estimates. | `[R]` |
| Obtain written Discord confirmation before production go-live. | `[O]` / `[R]` |

**Headline conclusion `[R]`:** the architecture is technically expressible with documented Discord APIs, but it is **NO-GO for production Phase B/C** until the policy, identity, retention, active-thread, attachment, and event-reconciliation questions in §9 are answered in writing by Discord. A narrow design spike may proceed only after that written confirmation and after the intended use is described accurately in App Review.

---

## 2. Architecture diagram and provider boundary

```mermaid
flowchart LR
    UI[Vue 3 + Vuetify SPA] -->|session auth| API[Laravel API]
    API --> ACL[Laravel auth / ACL / policies]
    ACL --> META[(Laravel metadata store<br/>no message bodies<br/>no attachment binaries)]
    ACL --> PROVIDER[MessengerProvider abstraction]
    PROVIDER --> ADAPTER[Discord adapter]
    ADAPTER -->|HTTP: create/edit/delete/fetch/upload| DISCORD[(Discord messages<br/>Discord attachments)]
    ADAPTER -->|Gateway: events / resume| DISCORD
    ADAPTER --> OUTBOX[Outbox + retry<br/>+ dead-letter]
    META --> OUTBOX
    ADAPTER --> REVERB[Laravel Reverb]
    REVERB -->|ID-only realtime events| UI
    API -.->|on-demand authorized fetch<br/>no persistent local copy| DISCORD
```

### 2.1 Responsibility split

| Component | Responsibility | Classification |
|---|---|---|
| Laravel storage adapter | Conversation metadata, participant mapping, app-side ACL mirror, read states, Discord IDs, outbox state, retry/dead-letter records, sync cursors, tombstones, retention jobs, audit logs. Never stores message bodies or attachment binaries as history. | `[R]` |
| Discord adapter | Bot token handling, HTTP calls, Gateway connection/heartbeats/resume, rate-limit buckets, idempotency nonce, event normalization, attachment upload, on-demand content fetch, signed-URL refresh, error classification. | `[R]` |
| Provider abstraction | `MessengerProvider` contract with operations such as create/edit/delete/fetch message, create/list conversation, upload attachment, and normalize provider events. Allows future replacement without leaking Discord types into Laravel/Vue. | `[R]` |
| Reverb/Echo | Application realtime updates carrying IDs and state only, never message bodies or attachment bytes. | `[F-project]` / `[R]` |
| Vue UI | Renders authorized content fetched through Laravel; shows `sending`, `sent`, `failed`, `deleted`, or `unavailable` states. Never receives Discord credentials. | `[F-project]` / `[R]` |

### 2.2 Delivery rule

`[R]` A message is shown as **delivered only after Discord returns the created message object with a Discord `message_id`**. Until then the UI may show only `sending`, `queued`, or `failed`. This follows the documented fact that Create Message returns a message object on success, while Delete Message returns `204`. `[F-official]`

---

## 3. Chatify decision

| Finding | Classification |
|---|---|
| Existing `architecture-audit.md` and `implementation-plan.md` record Chatify v2 headless for standard messaging and Discord only for tickets. Those decisions were written for a hybrid storage model. | `[F-project]` |
| The approved direction under validation is Discord-only storage for DMs, groups, saved messages, and support tickets; Laravel keeps metadata only. | `[F-project]` |
| Chatify v2 persists conversations, messages, and attachment records in its own MySQL `ch_*` tables and emits lifecycle events from those records. | `[F-project]` |
| No clear, maintainable Chatify configuration has been demonstrated that provides standard messaging without local message persistence. | `[F-project]` / `[R]` |
| Installing Chatify would introduce a second content store and conflict with the metadata-only rule. | `[R]` |

**Decision `[R]`:** **do not install Chatify**. Recommend a custom Laravel messenger module behind a provider abstraction. Add a prominent supersession notice to the stale architecture docs rather than rewriting their historical analysis.

---

## 4. Metadata-only schema coverage

No table below stores a message body or attachment binary. `[R]`

| Area | Logical metadata | Notes | Classification |
|---|---|---|---|
| Conversations | `id`, `type` (`dm`, `group`, `saved`, `ticket`), `discord_guild_id`, `discord_channel_id`, `owner_app_user_id`, `state`, `archived_at`, `retention_policy_id` | One logical conversation maps to one Discord DM/private thread/saved-message surrogate. Saved-message mapping is unresolved. | `[R]` / `[O]` |
| Participants | `conversation_id`, `app_user_id`, `discord_user_id?`, `role`, `permission_set_id`, `joined_at`, `removed_at`, `invite_state` | Laravel app identity is authoritative; Discord user ID is optional and only stored with a lawful, documented basis. | `[R]` |
| Roles / permissions | `permission_key`, `scope`, `source=Laravel`, `discord_overwrite_ref?` | Custom ACL remains authoritative server-side. Discord permissions are transport visibility, not application authorization. | `[F-project]` / `[R]` |
| Messages | `id`, `conversation_id`, `discord_message_id`, `discord_channel_id`, `author_app_user_id`, `client_request_id`, `nonce`, `version`, `state` (`pending`, `sent`, `failed`, `edited`, `deleted`), `confirmed_at`, `edited_at`, `deleted_at` | No `body` column. Content is fetched on demand from Discord through the adapter. | `[R]` |
| Attachments | `id`, `discord_attachment_id`, `message_id`, `filename`, `size`, `mime_type`, `upload_state`, `missing_state` | Store metadata only. Do not persist signed URLs long-term; derive from a fresh Discord message payload. | `[R]` |
| Read states | `conversation_id`, `app_user_id`, `last_read_message_id`, `unread_count`, `updated_at` | Stored in Laravel; Discord read-state API support for this use is unresolved. | `[R]` / `[O]` |
| Typing / presence | Ephemeral Reverb/cache entries with TTL; no persistent Discord copy | Bots generally should not use the typing route; it expires after 10 seconds. Presence would require a privileged intent and is not needed. | `[F-official]` / `[R]` |
| Discord refs | `guild_id`, `channel_id`, `thread_id`, `message_id`, `gateway_session_id`, `last_sequence`, `bucket`, `event_id`, `event_type`, `received_at` | Needed for idempotency, resume, and reconciliation. | `[R]` |
| Idempotency | `client_request_id`, Discord `nonce`, `enforce_nonce` flag, unique outbox key | Discord documents `nonce` up to 25 characters and `enforce_nonce` uniqueness checking in the past few minutes. | `[F-official]` / `[R]` |
| Pending / sent / failed | `outbox_id`, `operation`, `status`, `attempts`, `next_attempt_at`, `retry_after`, `last_error_code` | Outbox payload must not be used as a message archive. | `[R]` |
| Retry / dead-letter | `dead_letter_at`, `failure_class`, `operator_note`, `replay_allowed` | Replay only from an authorized client re-submission unless a short-lived encrypted spool is approved. | `[O]` / `[R]` |
| Sync | `last_synced_sequence`, `reconciliation_cursor`, `archived_sync_state`, `last_full_sync_at` | Archived threads are not synced up-front by Gateway. | `[F-official]` / `[R]` |
| Edit / delete | `previous_version`, `new_version`, `tombstone_reason`, `deleted_by_app_user_id` | Edit and delete events may be duplicated, missing, or out of order; reconcile by Discord message ID. | `[F-official]` / `[R]` |
| Retention | `retention_policy_id`, `eligible_at`, `delete_requested_at`, `deleted_at`, `proof_ref` | Deletion is executed through Discord APIs; Laravel records proof without bodies. | `[R]` |
| Audit logs | `actor_app_user_id`, `action`, `target_ids`, `result`, `created_at` | No bodies, filenames with sensitive content, tokens, SQL, stack traces, or signed URLs in logs. | `[R]` |

### 4.1 Transient payload caveat

`[A]` Automatic retry after an outage requires retaining the unsent body/upload somewhere until Discord confirms it. The approved direction forbids **permanent** local body/binary storage, but does not explicitly settle whether a short-lived encrypted spool is allowed.

`[R]` Recommended compromise: a short-lived encrypted outbox spool with a strict TTL, deleted on confirmation or dead-letter, never indexed, never logged, never used for history/search/analytics.

`[O]` If Discord-side review or project policy forbids even transient body/binary spooling, automatic retry of body-bearing operations must be removed and the UI must require explicit user re-submission.

---

## 5. Discord API and policy risks

### 5.1 Policy and permissibility

| Item | Classification |
|---|---|
| API Data means any data obtained through the APIs, including personal data, credentials, and access tokens. | `[F-official]` |
| API Data may be used only for stated functionality and for improvements only when aggregated/de-identified. | `[F-official]` |
| Developer Terms require a compliant privacy policy, user deletion path, prompt update/deletion when no longer necessary, on user request, on stop of operation, on Discord request, or when law requires it. | `[F-official]` |
| Discord may monitor API use, require App Review, and suspend, limit, or terminate APIs at its convenience on notice. | `[F-official]` |
| APIs are provided “as is”; Discord makes no reliability, availability, timeliness, security, or error-free warranty and may change/suspend/discontinue availability at any time. | `[F-official]` |
| Discord may set and enforce limits at sole discretion; using APIs beyond those limits requires express written consent. | `[F-official]` |
| Developer Policy forbids account changes without explicit permission, credential collection, unsolicited DMs, marketing, bypassing privacy/safety/security, mining/scraping, data-broker disclosure, API-data commercialization, and re-identification. | `[F-official]` |
| Developer Policy forbids transmitting API Data containing protected health information, financial information, or other sensitive information unless specifically allowed. | `[F-official]` |
| Developer Policy forbids using message content obtained through APIs to train ML/AI models unless Discord grants express permission. | `[F-official]` |
| The docs do not explicitly authorize using Discord as the sole primary message store for an external Laravel application whose users may not have Discord accounts. | `[O]` |

`[R]` The proposed use must be described accurately in App Review and supported by written confirmation; it must not be presented as an ordinary support bot if it is effectively the application’s entire messenger backend.

### 5.2 Message Content intent

| Item | Classification |
|---|---|
| `MESSAGE_CONTENT (1 << 15)` is a privileged intent controlling `content`, `embeds`, `attachments`, `components`, and `poll` fields across Gateway events and API responses. | `[F-official]` |
| Apps without the intent receive empty values for user-inputted content, with exceptions for app-sent messages, DMs with the app, messages mentioning the app, and message context menu targets. | `[F-official]` |
| Passing an unconfigured/unapproved privileged intent on API v8+ closes the Gateway with code `4014`. | `[F-official]` |
| As of 2026-06-10, review threshold is based on unique users who can see the app across all servers; above `10,000`, review/application is required, with annual reapplication for prior grants. | `[F-official]` |
| The architecture depends on robust access to message bodies and attachment metadata; therefore `MESSAGE_CONTENT` approval is functionally required for most flows. | `[A]` |
| Confirm whether the intended use qualifies for `MESSAGE_CONTENT` approval and whether the threshold counts only Discord-visible users or the application’s external users as well. | `[O]` |

### 5.3 Rate limits and throughput

| Item | Classification |
|---|---|
| Limits are per-route and global, applied to bots/users by authentication. | `[F-official]` |
| Do not hard-code limits; parse headers and respond to 429. | `[F-official]` |
| Headers include `X-RateLimit-Limit`, `X-RateLimit-Remaining`, `X-RateLimit-Reset`, `X-RateLimit-Reset-After`, `X-RateLimit-Bucket`, `X-RateLimit-Global`, and `X-RateLimit-Scope`. | `[F-official]` |
| On 429, use `Retry-After` or `retry_after`; scopes are `user`, `global`, and `shared`. | `[F-official]` |
| Global HTTP limit is `50 requests/second` per bot; unauthenticated requests are IP-limited. | `[F-official]` |
| Invalid-request limit is `10,000 per 10 minutes`; invalid means 401, 403, or 429; shared-scope 429s are not counted. | `[F-official]` |
| Gateway apps can send `120 gateway events per connection per 60 seconds`; exceeding disconnects the app and repeat offenders may lose API access. | `[F-official]` |
| `IDENTIFY` is limited to `1000` calls per 24 hours globally across shards; `RESUME` is excluded; exceeding terminates sessions, resets the bot token, and emails the owner. | `[F-official]` |
| Session start limit object exposes `total`, `remaining`, `reset_after`, and `max_concurrency` (identifies allowed per 5 seconds). | `[F-official]` |
| Each shard supports up to `2500` guilds; apps in `2500+` guilds must shard. | `[F-official]` |
| The application must implement per-bucket and global limiters rather than assuming fixed per-route numbers. | `[R]` |

### 5.4 DMs, groups, saved messages, threads

| Item | Classification |
|---|---|
| Create DM accepts `recipient_id`, returns an existing DM if one exists, and warns against opening many DMs quickly; bots may be rate limited or blocked. | `[F-official]` |
| Create Group DM requires `gdm.join` access tokens, is described as intended for the deprecated GameBridge SDK, and is limited to `10 active group DMs`. | `[F-official]` |
| Discord docs do not define a dedicated Saved Messages API. | `[F-official]` |
| Private threads are type `12`, public threads type `11`; private threads are guild threads visible only to invited users and those with `MANAGE_THREADS`. | `[F-official]` |
| Guilds are capped at an undocumented number of active threads; only active threads can be manipulated; archived threads are not synced up-front by Gateway. | `[F-official]` |
| Sending a message unarchives a thread unless locked; locked threads require `MANAGE_THREADS` for changes. | `[F-official]` |
| Threads FAQ states auto-close defaults to 3 days with 1 hour/24 hours/7 days options, thread deletion cannot be recovered by Support, and threads allow `1,000` members. | `[F-official]` |
| Level 2 server boosting is described for user-facing private thread creation; API creation requirements for this exact bot use need confirmation. | `[F-official]` / `[O]` |
| Use guild private threads for groups/tickets rather than Group DMs; Group DM limits and `gdm.join` make them unsuitable for external app users without Discord accounts. | `[R]` |
| Confirm supported Saved Messages behavior, private-thread API creation requirements, exact active-thread cap, and whether app users without Discord accounts may be represented in threads. | `[O]` |

### 5.5 Attachments, CDN, and retention

| Item | Classification |
|---|---|
| Default per-file upload limit is `20 MiB`; it may be higher based on Nitro or server Boost Tier. | `[F-official]` |
| Maximum Create Message request size is `25 MiB`. | `[F-official]` |
| Attachment CDN URLs are signed and expire; parameters are `ex` (expiry), `is` (issued), and `hm` (signature). | `[F-official]` |
| Standard CDN image endpoints are not signed and do not expire; attachment endpoints are different. | `[F-official]` |
| On message edit, the `attachments` array must contain all retained and new attachments; omitted existing files are removed. | `[F-official]` |
| Exact attachment retention after message delete, thread archive/delete, guild deletion, or CDN URL expiry is not fully documented for this use. | `[O]` |
| Laravel must store attachment metadata only and refresh URLs by fetching a fresh Discord message payload; it must not treat a signed URL as durable storage. | `[R]` |

### 5.6 Edit, delete, ordering, and idempotency

| Item | Classification |
|---|---|
| Create Message returns a message object and fires Message Create. | `[F-official]` |
| Edit Message returns a message object and fires Message Update; only the original author can edit `content`, `embeds`, flags, and components, while others with `MANAGE_MESSAGES` can edit limited flags. | `[F-official]` |
| Delete Message requires `MANAGE_MESSAGES` for other users’ guild messages, returns `204`, and fires Message Delete. | `[F-official]` |
| Bulk Delete is guild-only, requires `MANAGE_MESSAGES`, accepts 2–100 IDs, and will not delete messages older than 2 weeks. | `[F-official]` |
| Discord operates eventually consistent; client actions can be non-serialized and may execute in any order, if at all. Events may never be sent, be sent exactly once, or be sent up to N times; clients should be as idempotent as possible. | `[F-official]` |
| Gateway Resume replays missed events in order and ends with Resumed; this does not remove the broader eventual-consistency caveat. | `[F-official]` |
| Reconcile by Discord `message_id`, `client_request_id`, and `nonce`; use version/tombstone records for edit/delete. | `[R]` |

### 5.7 Bot permissions and security

| Item | Classification |
|---|---|
| Relevant permissions include `VIEW_CHANNEL`, `READ_MESSAGE_HISTORY`, `SEND_MESSAGES`, `ATTACH_FILES`, `MANAGE_MESSAGES`, `MANAGE_THREADS`, `CREATE_PRIVATE_THREADS`, and `SEND_MESSAGES_IN_THREADS`. | `[F-official]` |
| Denying `VIEW_CHANNEL` implicitly denies other channel permissions; denying `SEND_MESSAGES` implicitly denies `MENTION_EVERYONE`, TTS, `ATTACH_FILES`, and `EMBED_LINKS`. | `[F-official]` |
| In threads, `SEND_MESSAGES` has no effect; `SEND_MESSAGES_IN_THREADS` is required. | `[F-official]` |
| Private threads require invitation or `MANAGE_THREADS` to view/participate. | `[F-official]` |
| Developer credentials must be treated as Discord confidential information and kept encrypted; credentials may not be embedded in open-source projects. | `[F-official]` |
| Bot token must remain server-side, encrypted at rest, never in Vue, logs, queue payloads, screenshots, or error messages. | `[R]` |
| Grant the bot least privilege; do not grant `MANAGE_MESSAGES` unless deletion of other authors’ messages is genuinely required. | `[R]` |

### 5.8 Outages and restrictions

| Item | Classification |
|---|---|
| Gateway disconnects are semi-regular and expected; clients must heartbeat, handle ACK loss/zombied connections, resume with `session_id` and sequence, and re-identify otherwise. | `[F-official]` |
| During a service outage where the connection remains open, continue heartbeats and ACKs; the Gateway will eventually respond and issue a session. | `[F-official]` |
| Discord may monitor, require App Review, suspend/limit/terminate APIs, and disclaims availability/reliability. | `[F-official]` |
| Repeated invalid requests can cause temporary Cloudflare restrictions; support may be contacted for increased global limits. | `[F-official]` |
| Treat Discord as an unavailable-by-design dependency: application metadata and queued state must survive outages without showing false delivery. | `[R]` |

---

## 6. Scale assessment: 20, 100, 500, and 1,000 concurrent users

### 6.1 Assumptions used for estimates

| ID | Assumption | Classification |
|---|---|---|
| A1 | One Discord guild, one bot identity, one logical conversation per active user, mapped to one DM or private thread. | `[A]` |
| A2 | Each active user sends one message per minute while active. Reads, typing, and presence are served by Laravel/Reverb and do not call Discord. | `[A]` |
| A3 | No bulk history import, no mass DM, and no unsolicited Discord contact. | `[A]` |
| A4 | Attachment uploads are occasional; each additional upload consumes the same global HTTP budget. | `[A]` |
| A5 | “Concurrent users” is not the same as “unique users who can see the app”; the documented intent threshold uses the latter. | `[F-official]` / `[A]` |

### 6.2 Documented numeric limits used

| Limit | Value | Classification |
|---|---|---|
| Global HTTP requests per bot | `50/second` | `[F-official]` |
| Invalid requests | `10,000 per 10 minutes` (~16.7/s if all invalid) | `[F-official]` |
| Gateway outbound events per connection | `120 per 60 seconds` | `[F-official]` |
| `IDENTIFY` calls | `1000 per 24 hours`, global across shards, `RESUME` excluded | `[F-official]` |
| Session `max_concurrency` | Returned by `Get Gateway Bot`; identifies allowed per 5 seconds | `[F-official]` |
| Guilds per shard | `2500` max; sharding mandatory at `2500+` | `[F-official]` |
| Thread members | `1000` | `[F-official]` |
| Group DMs | `10 active` | `[F-official]` |
| MESSAGE_CONTENT review threshold | `10,000` unique users who can see the app | `[F-official]` |
| Attachment upload | `20 MiB` default per file; `25 MiB` max request | `[F-official]` |
| Active threads per guild | Capped, but exact number not documented | `[F-official]` / `[O]` |

### 6.3 Scenario model

Under A2, outbound Create Message calls are `users / 60` requests/second. `[E]`

| Concurrent users | Estimated Create Message calls/s `[E]` | Documented limits still satisfied `[F-official]` | Binding risk | Classification |
|---:|---:|---|---|---|
| 20 | ~0.33 | Well below 50 req/s, 120 Gateway sends/60s, 1000 IDENTIFY/24h, 2500 guilds/shard, 1000 thread members, 10,000 intent users. | Active-thread cap unknown; policy/identity questions unresolved. | `[E]` / `[O]` |
| 100 | ~1.67 | Same as above. | Same; one private thread per active user is plausible but unconfirmed against guild active-thread cap. | `[E]` / `[O]` |
| 500 | ~8.33 | Still below 50 req/s if no extra Discord calls; 500 active threads within the documented 1000-member-per-thread limit. | Active-thread cap unknown; attachment/fetch/edit/delete calls reduce the 50 req/s headroom; group DM path invalid. | `[E]` / `[O]` |
| 1,000 | ~16.67 | Still mathematically below 50 req/s under A2; 1000 thread members is the documented per-thread cap, not guild active-thread cap. | Guild active-thread cap could bind at 1000 active threads; any extra calls or retries approach the invalid-request threshold; written confirmation required. | `[E]` / `[O]` |

### 6.4 Scale conclusion

`[R]` 20 and 100 concurrent users are the defensible initial target **only after policy/identity confirmation**. 500 and 1,000 users are not approved by this report; they require written confirmation of the active-thread cap, rate-limit headroom for mixed operations, and the intent-review counting rule. Group DMs cannot be used as the group primitive because they are capped at 10 active group DMs and require `gdm.join` access tokens.

---

## 7. Failure, retry, and reconciliation design

| Failure | Documented behaviour | Design response | Classification |
|---|---|---|---|
| Discord HTTP unavailable | No availability warranty; API may be suspended/limited. | Keep outbox `pending`; circuit-break; show `queued`/`sending`, never `sent`; retry with backoff. | `[F-official]` / `[R]` |
| Gateway disconnect | Expected; resume or re-identify; ACK loss means zombied connection. | Persist `session_id` and last sequence; prefer RESUME; reconnect with `resume_gateway_url`; rate-limit re-identification to protect the 1000/24h budget. | `[F-official]` / `[R]` |
| Rate limit | 429 with `retry_after`/`Retry-After`; per-bucket and global limits. | Per-bucket limiter keyed by `X-RateLimit-Bucket`; global limiter; honor retry delay; no hard-coded route limits; dead-letter after policy limit. | `[F-official]` / `[R]` |
| Invalid request storm | 401/403/429 count toward 10,000/10m; shared-scope 429s do not. | Stop on invalid token; pre-check permissions; never replay known-invalid requests; log invalid-rate metrics without bodies. | `[F-official]` / `[R]` |
| Failed attachment upload | Multipart upload can fail independently of message creation. | Do not mark message sent; retain only short-lived encrypted spool if approved; ask user to retry if spool is prohibited. | `[F-official]` / `[O]` / `[R]` |
| Duplicate/out-of-order events | Events may be missing, once, or N times; actions may be non-serialized. | Idempotent upsert by `discord_message_id`; `client_request_id`/nonce dedupe; version/tombstone for edits/deletes; periodic reconciliation by ID. | `[F-official]` / `[R]` |
| Archived thread | Only active threads can be manipulated; archived threads not synced up-front. | Treat archived as read-only in UI; unarchive only when allowed; fetch history by HTTP when authorized; label degraded sync. | `[F-official]` / `[R]` |
| Deleted message/thread | Delete fires event; thread deletion cannot be recovered by Support. | Write tombstone; remove attachment availability; audit deletion; no local recovery promise. | `[F-official]` / `[R]` |
| Missing attachment / expired signed URL | Attachment URLs are signed and expire. | Re-fetch message from Discord to refresh URL; if still missing, show `unavailable`; never fabricate or persist a binary copy. | `[F-official]` / `[R]` |
| Partial failure: Discord succeeded, Laravel write failed | Discord returns message object; events may be lost. | Reconcile using `client_request_id`/nonce and Discord message ID; write metadata idempotently. | `[F-official]` / `[R]` |
| Partial failure: Laravel queued, Discord failed | No Discord message ID exists. | Keep `pending`/`failed`; retry per policy; never show `delivered`. | `[R]` |
| Intent not approved | Gateway closes with 4014; content fields empty. | Fail closed for message-content features; show configuration/degraded state; do not silently display empty content as valid. | `[F-official]` / `[R]` |

---

## 8. Security, privacy, and data-retention model

| Control | Classification |
|---|---|
| Authentication remains Laravel session auth; organization/user IDs are resolved server-side and never trusted from the client. | `[F-project]` / `[R]` |
| Authorization remains Laravel policies/gates/middleware; Discord thread membership does not replace application ACL. | `[F-project]` / `[R]` |
| Bot token and any OAuth credentials are encrypted at rest, server-side only, never exposed to Vue, logs, queue payloads, notifications, or error responses. | `[F-official]` / `[R]` |
| API Data, including metadata derived from Discord, is encrypted at rest and access-controlled. | `[F-official]` / `[R]` |
| Privacy policy must describe collection, use, sharing, retention, and user deletion for Discord-derived data. | `[F-official]` |
| User deletion path must trigger Discord message/attachment deletion where applicable and record proof without bodies. | `[F-official]` / `[R]` |
| Delete API Data when no longer necessary, on user request, on stop of operation, on Discord request, or when law requires it. | `[F-official]` |
| On termination, immediately stop API use and delete cached/stored API Data. | `[F-official]` |
| No API Data containing PHI, financial information, or other sensitive information unless specifically allowed in writing. | `[F-official]` / `[R]` |
| Do not use Discord message content for AI/ML training unless Discord grants express written permission; preserve existing AI chat tables and behavior unchanged. | `[F-official]` / `[F-project]` / `[R]` |
| Do not re-identify Discord users, disclose API Data to data brokers, commercialize API Data, scrape/mine Discord, send unsolicited DMs, or collect credentials. | `[F-official]` / `[R]` |
| Logs and audit records contain IDs and outcomes only; no message bodies, attachment bytes, signed URLs, tokens, SQL, or stack traces. | `[R]` |
| Least-privilege Discord permissions; avoid `MANAGE_MESSAGES` unless required for deletion of others’ messages. | `[F-official]` / `[R]` |
| Scheduled retention jobs must execute through the backend provider adapter after auth/authorization/validation, then log result. | `[R]` |

---

## 9. Open questions, go/no-go recommendation, and documentation supersession

### 9.1 Questions requiring written confirmation from Discord

| # | Question | Classification |
|---:|---|---|
| 1 | Is using Discord as the sole primary message store for an external Laravel application a permitted use under the Developer Terms/Policy, and under what App Review description? | `[O]` |
| 2 | May application users without Discord accounts participate in DMs/private threads through a bot acting on their behalf, and what explicit consent/authorization is required? | `[O]` |
| 3 | Is there a supported Saved Messages API for a bot/app, and may a bot create/use a per-user self-DM surrogate? | `[O]` |
| 4 | What is the exact maximum number of active threads per guild for this app, how does it vary, and can it be raised by written consent? | `[O]` |
| 5 | Are private threads approved as durable per-conversation stores for years, including archived retrieval and deletion semantics? | `[O]` |
| 6 | What is the signed attachment CDN URL lifetime and supported refresh mechanism outside official clients? | `[O]` |
| 7 | What happens to attachments after message edit/delete, thread archive/delete, guild deletion, or URL expiry, and is any retention guarantee provided? | `[O]` |
| 8 | What permissions/intents are required for private-thread content when participants are app users rather than Discord users, and does `MESSAGE_CONTENT` approval cover this use? | `[O]` |
| 9 | How does the `10,000` unique-user threshold count external app users who cannot see the app on Discord? | `[O]` |
| 10 | What supported API exposes read state for private threads, if any? | `[O]` |
| 11 | What is the required deletion semantics for “delete my data” when bot-authored messages represent an external user’s content? | `[O]` |
| 12 | Are support-ticket workloads with potentially sensitive customer data categorically disallowed under Developer Policy §16, and is any written exception available? | `[O]` |
| 13 | Can Discord provide more precise event ordering/duplicate guidance than the eventual-consistency section, or must the application rely solely on idempotent reconciliation? | `[O]` |
| 14 | May bots initiate the specific DM flow proposed here without violating the unsolicited-DM rule, given that initiation occurs through an external app action? | `[O]` |
| 15 | What is the written process and eligibility for increased global request limits and active-thread limits beyond documented defaults? | `[O]` |

### 9.2 Go/no-go recommendation

`[R]` **NO-GO for production Phase B/C at this time.**

Reasons:

1. `[O]` Core policy/permissibility is unconfirmed for Discord-only storage and users without Discord accounts.
2. `[O]` Saved messages, group mapping, read state, and exact active-thread capacity are unresolved.
3. `[O]` Attachment retention/deletion and signed-URL behavior are not sufficiently guaranteed for a primary store.
4. `[F-official]` Sensitive-data and AI-training restrictions directly affect support tickets and the existing AI chat area.
5. `[F-official]` Discord disclaims availability/reliability and may suspend/limit APIs; this is acceptable only with explicit failure design and user-facing degraded states.
6. `[R]` The metadata-only model is sound, but the transient retry-payload question must be settled before implementation.

`[R]` Conditional GO may be considered only after all material `[O]` items are answered in writing, the use case is reviewed/approved where required, and a narrow design spike validates: one private-thread conversation, one attachment upload, one edit, one delete, one gateway resume, one rate-limit response, and one user-deletion flow.

### 9.3 Documentation supersession

`[R]` The following earlier decisions are superseded by this report:

- `docs/messenger/architecture-audit.md`: Chatify v2 headless for standard messaging and the hybrid Laravel/Discord split.
- `docs/messenger/implementation-plan.md`: “Final architecture” rows and phases that install Chatify or place standard message bodies in Laravel/Chatify storage.

A short notice has been added at the top of each affected document pointing to this report. Historical analysis remains for audit trail only and must not be used as the current implementation plan.

### 9.4 Stop condition

`[R]` PRE-PHASE B is complete with this report. Phase B/C has **not** started. No package installation, migration, database change, Discord channel/thread creation, application code change, commit, or push was performed.
