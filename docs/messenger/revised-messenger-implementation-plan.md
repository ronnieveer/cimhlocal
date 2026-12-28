# Revised Messenger Implementation Plan — Phase C Sequence

Status: **plan only. Phase C is NOT authorized and has NOT started.** No packages were installed, no migrations created or run, no application code changed, no production data modified, no commit or push performed.

Source verification date: **2026-11-27**.

Companion documents:

- `chatify-vs-custom-assessment.md` — foundation decision (A/B/C) with source evidence
- `revised-messenger-architecture.md` — architecture and lifecycles
- `revised-messenger-database-design.md` — table-level schema

Evidence labels: `[F-project]` verified repository state, `[F-doc]` official documentation, `[F-source]` inspected Chatify source, `[A]` assumption, `[O]` open question, `[R]` recommendation.

---

## 1. Constraints governing every phase

| Constraint | Effect | Classification |
|---|---|---|
| Laravel 13 / PHP 8.4 | No framework or runtime upgrades. | `[F-project]` |
| Vue 3 + Vuetify 3 SPA | New UI uses existing components; no Inertia/Tailwind/Livewire. | `[F-project]` |
| Session auth + CSRF + `PermissionService` | Reused; no Sanctum for this task; client IDs never trusted. | `[F-project]` |
| Existing AI functionality | `ai_*` tables, routes and services unchanged. | `[F-project]` |
| Legacy WhatsApp tables | No migration touches them; no production data change. | `[F-project]` |
| Redis | Not mandatory; only with separate justification. | `[R]` |
| MySQL + private filesystem | Authoritative messages in MySQL; bytes on private `messenger` disk. | `[R]` |

---

## 2. Foundation decision gate (C0)

`[R]` The A/B/C foundation decision is recorded in `chatify-vs-custom-assessment.md` from actual v2.0.0 source. No package is installed until you approve it. The implementation phases below assume the recommended foundation; the alternate branch is noted explicitly.

| Foundation | Phase C impact |
|---|---|
| **A — Chatify + custom extensions** | Install Chatify, run its migrations, then override/extend its models, actions, policies and UI. Highest upgrade and fork risk. |
| **B — Chatify headless backend + own Vuetify frontend** | Install Chatify with web UI disabled; keep its API/DB and add custom tables/services for gaps; build all UI in Vuetify. |
| **C — Custom Laravel backend** | No Chatify dependency; create `messenger_*` schema and services directly; borrow only stateless patterns. |

`[R]` Whichever option is approved, the schema in `revised-messenger-database-design.md` defines the application-owned metadata tables required for saved messages, group roles, retention and ticket links.

---

## 3. Phase sequence

### C0 — Validation and approvals (no code)

| Task | Exit criterion |
|---|---|
| Approve foundation A/B/C | Written decision |
| Validate Reverb/Echo compatibility with Laravel 13, PHP 8.4, Vite 7 and existing session/CSRF authorizer | Version check + smoke test plan; packages not installed yet `[O]` |
| Define group permission key catalogue with product owner | Documented list |
| Decide attachment malware scanning requirement and scanner | Written decision `[O]` |
| Agree backup retention window and restore-replay procedure with operations | Documented window |
| Decide whether attachment/DB encryption at rest is required | Written decision `[O]` |

### C1 — Schema and models

| Task | Detail |
|---|---|
| Migrations | Create `messenger_*` tables from the database design; `down()` methods included; no legacy table changes. |
| Models | Eloquent models with project audit fields, `status` constants, `version`, explicit relationships, eager loading. `[F-project]` |
| Idempotency | Wire messenger mutations to existing `EnsureIdempotency` / `idempotency_keys`. `[F-project]` |
| Guard tests | Assert no legacy table structure changed; assert new tables have expected indexes. |

### C2 — Core services and API

| Task | Detail |
|---|---|
| Conversation service | DM pair uniqueness, group creation/title, saved self-chat, ticket link, archive/delete. |
| Participant service | Invite/add/remove/leave, role changes, group permission checks through policies + `PermissionService`. `[F-project]` |
| Message service | Send, reply, edit with optimistic `version`, tombstone delete, keyset pagination. |
| Read-state service | Authorized cursor updates, unread counters. |
| Form Requests / controllers | Thin controllers, server-side validation and authorization, JSON envelope consistent with project conventions. `[F-project]` |
| Idempotency / transactions | `DB::transaction()` for multi-table writes; duplicate submission guard. |

### C3 — Attachments and private storage

| Task | Detail |
|---|---|
| Filesystem disk | Add dedicated private `messenger` disk under `storage/app/private/messenger`. |
| Upload pipeline | Validate extension + server-detected MIME + size + count; random storage names; write metadata. |
| Download endpoint | Authorized stream/signed URL that re-checks membership and ACL; no public path. |
| Preview support | Images, documents, audio, video through Vuetify components. |
| Optional scanning | Only if approved in C0. |

### C4 — Realtime integration

| Task | Detail |
|---|---|
| Install | `php artisan install:broadcasting --reverb` after approval. `[F-doc]` |
| Channel authorization | `routes/channels.php` callbacks using session auth + messenger membership/ACL. `[F-project]` / `[F-doc]` |
| Events | `message.created`, `message.status`, `message.updated`, `message.deleted`, `conversation.updated`, `attachment.updated`, `message.read` — IDs/minimal state only. |
| Typing | Echo `whisper('typing')` with client/server throttling. `[F-doc]` |
| Presence | Presence channel or connection callbacks; ephemeral. |
| Notifications | Queue fan-out to in-app/realtime; no external push provider in initial scope. |

### C5 — Frontend (Vue 3 + Vuetify 3)

| Task | Detail |
|---|---|
| Conversation list | WhatsApp-style list, unread badges, presence dots, responsive breakpoints. |
| Threads | DM, group, saved, ticket views using app conversation IDs. |
| Composer | Reply, multi-attachment previews, editing, delete, sending/failed states. |
| Search | Message body + attachment metadata search via Laravel endpoints. |
| Realtime UI | Typing, read receipts, presence, delivery status. |
| Settings | Notification/mute preferences; no Discord branding or accounts. |

### C6 — Search, retention, deletion and reporting

| Task | Detail |
|---|---|
| Search | MySQL FULLTEXT on message bodies; indexed attachment metadata; keyset pagination. `[A]` |
| Prune command | `messenger:prune --dry-run` then chunked physical deletion of rows and files; respects legal hold. |
| Deletion requests | User/admin deletion workflow with proof records and audit IDs only. |
| Restore replay | Run prune + deletion replay after any DB/file restore. |
| Reporting | Counts/status aggregates; no message bodies in exported reports. |

### C7 — Pilot and rollout

| Task | Detail |
|---|---|
| Feature flag | `messenger.enabled` with kill switch; disabled state leaves existing modules untouched. |
| Pilot | Small authorized group; monitor query plans, slow logs, Reverb connections, file growth. |
| Rollout | Staged enablement; written go-live approval. |

---

## 4. Dependency and installation order (all future work)

| Order | Item | Purpose | Note |
|---:|---|---|---|
| 1 | Foundation package (only if A/B approved) | Chatify v2 | Install with UI disabled if B; no install under C |
| 2 | `messenger_*` migrations | Application-owned schema | No migration in Phase B |
| 3 | Private `messenger` filesystem disk | Attachment bytes | Configuration only |
| 4 | Reverb + Echo | Realtime | `install:broadcasting --reverb`; no Pusher; no mandatory Redis `[F-doc]` |
| 5 | Queue workers | Notifications, retention | Existing database queue driver `[F-project]` |
| 6 | Optional scanner / encryption tooling | Only if approved in C0 | Separate justification |

Explicitly excluded: Sanctum, Inertia, Tailwind, Livewire, hosted realtime providers, Redis as a mandatory dependency.

---

## 5. Testing strategy

| Layer | Coverage | Classification |
|---|---|---|
| Schema guard | Legacy tables unchanged; new indexes/FKs present; no unintended `ch_*` tables unless A/B approved. | `[R]` |
| Unit | Conversation rules, role permission matrix, edit versioning, retention eligibility, path generation. | `[R]` |
| Feature | Auth/CSRF/ACL denial, DM uniqueness, group role enforcement, saved-message isolation, reply/edit/delete, read receipts, upload validation, authorized download, idempotent replay, pagination, search. | `[F-project]` / `[R]` |
| Realtime | Channel authorization success/denial, event payload contains IDs only, typing whisper, presence. | `[F-doc]` / `[R]` |
| Retention | Dry-run accuracy, chunked deletion, legal hold, file/DB reconciliation, restore replay, backup-window disclosure. | `[R]` |
| Security | Path traversal/IDOR attempts, MIME spoofing, oversized uploads, mass-assignment checks, no secrets in logs/events. | `[R]` |
| Frontend E2E | Playwright: send/edit/delete/reply/attach/search/typing/read/presence, validation errors, responsive layouts, console/network errors. | `[R]` |
| Regression | `php artisan test`, `npm run lint`, `vendor/bin/pint --dirty --format agent`; compare against the documented Phase A baseline of 6 pre-existing PHPUnit failures. | `[F-project]` |

`[R]` Tests use factories/seeders; no production data or real user content.

---

## 6. Rollback plan

| Step | Action |
|---|---|
| 1 | Set `messenger.enabled=false`; existing modules unaffected. |
| 2 | Stop messenger queue workers; stop Reverb if added solely for messenger. |
| 3 | Revert frontend build to previous artifact. |
| 4 | Metadata: keep `messenger_*` tables inert, or drop only those tables after approval. Never touch legacy or AI tables. |
| 5 | Files: private messenger files remain on disk until the approved prune job runs; rollback is not a content purge. |
| 6 | If foundation A/B was installed, removing it means removing its package/tables per its own rollback path — a risk factor in the decision. |
| 7 | Re-run regression tests and verify auth, ACL, AI chat and legacy tables unchanged. |

---

## 7. Known limitations and risks

| Risk | Severity | Status | Classification |
|---|---|---|---|
| Foundation decision not yet approved | Blocker | Awaiting written decision | `[O]` |
| Reverb/Echo compatibility unverified until install | High | Phase C0 smoke test | `[O]` |
| Chatify upgrade/fork risk if A or B chosen | High | Quantified in assessment | `[F-source]` / `[R]` |
| Chatify auth default may conflict with session/CSRF | High | Verified in source; needs adapter decision | `[F-source]` |
| Group permission catalogue undefined | Medium | Product decision needed | `[O]` |
| Malware scanning undecided | Medium | Phase C0 decision | `[O]` |
| MySQL FULLTEXT suitability at target volume unmeasured | Medium | Measure in pilot | `[A]` |
| Backups retain deleted content until window expires / replay runs | High | Document and rehearse | `[R]` |
| No end-to-end encryption | Medium | Must be disclosed | `[R]` |
| Private disk capacity and backup size | Medium | Capacity planning needed | `[A]` |

---

## 8. Completion statement

`[R]` Phase B reassessment is documentation-only. No Phase C task was performed. Implementation begins only after the foundation decision and the C0 approvals are received in writing.
