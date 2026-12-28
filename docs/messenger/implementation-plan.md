# Messenger / Ticket Platform — Implementation Plan

> **Superseded implementation notice (2026-11-27):** the “Final architecture” rows and phases below that install Chatify v2 headless or store standard message bodies/attachments in Laravel are historical only. The current direction is Discord-only storage for DMs, groups, saved messages, and support tickets, with Laravel storing metadata only. See `docs/messenger/discord-architecture-validation.md` for the current architecture validation and go/no-go recommendation. Phase B/C remains on hold.

This plan reflects the decisions recorded after the Phase 1 audit. Phase 0 verification is complete (see § below). It is **not yet executed**: no Composer/npm packages have been installed and no migrations have been run.

## Final architecture

| Layer | Decision |
|---|---|
| Backend | Existing Laravel 13 app |
| Frontend | Existing Vue 3 + Vuetify SPA (no Inertia, no Tailwind) |
| Standard messaging | **Chatify v2 headless API** — private chats, groups, saved messages, attachments, read receipts, typing, voice notes, favorites, search |
| Ticket conversations | **Discord Bot API + Gateway** — Discord is the only store for ticket message bodies and attachments |
| Laravel ticket data | Metadata, Discord IDs, sync status, assignments, work logs, reports, retention state |
| Real-time | **Laravel Reverb + Laravel Echo**, private authorized channels, ID-only payloads |
| Auth | Existing Laravel session auth; add Sanctum only for headless/API/mobile tokens |
| Database | Existing MySQL; Chatify owns its `ch_*` tables; ticket data uses new explicit tables |
| Queue | Existing database queue; Redis optional later |
| Mobile | JSON APIs consumed by a future Flutter app |
| AI chat | Existing AI module preserved; adapter only |

Two systems share one interface. Standard chat content lives in Chatify/Laravel storage; ticket content lives only in Discord. Do not blur the storage rules.

---

## Phase 0 — Pre-install verification (complete, no changes made)

Completed read-only on 2026-11-27; no installs, migrations or application-code changes.

- Chatify v2.0.0 (MIT, maintained) installs headlessly with `php artisan chatify:install` (no `--with-ui`): config, migration and channels only. `CHATIFY_WEB_ENABLED=false` keeps `/chatify` UI routes and bundled JS/CSS out of the SPA. API prefix is `api/chatify/v1`.
- Headless Chatify defaults to `api,auth:sanctum`; session auth must be set explicitly (`CHATIFY_API_MIDDLEWARE=web,auth`) if the SPA calls its API directly. Recommended: session-authenticated `/api/messenger/*` wrappers delegate to Chatify services, while Chatify's own API stays Sanctum-protected for future Flutter clients.
- Chatify's single migration creates seven `ch_*` tables and drops only those seven. No `ch_*` tables/data exist in `cimhdb1`; legacy generic tables are empty and untouched. Verify one Chatify migration in `migrate:status` after install because the provider also loads the package migration path.
- Sanctum v4.5.0 and Reverb v1.14.0 are MIT-licensed, PHP `^8.2`, and compatible with Laravel 13. Echo 2.6.3 + pusher-js 8.6.0 support Reverb; bundle compatibility will be verified by `npm run build`.
- Dedicated `testing` database exists. Baseline audits are recorded in `architecture-audit.md` §9: `composer audit` 27 advisories / 10 packages, `npm audit` 74 vulnerabilities. These are pre-existing and were not fixed.

**Exit status:** verification passed; installation and migrations remain blocked until explicit user approval. Do not upgrade framework/runtime dependencies as part of this feature without a separate request.

---

## Phase 1 — Install Chatify v2 headless

- `composer require munafio/chatify:^2.0` (after explicit approval).
- `php artisan chatify:install` without `--with-ui`: publishes config, migration and channels only. Do **not** run `chatify:publish`/`chatify:build` or publish views, assets, patterns, sounds or frontend source.
- Set `CHATIFY_WEB_ENABLED=false`, `CHATIFY_API_PREFIX=api/chatify/v1`, and `CHATIFY_API_MIDDLEWARE=web,auth` for session wrappers; leave Sanctum for direct mobile API use. Configure storage disk, rate limits, groups and permissions in `config/chatify.php`.
- Add `Chatify\Traits\InteractsWithChatify` to the existing `User` model without overwriting current relationships or auth logic.
- Run the reviewed migration forward only; confirm `migrate:status` shows one Chatify migration and that existing tables/data are untouched.
- Verify: one-to-one message works through the wrapper/API; routes registered; no Chatify UI/CSS in the SPA bundle; no legacy table collision; `composer audit` rechecked and compared with the baseline.

---

## Phase 2 — Application wrapper and Vuetify standard messenger

- Thin Laravel wrapper endpoints under `/api/messenger/...` that check tenant membership/permissions before delegating to Chatify services. Never trust client-supplied `user_id`, `organization_id` or conversation IDs.
- Vuetify components under `resources/js/components/messenger/` and `pages/messenger/`: conversation sidebar, filters (`ALL`, `Private`, `Groups`, `Saved`, `Support`, `AI`), list/item, message window, composer, attachment control, details/settings panel.
- Company broadcasts delivered privately per recipient, not as shared groups.
- Cross-organization groups only by authorized owner/admin; group roles and participant management wrapped with app authorization.
- Verify: `npm run lint`, `npm run build`; Playwright checks for filters, conversation switching, send/receive, attachment states, unauthorized access, desktop/mobile; console/network errors checked.

---

## Phase 3 — Tenant model and authorization

- New `organizations`, `organization_users`, `employee_organizations` (or equivalent) tables; leave `center_master` and hospital employee tables untouched.
- Tenant scope trait/global scope; resolve active organization from authenticated user/session, never from request payload.
- Extend `PermissionService`/`can:` subjects for messenger and ticket actions; add policies/gates for per-record ownership (participant, assignee, collaborator, admin).
- Apply checks to Chatify wrapper endpoints, ticket endpoints, attachment routes, search and broadcast channel authorization.
- Verify: cross-tenant read/write tests return 403/404; admin override works; no N+1 in list queries.

---

## Phase 4 — Reverb + Echo real-time layer

- Install Laravel Reverb and `laravel-echo` + `pusher-js`; publish/create `config/broadcasting.php` and `routes/channels.php`.
- Private channels for standard conversations and tickets; each authorization callback checks conversation/ticket participation and tenant membership.
- Events for new standard message, typing, read receipt, online status, new ticket reply/assignment/status change; payloads contain IDs and event type only.
- Frontend subscribes once per active context and cleans up listeners on unmount; polling only as recovery fallback.
- Verify: two browser sessions receive authorized updates; unauthorized channel subscription rejected; no message bodies in payloads or browser logs.

---

## Phase 5 — Discord bot foundation and ticket metadata

- Discord config in `config/services.php` + `.env.example` keys only (bot token, application ID, guild, department channel IDs, feature flags). No secrets in Vue/Flutter.
- New ticket tables with explicit names: ticket metadata, status history, assignments/collaborators, work logs, categories, Discord thread mapping, message sync references (Discord message ID, sender, timestamp, direction, status — **no body column**), retention/legal hold, monthly report snapshots.
- Unique ticket number generation (transaction + unique constraint + retry); indexes on tenant, ticket, thread and Discord message ID.
- Discord service: thread create/archive/reopen, private thread membership, message send/edit/delete, attachment upload/metadata, immutable Discord user ID → employee mapping, rate-limit handling, retries/backoff, idempotency.
- Verify: config fails fast when incomplete; mocked Discord tests pass; thread mapping unique; no message body/attachment file stored in Laravel; no real Discord calls in tests.

---

## Phase 6 — Two-way ticket synchronization

- Customer → Laravel → queue → Discord thread; store only message reference/sync metadata; notify authorized users via Reverb.
- Gateway MESSAGE_CREATE → ignore bot-authored → resolve thread mapping → authorize employee by immutable Discord ID + org/ticket access → queue customer-visible delivery → Reverb notification.
- Internal notes stay in Laravel, never mirrored to Discord or customer notifications.
- Handle failed/expired Discord attachments gracefully; no permanent local copies, no URLs in logs.
- Verify: duplicate/bot events ignored; echo loops prevented; failed Discord request does not lose the customer's submission; attachments produce metadata/references only.

---

## Phase 7 — Ticket UI, work logs and reports

- Vuetify customer ticket view and employee ticket workspace: status/priority/assignment, reply intent, work-log entry, internal notes, sync status.
- Work logs are structured business records (category, description, date, start/end, duration), not chat transcripts.
- Reports from Laravel metadata/work logs only: company/organization/department/employee, daily/weekly/monthly/annual, status distribution, first-response/resolution times, reopened/overdue, work duration; PDF/Excel via existing backend services.
- Monthly snapshots preserve historical accuracy after Discord deletions.
- Verify: tenant-scoped report tests; snapshot accuracy after simulated Discord deletion; no bodies/attachments in exports or logs.

---

## Phase 8 — Retention and notifications

- 365-day retention from each Discord message timestamp; legal holds and admin exceptions; dry-run and approval before automatic deletion.
- Batched, rate-limited jobs: bulk deletion only inside Discord's 14-day window, individual deletion for older messages; record deletion metadata/outcomes only.
- Notification events (new ticket/reply, assignment, status change, resolution, reopen, overdue) via Reverb; optional FCM tokens for Flutter with ID-only/deep-link payloads.
- Verify: cutoff boundaries, legal hold protection, retry behaviour, no unbounded deletion in web requests, no content in notification payloads.

---

## Phase 9 — Security, performance and verification

- Tenant isolation matrix across every endpoint, channel, file route, search and report.
- Authorization tests for Chatify wrapper and ticket operations; cross-organization/group rules; broadcast revoke on membership change.
- Performance: pagination/cursors, eager loading, indexes, bounded queue payloads, no full-history loads, no duplicated real-time subscriptions.
- Commands (actual results recorded in the final report):
  - `vendor/bin/pint --dirty --format agent`
  - `php artisan test --compact` (narrow, then full)
  - `composer audit`, `npm audit`
  - `npm run lint`, `npm run build`
- Playwright: four+ filters, conversation switching, send/attachment/upload states, ticket controls, real-time updates, desktop and mobile layouts, console/network errors.
- Verify existing AI suite (`tests/Feature/AITest.php`) still passes and AI history counts are unchanged.

---

## Phase 10 — Documentation and handoff

Create `docs/messenger/implementation-report.md` containing:

1. Implementation summary of both systems and the unified UI.
2. Files created/modified and why.
3. Database changes: Chatify tables, new tenant/ticket/Discord/report tables, indexes, foreign keys, no destructive changes.
4. Required `.env` variables (names only) and which are mandatory/optional.
5. PowerShell commands for Composer, npm, migrations, queue worker, Reverb, Vite dev and production build.
6. Discord setup: bot creation/permissions/intents, department channels, private threads, Gateway listener (external bot responsibility), shared-secret config, thread-to-ticket mapping, sync test procedure.
7. AI integration: which existing services were reused, adapter behaviour, pause/resume, preserved files.
8. Actually executed tests and results.
9. Remaining manual steps requiring user credentials or Discord-side configuration.

---

## Test scenarios

1. Standard private/group message through Chatify headless + Vuetify; read receipt/typing via Reverb.
2. Organization-scoped group and cross-organization group authorization.
3. Company broadcast delivered privately per recipient.
4. Ticket creation → private Discord thread → customer message → staff reply in Discord → authorized customer notification.
5. Discord bot-authored, duplicate and unauthorized staff events rejected.
6. Discord image attachment metadata arrives; no permanent Laravel copy; expired CDN handled.
7. Ticket status/assignment/work-log/payment metadata and AI pause/resume.
8. AI tab shows existing history and uses existing provider; paused ticket blocks provider call.
9. Cross-tenant access attempts blocked on every endpoint/channel/file route.
10. Reports and retention survive simulated Discord deletion; legal hold blocks deletion.
11. Frontend filters, switching, uploads, real-time updates, responsive layout and clean console/network.
