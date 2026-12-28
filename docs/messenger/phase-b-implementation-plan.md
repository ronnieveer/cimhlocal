# Phase B — Messenger Implementation Plan (Phase C Sequence)

Status: **plan only. Phase C is NOT authorized and has NOT started.** This document does not install packages, create migrations, modify application code, configure Discord infrastructure, or create Discord channels/threads. No commits or pushes were made.

Source verification date: **2026-11-27**.

Companion documents:

- Architecture and lifecycles: `docs/messenger/phase-b-discord-architecture.md`
- Schema design: `docs/messenger/phase-b-database-design.md`
- Chatify decision: `docs/messenger/phase-b-chatify-assessment.md`
- Approval checklist: `docs/messenger/phase-b-decision-summary.md`
- Evidence base: `docs/messenger/discord-architecture-validation.md`

---

Evidence labels: `[F-doc]` = current official Laravel/Reverb documentation; `[F-project]` = verified repository state; `[F-official]` = official Discord documentation; `[A]` = assumption; `[E]` = estimate; `[O]` = open question; `[R]` = project recommendation.

---

## 1. Guiding constraints

| Constraint | Effect on the plan | Classification |
|---|---|---|
| Discord-only authoritative content store | No `ch_messages`, no local body/binary history, no search index of content; every content read goes through the adapter. | `[R]` |
| Preserve existing SPA and auth | Use existing Vue 3 + Vuetify 3 + Pinia + Vite, session auth, CSRF, `PermissionService`, `can:` middleware. No Inertia, Tailwind, Livewire, Sanctum-for-this-task, or second realtime provider. | `[F-project]` / `[R]` |
| Redis not mandatory | Single Reverb server needs no Redis; Redis only for separately approved horizontal scaling. | `[F-doc]` / `[R]` |
| Existing AI functionality untouched | No changes to AI routes, models, migrations, services or attachment handling. | `[F-project]` / `[R]` |
| Legacy tables untouched | New `messenger_*` tables only; never repurpose/drop `conversations`, `messages`, `tickets`, `attachments`, `customers`, `whatsapp_groups`. | `[F-project]` / `[R]` |
| Phase B is read-only | All work below is future Phase C work gated on explicit approval. | `[R]` |

---

## 2. Phase C sequence and exit criteria

### Phase C0 — Approvals and Discord confirmation (**hard blocker**)

| Task | Exit criterion |
|---|---|
| Obtain written answers to the material `[O]` items (see `phase-b-decision-summary.md`) from Discord support/review. | Written record filed in `docs/messenger/`. |
| Decide transient encrypted spool: allowed or forbidden. | Written project decision; retry design fixed accordingly. |
| Confirm the intended use is described accurately to Discord (not presented as an ordinary support bot if it is the whole messenger backend). | App Review submission or written confirmation. |
| Approve Message Content Intent application and identify who owns the Discord developer account. | Intent approved or production deferred. |
| Approve new dependencies and infrastructure (bot, guild, channels, Reverb/Echo, queue worker). | Explicit user approval. |

**No code is written in C0.**

### Phase C1 — Foundations

| Task | Detail |
|---|---|
| Configuration | New `config/messenger.php`: provider selection, feature flags (`messenger.enabled`, `messenger.attachments.enabled`), limits, retry policy, retention defaults, bot connection settings. Secrets from environment only. |
| Encryption | Use Laravel’s encrypter for any stored credential and any approved transient spool; key rotation runbook. |
| Provider contract | `App\Contracts\MessengerProvider` with create/edit/delete/fetch message, conversation lifecycle, attachment upload, event normalization. |
| Models/migrations | Create `messenger_*` tables from `phase-b-database-design.md` only after schema approval. No legacy table changes. |
| Idempotency reuse | Wire messenger mutations to the existing `EnsureIdempotency` middleware and `idempotency_keys` table. `[F-project]` |
| Exit criteria | Tests prove schema has no body/binary columns; existing test suite shows no new failures against the documented baseline; ACL/auth routes unchanged. |

### Phase C2 — Discord adapter and synchronization worker

| Task | Detail |
|---|---|
| REST client | Implement through Laravel HTTP client where possible; per-bucket limiter keyed by `X-RateLimit-Bucket`, global limiter, `retry_after`/`Retry-After` handling, no hard-coded route limits. `[F-official]` |
| Nonce/idempotency | `nonce` ≤25 characters, `enforce_nonce`, paired with `client_request_id` and outbox key. `[F-official]` |
| Outbox worker | Queue worker processes `messenger_sync_jobs` with attempt caps, backoff, circuit breaker, dead-letter. |
| Gateway process | Long-running daemon: heartbeat/ACK, `session_id` + sequence persistence, RESUME before IDENTIFY, event inbox dedupe, self-originated event suppression. `[F-official]` |
| Reconciliation job | Periodic ID-based reconciliation of pending/sent/edited/deleted states and archived-thread metadata. |
| Exit criteria | Sandbox-guild test proves send → confirm → ID record, edit/delete event dedupe, rate-limit backoff, Gateway resume, and outage behaviour without false delivery. |

### Phase C3 — Metadata services and API

| Task | Detail |
|---|---|
| Conversation service | Create/list/archive/restore/delete, participant management, permission checks through `PermissionService`/policies. |
| Message service | Validation (≤2000 characters, reply reference, attachments), outbox creation, state transitions, ID-only pagination. |
| Attachment service | Server-side MIME/extension/size validation, upload through adapter, metadata rows, on-demand fresh signed URL retrieval. |
| Read-state service | Local cursors, unread counts, read receipts; Discord read-state parity explicitly unresolved. `[O]` |
| API controllers/Form Requests | Session auth + CSRF + `auth.active` + `can:`; reuse existing `$api` client conventions. `[F-project]` |
| Exit criteria | Feature tests cover authorization denial, invalid payloads, idempotent replay, pagination by ID, and “no content in DB” assertions. |

### Phase C4 — Realtime integration

| Task | Detail |
|---|---|
| Install broadcasting | `php artisan install:broadcasting --reverb` (installs Composer/NPM packages and `.env` values). `[F-doc]` |
| Channel authorization | Define private/presence channels in `routes/channels.php` using existing authenticated user and messenger membership/ACL checks. `[F-doc]` / `[F-project]` |
| Events | ID-and-state-only `message.created`, `message.status`, `message.updated`, `message.deleted`, `conversation.updated`, `attachment.updated`, `message.read`. |
| Echo client | Configure Echo against Reverb with the app’s session/CSRF-aware authorizer; no Pusher account. |
| Ephemeral state | Typing via Echo `whisper`; presence via presence channel/connection callbacks; TTL-based client state. `[F-doc]` |
| Exit criteria | Browser test proves realtime events trigger re-fetch, unauthorized users cannot subscribe, and no event payload contains content or signed URLs. |

### Phase C5 — Frontend (Vue 3 + Vuetify 3)

| Task | Detail |
|---|---|
| Conversation list | WhatsApp-style list using existing Vuetify components and app spacing/typography. |
| Conversations | DM, group, saved messages and ticket views, all driven by application conversation IDs. |
| Composer | Message input, reply action, multiple attachments with previews, sending/sent/failed/retrying states. |
| Search | Metadata filters locally; content search issued through Laravel → Discord; results rendered from authorized fetch. |
| Realtime UI | Typing, read receipts, presence, delivery status, conversation updates. |
| Responsive | Desktop, laptop, tablet and mobile layouts consistent with existing app conventions. |
| Exit criteria | Playwright E2E for send/reply/attachment/error/authorization flows; console and network checks clean; no Discord branding required for users. |

### Phase C6 — Retention, deletion, administration and reporting

| Task | Detail |
|---|---|
| Retention jobs | Policy-driven metadata pruning and Discord deletion through the adapter; dry-run mode first. |
| User deletion | Backend service triggers Discord deletion where available, writes tombstone/proof, purges metadata. `[F-official]` / `[O]` |
| Admin tools | Operator view of outbox/dead-letter state, retry controls, audit search — IDs and outcomes only. |
| Reporting | Counts/status aggregates from metadata; no message bodies in reports. |
| Exit criteria | Dry-run report reviewed; deletion flow verified in sandbox; audit records contain no sensitive payloads. |

### Phase C7 — Pilot and rollout

| Task | Detail |
|---|---|
| Sandbox guild pilot | Small authorized user group; monitor Discord rate-limit headers, Gateway stability, invalid-request count, active-thread count. |
| Load validation | Re-run 20/100 user scenarios; treat 500/1,000 as unapproved until active-thread cap and headroom are confirmed. `[E]` / `[O]` |
| Feature flag rollout | Enable per environment/tenant; keep kill switch. |
| Exit criteria | Written go-live approval after pilot evidence review. |

---

## 3. Dependencies and installation order

**Nothing in this section has been installed.** All installation requires explicit approval and occurs only in Phase C.

| Order | Dependency | Purpose | Installation | Status / constraint |
|---:|---|---|---|---|
| 1 | Discord application + official bot | REST/Gateway access | Discord Developer Portal configuration by owner | No user token; encrypted server-side credential; pending approval `[O]` |
| 2 | HTTP client for REST | Send/fetch messages, upload attachments | Prefer existing `Illuminate\Support\Facades\Http` (already available in Laravel 13) `[F-project]` | Avoid new package unless a documented need is approved |
| 3 | WebSocket/Gateway client | Long-lived Gateway connection | Choose after compatibility review; candidate library must match PHP 8.4 / Laravel 13 | Not installed in Phase B; separate approval `[R]` |
| 4 | Reverb + Echo | Realtime events | `php artisan install:broadcasting --reverb` `[F-doc]` | No Pusher, no mandatory Redis; approval required |
| 5 | `messenger_*` migrations | Metadata tables | Artisan migration after schema approval | No migrations in Phase B |
| 6 | Queue worker | Outbox/Gateway jobs | Existing `database` queue driver `[F-project]` | Add supervisor/process management in deployment, not in Phase B |

Explicitly **not** installed for this task: Chatify, Sanctum, Inertia, Tailwind, Livewire, a hosted realtime provider, or a Redis service as a mandatory dependency.

---

## 4. Discord bot configuration requirements (Phase C)

| Requirement | Detail | Classification |
|---|---|---|
| Official bot | Create application and bot in Discord Developer Portal; store token encrypted server-side. Never a personal user token. | `[F-official]` / `[R]` |
| Privileged intent | Enable and apply for `MESSAGE_CONTENT (1 << 15)`; unapproved intent closes Gateway with `4014` and empties content fields. | `[F-official]` |
| Guild | One dedicated guild initially; parent channels for DM relay, groups, saved messages, tickets. Do not create during Phase B. | `[R]` |
| Permissions | `VIEW_CHANNEL`, `READ_MESSAGE_HISTORY`, `SEND_MESSAGES`, `ATTACH_FILES`, `SEND_MESSAGES_IN_THREADS`, `MANAGE_THREADS`, `CREATE_PRIVATE_THREADS`; `MANAGE_MESSAGES` only if deletion of others’ messages is genuinely required. | `[F-official]` / `[R]` |
| Thread rules | Private threads (type `12`) per conversation; archived threads treated read-only; active-thread cap unconfirmed. | `[F-official]` / `[O]` |
| Rate limits | Honour all `X-RateLimit-*` headers and 429 responses; global 50 req/s; invalid-request budget 10,000/10m. | `[F-official]` |
| Attachment limits | ≤20 MiB default per file, ≤25 MiB per request; signed CDN URLs refreshed on demand. | `[F-official]` |
| Environment isolation | Separate bot/guild per environment; production credentials never in development. | `[R]` |
| App Review | Accurate description of Discord-only messenger storage and non-Discord app users. | `[O]` / `[R]` |

---

## 5. Backend / frontend implementation sequence

```
C0 approvals
  └─ C1 config + provider contract + migrations + idempotency reuse
       └─ C2 Discord adapter + outbox worker + Gateway process
            └─ C3 metadata services + API
                 └─ C4 Reverb/Echo + channel authorization
                      └─ C5 Vue/Vuetify UI
                           └─ C6 retention + deletion + admin/reporting
                                └─ C7 sandbox pilot → gated rollout
```

`[R]` Each phase keeps the app fully working: the messenger is behind `messenger.enabled`, so a disabled flag leaves all existing routes, AI features, ACL and legacy tables exactly as today.

---

## 6. Testing strategy

| Layer | Tests | Classification |
|---|---|---|
| Schema guard | Assert no `messenger_messages.body/content`, no attachment binary/path/URL columns; assert legacy tables unchanged. | `[R]` |
| Unit | Provider contract with a fake Discord adapter; rate-limit limiter, nonce generation, event dedupe, state transitions, validation rules. | `[R]` |
| Feature | Authenticated API tests: create/list/archive conversation, send/reply/edit/delete, attachment metadata, unread counts, idempotent replay, ACL denial, CSRF enforcement, `auth.active` denial. | `[F-project]` / `[R]` |
| Integration (sandbox) | Real Discord bot in isolated guild: one conversation, one attachment, one edit, one delete, one Gateway resume, one 429 response, one user-deletion flow. | `[F-official]` / `[R]` |
| Failure injection | Discord unavailable, 5xx, invalid token, expired CDN URL, duplicate/out-of-order events, partial Discord-success/Laravel-failure. | `[F-official]` / `[R]` |
| Realtime | Private-channel authorization success/denial; event payload contains IDs only; typing whisper; presence. | `[F-doc]` / `[R]` |
| Frontend E2E | Playwright: send, reply, attach, validation error, failed-send retry, search, responsive layout, console/network error checks. | `[F-project]` / `[R]` |
| Regression | Run `php artisan test`, `npm run lint`, `vendor/bin/pint --dirty --format agent`. Note: Phase A baseline had **6 pre-existing PHPUnit failures**; new failures must be zero relative to that baseline. | `[F-project]` |
| Security/audit | No token in logs/queue payloads/events; audit rows contain IDs/outcomes only; no secrets in committed files. | `[R]` |

`[R]` Tests must use factories/seeders where models are added; no production data is used. Discord calls in automated tests use a sandbox guild or a fake adapter — never production content.

---

## 7. Rollback plan

| Step | Action |
|---|---|
| 1 | Set `messenger.enabled=false` (kill switch); messenger routes return a friendly unavailable response. |
| 2 | Stop messenger queue workers and the Gateway process; stop Reverb if it was added solely for messenger. |
| 3 | Revert frontend build to the previous commit/artifact; existing app modules unaffected. |
| 4 | Remove the Discord bot from the guild and revoke/rotate its token if rollback is permanent. |
| 5 | Metadata: keep `messenger_*` tables inert for investigation, or drop **only** `messenger_*` tables after explicit approval. Never touch legacy tables. |
| 6 | Content: Discord messages/attachments remain in Discord unless the approved deletion job runs; communicate this explicitly — rollback is not a content purge. |
| 7 | Re-run regression tests and confirm session auth, ACL, AI chat and legacy tables unchanged. |

`[R]` Rollback is designed to be non-destructive: no local message bodies exist to clean up, which removes the largest rollback hazard of a conventional chat implementation.

---

## 8. Known limitations and risks

| Risk / limitation | Severity | Status | Classification |
|---|---|---|---|
| Discord has not confirmed Discord-only storage as an approved use | Blocker | Written confirmation required | `[O]` |
| Users without Discord accounts may not be representable in DMs/threads | Blocker | Written confirmation required | `[O]` |
| No documented Saved Messages API | Blocker for that feature | Surrogate thread proposed; unconfirmed | `[F-official]` / `[O]` |
| Exact active-thread cap unknown | High | Confirm before 500/1,000 user targets | `[F-official]` / `[O]` |
| Attachment retention/URL lifetime not guaranteed | High | Design uses fresh fetch; written confirmation required | `[F-official]` / `[O]` |
| Message Content Intent approval and user-count rule | High | Approval required | `[F-official]` / `[O]` |
| Sensitive-data restriction affects support tickets | High | Scope/exception required | `[F-official]` / `[O]` |
| Existing AI area must not consume Discord content for training | High | Explicit non-use constraint | `[F-official]` / `[F-project]` |
| Eventual consistency, duplicate/missing/out-of-order events | Medium | Mitigated by idempotent reconciliation | `[F-official]` / `[R]` |
| No end-to-end encryption; Discord can access ordinary bot messages | Medium | Must be disclosed, not claimed otherwise | `[R]` |
| Transient spool for retries undecided | Medium | Written decision required | `[O]` |
| Discord availability/limits may change; no warranty | Medium | Failure design + degraded states | `[F-official]` / `[R]` |
| Discord read-state API for threads unresolved | Low/Medium | Local cursors only | `[O]` |
| Reverb/Echo and Gateway add long-running processes to operations | Medium | Covered by process management in deployment phase | `[R]` |

---

## 9. Completion statement

`[R]` This plan defines Phase C work only. No Phase C task was performed during Phase B. Implementation begins only after the approvals in `phase-b-decision-summary.md` are received in writing.
