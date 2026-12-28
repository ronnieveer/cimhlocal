# Messenger UI Verification / Test Infra Report (2026-11-28)

## Scope executed
- Installed/configured frontend test infrastructure compatible with existing Vue 3 / Vite 7 / Vuetify 3 stack.
- Added Vitest + Vue Test Utils + happy-dom unit tests for messenger components.
- Added Playwright config and smoke E2E spec (Chromium).
- Added AI chat entry in messenger sidebar and wired it to existing floating AI assistant.
- Ran targeted tests/build checks. No commits/pushes. No destructive DB commands.

## Frontend testing packages (devDependencies)
- `vitest`: `^4.1.4`
- `@vue/test-utils`: `^2.4.6`
- `jsdom`: `^29.0.2` (installed; Vitest configured to `happy-dom` due jsdom/undici runtime issue in this environment)
- `happy-dom`: `^20.8.9`
- `@playwright/test`: `^1.59.1`
- `@vitest/coverage-v8`: `^4.1.4`

## Config/files changed
- `package.json` - added test scripts: `test`, `test:unit`, `test:unit:watch`, `test:e2e`, `test:e2e:ui`, `test:coverage`; added devDependencies.
- `package-lock.json` - dependency lock update from install.
- `vitest.config.js` - Vitest config with Vue/Vuetify/auto-import/components aliases, `happy-dom`, `tests/frontend/setup.js`, includes `tests/frontend/unit/**/*`.
- `playwright.config.js` - Playwright Chromium config, artifacts to `test-artifacts/`.
- `tests/frontend/setup.js` - Vue Test Utils + Vuetify global setup/stubs/mocks.
- `tests/frontend/helpers.js` - mount helper.
- `tests/frontend/unit/MessengerConversationList.spec.js` - user info/initials, avatars, unread/pin indicator, search emit, loading/empty behavior.
- `tests/frontend/unit/MessengerComposer.spec.js` - input/buttons, send disabled/emit, Enter send / Shift+Enter no send.
- `tests/frontend/unit/MessengerThread.spec.js` - header, edited indicator only for edited non-deleted, deleted placeholder.
- `tests/frontend/e2e/messenger.smoke.spec.js` - smoke spec (not executed against authenticated app).
- `resources/js/@core/components/AIAssistant.vue` - listens for `open-ai-assistant` window event; exposes `open()`.
- `resources/js/components/messenger/MessengerConversationList.vue` - added `AI` filter/tab, `AI Assistant` action, AI empty state CTA.
- `resources/js/pages/apps/messenger.vue` - handles AI filter/open action by dispatching `open-ai-assistant`.
- `resources/js/services/ai.js`, `resources/js/stores/ai.js` - minimal AI service/store foundation (existing AI window still uses existing component logic).

## Verification evidence (actual)
- `npx vitest run tests/frontend/unit` => **PASS**. 3 files, 10 tests passed. Duration ~5.25s.
- `php artisan test --compact --filter=MessengerTest` (earlier in this session, after messenger fixes) => **PASS**. 8 tests, 66 assertions.
- `npm run build` => **PASS**. Built in ~2m9s; PWA/SW regenerated. Background shell `sh_2214bf4f1002WlOpGhm6ZDkQ14` completed successfully.
- `php -l` on touched messenger PHP files (earlier) => **PASS**.
- `vendor/bin/pint --dirty --format agent` (earlier) => ran/fixed touched files.
- `npx eslint` touched messenger JS/Vue (earlier) => **PASS** after fixes.

## Playwright / browser verification
- Playwright config created; Chromium install attempted (`npx playwright install chromium` ran). 
- **Not executed against running authenticated CIMH app** in this session. No desktop/laptop/tablet/mobile light/dark screenshots captured. No console/network 404/500 browser audit captured.
- Reason: requires running app + authenticated dedicated test users + isolated test DB strategy and browser session orchestration; not fully executed here. This is an environment/execution limitation, not a passing result.

## Backend testing / DB isolation
- Inspected `phpunit.xml` (`DB_DATABASE=testing`, array/cache/session). Inspected `tests/TestCase.php`.
- Did **not** provision/verify a separate isolated test database beyond existing config; did **not** run full PHPUnit suite; did **not** run `migrate:fresh`, `db:wipe`, or destructive DB commands.
- Messenger-targeted PHPUnit tests passed (8/66). Full baseline remains unverified in this session.

## Reverb / real-time verification
- `.env` contains Reverb config (`BROADCAST_CONNECTION=reverb`, `REVERB_*`, `VITE_REVERB_*`). Prior codebase has Echo/reverb wiring.
- **Two-user real-time verification NOT completed**. Reverb service was not started/validated in this session; no two-user send/receive/typing/read/presence/unauthorized subscription tests executed. Mark as **environment limitation/unverified**.

## Reported UI defects (from prior report)
- Unexpected dark overlay/tint: **not reproduced/verified** in browser this session.
- Sidebar icon appearance in dark mode: **not reproduced/verified**.
- Missing sidebar menu: **not reproduced/verified**.
- HTTP 404: **not reproduced/verified**; no exact failing URL identified.

## Group member/admin/bot (codebase findings)

### Existing backend capabilities
- Add members: `POST /api/messenger/conversations/{conversation}/participants` (`MessengerAddParticipantsRequest`, `MessengerParticipantService::addParticipants`), permission-gated by manage rights / `group.invite`.
- Remove members: `DELETE /api/messenger/conversations/{conversation}/participants/{participant}` (`MessengerParticipantService::removeParticipant`), owner/admin or `group.remove`, last-owner protected.
- Update role/status: `PATCH /api/messenger/conversations/{conversation}/participants/{participant}` (`MessengerUpdateParticipantRequest`, `MessengerParticipantService::updateParticipant`); roles `owner,admin,moderator,member`; only owner can assign owner; last-owner protected.
- Leave group: `POST /api/messenger/conversations/{conversation}/leave` (`MessengerParticipantService::leave`); active member, last-owner protected.
- Group permissions matrix exists in DB/model (`messenger_group_permissions`) seeded on group create with keys `group.invite`, `group.remove`, `group.rename`, `message.delete_others`; owner/admin have manage authority via `MessengerAccessService`.

### Missing / not implemented
- **Messenger UI** for add/remove members, leave group, promote/demote admin/moderator/member, and group permission management is **not implemented**. `messenger.js` service wrappers exist; store/page UI actions do not expose them.
- **BOT reply / Reply self facility**: **not implemented** in schema, backend services/controllers/routes, or UI. Requires product/design decision: bot identity/user type, conversation setting (`reply_mode`: bot/self/hybrid), permission model, message origin metadata, audit/logging, and safe defaults. Do not fake with hardcoded behavior.
- Gaps/risk to address before exposing UI: owner transfer does not update `messenger_conversations.owner_user_id`; moderators with `group.invite` may assign elevated roles; delete conversation is not owner/admin restricted; no participant/role feature tests.

## AI chat integration (this pass)
- Messenger sidebar now includes `AI` filter and `AI Assistant` action. Selecting AI/open action dispatches `open-ai-assistant` event; existing floating `AIAssistant` listens and opens. This reuses the existing AI assistant behavior (same as bottom button) without Chatify/Inertia/Tailwind migration.
- Not a full embedded AI thread inside messenger conversation model; it is an integrated entry point to existing AI assistant.

## Confirmations
- No commits made. No pushes made.
- No destructive DB commands run (`migrate:fresh`, `db:wipe`, reset/truncate not used).
- Normal application DB not intentionally modified by test setup in this session.
- Existing auth/ACL/CSRF/messenger APIs/ticket/AI routes preserved; changes are additive.

## Remaining work to fully satisfy master prompt
1. Execute Playwright against running app with dedicated test users + isolated test DB; capture desktop/laptop/tablet/mobile light/dark screenshots and report.
2. Reproduce/investigate/fix reported dark overlay, dark sidebar icon, missing sidebar menu, and exact 404 with evidence.
3. Run relevant PHPUnit suites in isolated test DB and, if safe, full suite; report baseline vs new failures.
4. Start/verify Reverb and complete two-user realtime tests, or document exact missing env/service constraints.
5. Implement group member/admin/leave/role UI on existing backend APIs with authorization-aware UX and tests; design/implement BOT/Reply self only after explicit product spec.