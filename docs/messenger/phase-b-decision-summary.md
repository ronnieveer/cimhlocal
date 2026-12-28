# Phase B — Decision Summary and Required Approvals

Status: **Phase B complete; Phase C BLOCKED pending explicit written approval.** This is a documentation-only phase. No packages were installed, no migrations created or run, no application code changed, no Discord guild/channel/thread/message created, no `.env` secret added, no commit or push performed.

Source verification date: **2026-11-27**.

Deliverables:

| Document | Contents |
|---|---|
| `phase-b-chatify-assessment.md` | Actual Chatify v2.0.0 source investigation and A/B/C decision |
| `phase-b-discord-architecture.md` | Complete architecture, resource mapping, lifecycles, realtime, security/retention |
| `phase-b-database-design.md` | Metadata-only table design, indexes, relationships, no migrations |
| `phase-b-implementation-plan.md` | Phase C sequence, dependencies, bot setup, testing, rollback, risks |
| `phase-b-decision-summary.md` | This document |

Evidence base: `docs/messenger/discord-architecture-validation.md` (official-source facts and numbered open questions).

---

## 1. Recommended architecture

| Layer | Recommendation | Classification |
|---|---|---|
| Content store | **Discord is the sole authoritative store** for DMs, groups, saved messages, support tickets, attachments, replies and conversation attachments. No permanent message body or binary in Laravel. | `[R]` |
| Laravel role | Metadata only: app IDs, participant relationships, Discord IDs, delivery/sync state, attachment metadata, read states, preferences, audit/retry records. | `[R]` |
| Messaging engine | **Custom Laravel service** behind a `MessengerProvider` contract with a Discord adapter. No Chatify tables. | `[R]` |
| Web/API | Existing Laravel 13 session auth + CSRF + `auth.active` + `can:` / `PermissionService`. No Sanctum for this task. | `[F-project]` / `[R]` |
| Frontend | Existing Vue 3 + Vuetify 3 + Pinia SPA; Discord invisible to users; users need no Discord account. No Inertia/Tailwind/Livewire. | `[F-project]` / `[R]` |
| Realtime | Laravel Reverb + Echo, ID/state-only events; no Pusher; Redis only if separately approved for scaling. | `[F-doc]` / `[R]` |
| Storage primitive | One Discord guild initially; private threads (type `12`) per conversation in parent namespaces. Group DMs rejected (10-active cap, `gdm.join`). | `[F-official]` / `[R]` |
| Legacy data | Existing tables untouched, including legacy WhatsApp-related tables and AI chat tables/services. | `[F-project]` / `[R]` |
| Delivery truth | Never show `sent` before Discord returns a message object with a Discord message ID. | `[F-official]` / `[R]` |

---

## 2. Chatify decision

> **Decision: B — Skip Chatify. Build a custom Laravel Discord-backed messenger service.**

`[F-source]` Findings from actual v2.0.0 source (full evidence in `phase-b-chatify-assessment.md`):

- Sending always persists to `ch_messages` first (`SendMessage.php:81-95`, `MessageService.php:23-36`).
- Retrieval is Eloquent on `ch_messages` with local body search (`MessageService.php:61-116`).
- Attachments are stored via `$file->storeAs(...)` on a configured disk (`AttachmentService.php:129-145`).
- IDs are UUIDs with UUID request/route validation; Discord snowflakes are not supported.
- Core services/actions are `final` and there is no storage/repository contract; only `RecipientResolver` is container-bound.
- Headless mode disables only the bundled UI — migrations, DB retrieval and DB authorization remain.
- Its migration `up()` calls `Schema::dropIfExists` on all `ch_*` tables — unacceptable in this database.

`[R]` Optional, non-binding reuse is limited to small stateless patterns (validation rules, channel/event naming, policy shape). This is supplementary option C thinking, not a reason to install the package.

Earlier Chatify-headless/hybrid decisions in `architecture-audit.md` and `implementation-plan.md` are superseded; both files carry a notice at the top.

---

## 3. Required dependencies (approval required before any installation)

| # | Dependency / resource | Purpose | Phase B action |
|---:|---|---|---|
| 1 | Discord application + official bot token | REST + Gateway access | None — configuration only in Phase C |
| 2 | Discord guild, parent channels, private threads | Conversation storage locations | None — no Discord objects created |
| 3 | Message Content Intent (`1 << 15`) approval | Access to content/attachment fields | None — application is Phase C |
| 4 | HTTP client for REST | Prefer existing Laravel HTTP client | None — no package installed |
| 5 | Gateway WebSocket client | Long-lived Gateway connection | None — library choice needs compatibility review |
| 6 | Laravel Reverb + Echo | Realtime ID-only events (`install:broadcasting --reverb`) | None — not installed |
| 7 | `messenger_*` migrations | Metadata tables | None — no migrations |
| 8 | Queue workers + Gateway daemon | Outbox processing and event ingestion | None — deployment work in Phase C |
| 9 | Optional Redis | Only for horizontal Reverb scaling | None — not mandatory |

Not installed and not planned for this task: Chatify, Sanctum, Inertia, Tailwind, Livewire, Pusher/hosted realtime, Redis as a mandatory dependency.

---

## 4. Risks requiring approval

| # | Risk | Severity | Source | Why approval is needed |
|---:|---|---|---|---|
| 1 | Discord-only storage may not be a permitted use for an external Laravel messenger | **Blocker** | `[O]` Q1 | Policy/App Review description must be confirmed in writing. |
| 2 | App users without Discord accounts may not be representable in DMs/threads | **Blocker** | `[O]` Q2 | Consent/authorization model and identity mapping are unresolved. |
| 3 | No documented Saved Messages API | **Blocker for feature** | `[F-official]` / `[O]` Q3 | Surrogate private thread must be approved or the feature dropped. |
| 4 | Exact active-thread cap unknown | High | `[F-official]` / `[O]` Q4/Q5 | 500/1,000-user targets cannot be committed. |
| 5 | Private threads as durable multi-year stores; archived retrieval and deletion semantics | High | `[O]` Q5 | Needed before committing tickets/history to threads. |
| 6 | Attachment retention, CDN URL lifetime and deletion behaviour | High | `[F-official]` / `[O]` Q6/Q7 | Signed URLs are not durable; retention guarantees unknown. |
| 7 | Message Content Intent approval and unique-user counting rule | High | `[F-official]` / `[O]` Q8/Q9 | Without it content fields are empty and Gateway closes `4014`. |
| 8 | Read-state API for private threads | Medium | `[O]` Q10 | Local cursors may never reach Discord parity. |
| 9 | Deletion semantics for bot-authored messages representing external users | High | `[O]` Q11 | Required for “delete my data” compliance. |
| 10 | Sensitive-data restriction (PHI, financial, other sensitive) for support tickets | **Blocker for tickets** | `[F-official]` / `[O]` Q12 | Needs written exception or scope limitation. |
| 11 | Event ordering/duplication beyond eventual-consistency guidance | Medium | `[F-official]` / `[O]` Q13 | Idempotent reconciliation is the mitigation, not a guarantee. |
| 12 | Bot-initiated DMs vs unsolicited-DM rule | High | `[F-official]` / `[O]` Q14 | Initiation flow must be confirmed permitted. |
| 13 | Process for increased REST/active-thread limits | Medium | `[F-official]` / `[O]` Q15 | Needed if scale targets grow. |
| 14 | Transient encrypted spool for automatic retry of unsent content | Medium | `[O]` project decision | Brief forbids permanent bodies but does not settle transient storage. |
| 15 | No end-to-end encryption | Medium | `[R]` | Must be disclosed; do not claim E2E. Encryption is a separate architecture. |
| 16 | Discord disclaims availability and may suspend/limit APIs | Medium | `[F-official]` | Accepted only with degraded states, outbox and no false delivery. |
| 17 | Discord content must not be used for AI/ML training | High | `[F-official]` / `[F-project]` | Existing AI area untouched; explicit non-use must be accepted. |

---

## 5. Exact actions needed from you before implementation

Phase C will not start until the following are received **in writing**. Each item is a separate decision so that nothing is assumed.

### A. Discord / policy confirmations

1. **Permitted use:** written confirmation from Discord that using Discord as the sole primary message store for this external Laravel application is permitted, including the exact App Review description to use. *(Risk 1)*
2. **Non-Discord users:** written confirmation that application users without Discord accounts may participate via a bot acting on their behalf, and what consent/authorization Discord requires. *(Risk 2)*
3. **Saved messages:** written confirmation of a supported Saved Messages API, **or** explicit approval of a per-user private-thread surrogate, **or** a decision to omit saved messages from Phase C. *(Risk 3)*
4. **Threads:** written confirmation of the exact active-thread cap, that private threads are acceptable as durable per-conversation stores, and the archived-retrieval/deletion semantics. *(Risks 4–5)*
5. **Attachments:** written confirmation of signed-URL lifetime, supported refresh outside official clients, and retention/deletion behaviour after message edit/delete, thread archive/delete and guild deletion. *(Risk 6)*
6. **Message Content Intent:** approval to apply for the intent, ownership of the Discord developer account, and confirmation of how the `10,000` unique-user threshold counts non-Discord app users. *(Risk 7)*
7. **Read state:** confirmation of any supported read-state API for private threads, or acceptance of local-only read cursors. *(Risk 8)*
8. **Deletion:** written deletion semantics for bot-authored messages representing an external user’s content, and confirmation that the proposed user-deletion flow satisfies Discord’s requirements. *(Risk 9)*
9. **Sensitive data:** written confirmation whether support-ticket content is allowed at all, and if so what written exception applies; otherwise a decision to exclude sensitive data or the ticket feature from Phase C. *(Risk 10)*
10. **Events:** confirmation of event ordering/duplicate guidance, or written acceptance that idempotent reconciliation alone is the mitigation. *(Risk 11)*
11. **DM initiation:** written confirmation that the bot-initiated DM flow does not violate the unsolicited-DM rule. *(Risk 12)*
12. **Limit increases:** decision whether to pursue written increases to REST/active-thread limits before launch. *(Risk 13)*

### B. Project decisions

13. **Transient spool:** decide whether a short-lived encrypted spool for unsent bodies/uploads is allowed. If **no**, automatic retry of body-bearing operations is removed and users must explicitly re-submit. *(Risk 14)*
14. **Dependencies:** explicit approval to install Reverb/Echo, a Gateway client if required, and to create `messenger_*` migrations — while confirming Chatify, Sanctum, Inertia, Tailwind, Livewire, Pusher and mandatory Redis remain excluded.
15. **Discord provisioning:** approval to create a dedicated bot, guild, parent channels and threads in a **sandbox** for testing, and later in production; confirmation of who holds the credentials.
16. **Scope and rollout:** approve the initial target (20/100 users only), the pilot user group, and the feature-flag/kill-switch rollout; explicitly defer 500/1,000-user targets.
17. **Privacy and disclosure:** approve privacy-policy updates describing business conversations stored in Discord, and acknowledge that ordinary bot messages are **not** end-to-end encrypted.
18. **AI boundary:** confirm that Discord message content will never be used for AI/ML training and that existing AI chat functionality remains unchanged. *(Risk 17)*
19. **Final GO:** explicit written “Phase C may begin” instruction after items 1–18 are resolved.

---

## 6. Current go/no-go position

> **NO-GO for Phase C.** `[R]`

Reason: the metadata-only architecture is sound and implementable with documented APIs, but core policy/permissibility, identity, saved-message, thread-capacity, attachment-retention, intent and sensitive-data questions remain unanswered in writing. Discord also disclaims availability and may suspend or limit the APIs, so the design must proceed only with explicit acceptance of those constraints.

`[R]` Conditional GO requires: written answers to items 1–12, project decisions 13–18, and a narrow sandbox design spike covering one conversation, one attachment, one edit, one delete, one Gateway resume, one rate-limit response and one user-deletion flow before any production rollout.

---

## 7. Verification of Phase B boundaries

| Prohibited action | Confirmed state |
|---|---|
| Install Chatify or any package | Not done |
| Run migrations / modify database | Not done |
| Create Discord channels/threads/messages | Not done |
| Modify application code or `.env` | Not done |
| Change `composer.json`, `package.json` or lockfiles | Not done |
| Install Reverb/Echo yet | Not done |
| Start Phase C | Not done |
| Commit or push | Not done |

`[R]` Phase B is complete. The next action is yours: provide the written decisions above, then issue an explicit Phase C approval.
