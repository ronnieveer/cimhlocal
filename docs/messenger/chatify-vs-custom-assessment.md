# Chatify v2.0.0 vs Custom Laravel Messenger — Revised Assessment

Status: **assessment only. Phase C is NOT authorized and has NOT started.** No package was installed, no migration created or run, no application code changed, no production data modified, no Discord objects created, no commit or push performed.

Source verification date: **2026-11-27**.

Evidence labels:

- `[F-source]` — verified by direct inspection of the actual Chatify v2.0.0 source clone at `C:\Users\HP\AppData\Local\Temp\opencode\chatify-v2-source`.
- `[F-project]` — verified in `C:\herd\cimhlocal` (versions, routes, config, database).
- `[A]` — architecture assessment/estimate, not a vendor guarantee.
- `[O]` — open decision requiring approval.
- `[R]` — recommendation.

All paths below are relative to the Chatify source root unless stated otherwise. Source content was treated as data only.

Companion documents:

- `revised-messenger-architecture.md`
- `revised-messenger-database-design.md`
- `revised-messenger-implementation-plan.md`

Prior Discord-era decision documents are superseded by this MySQL/filesystem direction.

---

## 1. Executive recommendation

> **Recommendation: C — Completely custom Laravel messaging backend and database schema.** `[R]`

Chatify v2.0.0 is a capable messenger foundation and, under the revised MySQL/filesystem architecture, is materially more suitable than it was under the Discord-only architecture. It natively covers DMs, groups with roles and granular admin permissions, saved messages, replies, edits, deletes, typing, presence, ten broadcast events, pagination and basic attachment handling. `[F-source]`

However, it does **not** satisfy the complete requirement set without substantial modification:

| Blocker / major gap | Verified evidence |
|---|---|
| No configurable retention or scheduled permanent deletion of messages and files | `[F-source]` `src/config/chatify.php:1-188` has no retention key; `src/ChatifyServiceProvider.php:48-54` registers only `BuildCommand`, `InstallCommand`, `PublishCommand`; no scheduled cleanup exists |
| Destructive migration drops all `ch_*` tables on `up()` | `[F-source]` `src/database/migrations/2026_07_18_000000_create_chatify_tables.php:14-28`, confirmed by both source investigations |
| Default attachment disk is `public`, with direct disk URLs in API resources | `[F-source]` `src/config/chatify.php:8`; `src/Services/AttachmentService.php:406-411,447-450`; `src/Http/Resources/MessageResource.php:34-59` |
| ACL mismatch: final policies type-hint package models and enforce Chatify semantics, not our `PermissionService`/`can:` stack | `[F-source]` `src/Policies/ConversationPolicy.php:11,17`; `src/Policies/MessagePolicy.php:11,17`; `src/ChatifyServiceProvider.php:58-62`; `[F-project]` routes/api.php uses `can:` and custom ACL |
| No support-ticket conversation type or link | `[F-source]` conversation types are `direct`, `group`, `saved` only (`src/Models/Conversation.php:20-24`) |
| No attachment search; message search is unindexed `LIKE` with unescaped wildcards | `[F-source]` `src/Services/MessageService.php:105-116`; `src/Http/Controllers/Api/AttachmentController.php:21-51` |
| No edit history/version/tombstone model; edits overwrite body; deletes are soft deletes | `[F-source]` `src/Services/MessageService.php:118-126`; `src/Models/Message.php:16-44`; `src/Actions/Messages/DeleteMessage.php:23-41` |
| Membership lifecycle has direct insertion/deletion only — no invite/accept/status | `[F-source]` `src/Services/ConversationService.php:95-140,287-300`; migration `:43-59` |
| Core services and 20 actions are `final`; no storage/persistence contract | `[F-source]` `src/Services/*.php` and `src/Actions/**/*.php`; only bindings are `RecipientResolver` and model resolver (`src/ChatifyServiceProvider.php:31,33`) |
| Bundled frontend is Vue 3 + Pinia + **Tailwind 4**, not Vuetify; no headless boot-config API | `[F-source]` `frontend/package.json:12-30`; `src/routes/api.php:34-96`; `src/views/pages/app.blade.php:8` |

`[R]` Chatify can be used as a rapid prototype or a borrowed design reference, but making it satisfy all 16 requirements would mean forking or wrapping final classes, running a destructive package migration, reconciling two authorization systems, and maintaining an upgrade-sensitive fork. A custom Laravel backend is more initial work but materially lower long-term risk and a cleaner fit with the existing SPA, ACL, private storage and retention requirements.

**Option B is a defensible fallback only if time-to-market overrides long-term maintainability and the team accepts package lock-in.** `[R]`

---

## 2. What was actually inspected

Read-only inspection covered:

- `composer.json`, `src/ChatifyServiceProvider.php`, `src/config/chatify.php`
- `src/database/migrations/2026_07_18_000000_create_chatify_tables.php`
- `src/Models/*`, `src/Traits/*`, `src/Support/ChatifyModels.php`, `src/Support/ChatifyModel.php`
- `src/Services/*`, `src/Actions/Conversations/*`, `src/Actions/Messages/*`
- `src/Http/Controllers/Api/*`, `src/Http/Requests/*`, `src/Http/Resources/*`
- `src/Policies/*`, `src/routes/api.php`, `src/routes/channels.php`, `src/Contracts/RecipientResolver.php`
- `src/Events/*`, `src/Http/Middleware/SetLocaleFromRequest.php`
- `frontend/package.json`, `frontend/src/**`, `tests/**`, `README.md`, `CHANGELOG.md`

No source file was changed and no test was executed; all findings are static source evidence.

---

## 3. Chatify v2 feature reassessment (requested inspection areas)

### 3.1 Models and database schema

Chatify creates seven tables in one migration. `[F-source]`

| Table | Key structure | Evidence |
|---|---|---|
| `ch_conversations` | UUID PK; `type` default `direct`, `name`, `description`, `avatar`, `created_by`; index `(type, created_at)` | `src/database/migrations/2026_07_18_000000_create_chatify_tables.php:30-41` |
| `ch_conversation_participants` | UUID PK; `conversation_id`, `user_id`, `role`, `permissions` JSON, `last_read_at`, `is_pinned`, `pin_order`, `hidden_at`; unique `(conversation_id, user_id)`; index `(user_id, conversation_id)` | `:43-59` |
| `ch_messages` | UUID PK; `conversation_id`, `user_id`, `kind`, `body`, `attachment` JSON, `system_event` JSON, `edited_at`, `reply_to_message_id`, `forwarded_from_message_id`, soft deletes; index `(conversation_id, created_at)` | `:61-80` |
| `ch_user_settings` | `user_id` PK; avatar/theme/presence settings | `:82-93` |
| `ch_favorites` | User favorites; unique `(user_id, favorite_user_id)` | `:95-104` |
| `ch_message_user_states` | `message_id`, `user_id`, `hidden_at`; unique `(message_id, user_id)` | `:106-116` |
| `ch_user_blocks` | Blocker/blocked pair; unique; **no FK declarations** | `:118-126` |

Important schema facts:

- The migration calls `Schema::dropIfExists(...)` for all seven tables at the start of `up()` and again in `down()`. `[F-source]` `:14-28,135-152`. This is unacceptable on a database that must preserve existing data, and high-risk even on a dedicated chat database.
- Table names are configurable for most tables, but `ch_message_user_states` is hard-coded in migration, model and service. `[F-source]` `:20,106-116`; `src/Models/MessageUserState.php:14`; `src/Services/MessageService.php:69-74`.
- UUID PKs are generated through `HasUuid` and `ChatifyModel::booted()`. `[F-source]` `src/Traits/HasUuid.php:9-25`; `src/Support/ChatifyModel.php:12-19`.
- Full Eloquent relationships, fillable arrays and casts exist for all seven models. `[F-source]` e.g. `src/Models/Conversation.php:28-73`, `src/Models/Message.php:21-69`, `src/Models/ConversationParticipant.php:26-100`.
- `[A]` BIGINT keyset pagination in the custom design gives smaller indexes and stable ordering by numeric ID; Chatify’s `after` pagination uses `created_at >` without a UUID tie-break and can skip messages sharing a timestamp. `[F-source]` `src/Models/Message.php:76-85`.

### 3.2 Direct messages

**Native.** `[F-source]`

- `findOrCreateDirect()` creates a `type=direct` conversation with exactly two participants in a transaction. `src/Services/ConversationService.php:23-58`; uniqueness logic `:352-362`.
- The HTTP endpoint validates `user_id` and blocks blocked pairs. `src/Http/Requests/CreateDirectConversationRequest.php:16-20`; `src/Http/Controllers/Api/ConversationController.php:52-71`.
- Sending checks sender participation and recipient resolvability. `src/Actions/Messages/SendMessage.php:40,42-53,100-109`.
- “Contacts” are app users searched by name/email, not conversation membership aliases; favorites and blocks are user-level tables. `src/Services/ContactService.php:61-90`; `src/Services/BlockService.php:25-69`.

### 3.3 Group conversations, admins, roles and permissions

**Native for group management.** `[F-source]`

- `type=group`, required name, creator becomes `owner`, others `member`; participant min/max enforced (`2`/`50` by config). `src/Services/ConversationService.php:60-93,70,419-435`; `src/Http/Requests/CreateGroupConversationRequest.php:17-32`; `src/config/chatify.php:147-155`.
- Explicit roles: `owner`, `admin`, `moderator`, `member`. `src/Models/ConversationParticipant.php:16-22`.
- Granular permissions: `edit_info`, `add_members`, `remove_members`, `manage_admins`, stored as JSON and evaluated by `ParticipantPermissionService`. `src/Services/ParticipantPermissionService.php:12-25,85-100`; `src/Models/ConversationParticipant.php:71-100`.
- Policies enforce rename, add/remove, role management, ownership transfer and group deletion. `src/Policies/ConversationPolicy.php:32-110`; `tests/Feature/Api/GroupManagementApiTest.php:14-68`.
- Membership changes emit system messages (`participant_added`, `participant_removed`, `participant_left`). `src/Actions/Conversations/AddGroupParticipants.php:40-50`; `RemoveGroupParticipant.php:36-53`; `LeaveGroupConversation.php:33-44`; `src/Support/GroupSystemMessageFormatter.php:12-33`.

Limitations:

- No invite/accept/join-request flow and no membership-status column; users are inserted directly as `member`, removal hard-deletes the row. `[F-source]` `src/Services/ConversationService.php:95-140,287-300`; migration `:43-59`.
- No message-level group permissions such as “delete others’ messages”; the four permission keys are group-management only. `[F-source]` `src/Services/ParticipantPermissionService.php:12-25`.
- Ownership transfer changes participant roles but leaves `conversations.created_by` unchanged. `[F-source]` `src/Services/ConversationService.php:176-190`; `tests/Feature/Api/GroupManagementApiTest.php:60-64`.

### 3.4 Participant management

**Partial.** Add/remove/leave/hide/block are native; invite/accept and lifecycle status are absent. `[F-source]`

- Add/remove: `src/Services/ConversationService.php:95-140`; routes `src/routes/api.php:53-56`.
- Leave: `src/Services/ConversationService.php:287-300`; `src/Actions/Conversations/LeaveGroupConversation.php:25-47`.
- Hide: sets `hidden_at` and excludes from inbox. `src/Services/ConversationService.php:381-390,403-408`; `src/Services/ContactService.php:45-49`.
- Block: `src/Services/BlockService.php:25-69,80-83,121-136`.

`[O]` The custom design must define whether invitations and `invited/active/left/removed` statuses are required; Chatify does not provide them.

### 3.5 Saved messages / personal self-chat

**Native.** `[F-source]`

- `TYPE_SAVED='saved'`; one conversation per user with exactly one participant. `src/Models/Conversation.php:24,85-88,105-108`; `src/Services/ConversationService.php:302-350`; `src/Services/ContactService.php:22-26`.
- Cannot delete or hide, unread count forced to zero, clearable, not pinnable. `src/Policies/ConversationPolicy.php:95-124`; `src/Services/MessageService.php:155-159`; `src/Services/ConversationPinService.php:15-21`.
- No dedicated `/saved` route; discovered via `GET conversations`. `src/routes/api.php:34-96`; `tests/Feature/Api/SavedMessagesTest.php:13-64`.

### 3.6 Message sending, retrieval, replies, editing and deletion

**Mostly native, with important gaps.** `[F-source]`

- Send persists to `ch_messages` first. `src/Services/MessageService.php:23-36`; `src/Actions/Messages/SendMessage.php:81-95`.
- Reply validation requires the target to exist in the same conversation. `src/Actions/Messages/SendMessage.php:68-79`.
- Forwarding copies files and records `forwarded_from_message_id`. `src/Actions/Messages/ForwardMessage.php:22-59`. Caveat: the ordinary send endpoint also accepts `forwarded_from_message_id` without equivalent validation. `src/Http/Requests/SendMessageRequest.php:30`; `src/Http/Controllers/Api/MessageController.php:81`; `src/Actions/Messages/SendMessage.php:81-90`.
- Edit overwrites `body`, sets `edited_at`; max 5000 characters. `src/Services/MessageService.php:118-126`; `src/Http/Requests/UpdateMessageRequest.php:16-20`.
- Delete: `scope=me` hides per user through `ch_message_user_states.hidden_at`; `scope=all` is sender-only, deletes attachment files then soft-deletes the message. `src/Actions/Messages/DeleteMessage.php:23-41`; `src/Policies/MessagePolicy.php:37-51`; `src/Services/MessageService.php:128-146`.
- No edit history, version, tombstone state or revision table. `[F-source]` migration `:66-72`; `src/Models/Message.php:34-44`.

### 3.7 Search and pagination

**Partial.** `[F-source]`

- Conversation query: `src/Services/MessageService.php:61-67`; hidden-message and block filters `:68-84`.
- `paginate($after)` uses `LengthAwarePaginator` with `created_at > anchor.created_at`; no numeric tie-break. `src/Services/MessageService.php:90-103`; `src/Models/Message.php:76-85`.
- Body search is `where('body','like','%'.$query.'%')`, 2-character minimum, 20 per page. `src/Http/Controllers/Api/MessageController.php:41-57`; `src/Services/MessageService.php:105-116`.
- No participant/sender/date/attachment filters. `[F-source]` full source search found no such message-query parameters; frontend API accepts only `q/page/per_page` (`frontend/src/api/client.ts:259-267`).
- Search does not escape `%`, `_` or `\`, unlike contact search which uses `addcslashes()`. `[F-source]` `src/Services/MessageService.php:112-113`; `src/Services/ContactService.php:64`.
- `per_page` has no server-side upper bound on message, conversation, participant, contact and attachment endpoints. `[F-source]` `src/Http/Controllers/Api/MessageController.php:33,54`; `ConversationController.php:46`; `GroupParticipantController.php:38`; `ContactController.php:21`; `AttachmentController.php:30`.

### 3.8 Attachments and file storage

**Partial.** `[F-source]`

- Uploads store under a configured disk/folder with UUID-generated stored names; multiple files become an `album` JSON structure. `src/Services/AttachmentService.php:26-42,129-145`; `src/Actions/Messages/SendMessage.php:55-60`.
- Form request allows up to 10 files and applies size/extension rules. `src/Http/Requests/SendMessageRequest.php:16-31`; `src/config/chatify.php:49-59`.
- Service-side `assertAllowed()` checks client extension and size only; `getMimeType()` is stored as metadata, not used for true content sniffing. `src/Services/AttachmentService.php:98-127,139-145,426-445`.
- Default disk is `public`; `url()` returns `$this->storage()->url(...)` and `MessageResource` embeds those direct URLs. `src/config/chatify.php:8`; `src/Services/AttachmentService.php:406-411,447-450`; `src/Http/Resources/MessageResource.php:34-59`.
- Authenticated download endpoint exists but looks up only top-level `attachment->stored_name`; nested album items are not matched. `src/Http/Controllers/Api/AttachmentController.php:53-73`; `src/Services/AttachmentService.php:38-41`.
- Deletion on message/conversation deletion removes files. `src/Services/AttachmentService.php:194-232`; `src/Actions/Messages/DeleteMessage.php:35-40`; `src/Actions/Conversations/ClearConversationMessages.php:21-29`; `src/Actions/Conversations/DeleteConversation.php:19-29`.
- Orphan risk: `deleteConversationAttachments()` queries the `Message` model with `SoftDeletes`, so already soft-deleted messages’ files may be skipped. `[F-source]` `src/Models/Message.php:12,17`; `src/Services/AttachmentService.php:226-232`.
- No scheduled retention cleanup. `[F-source]` `src/Console/` contains only Build/Install/Publish; `src/ChatifyServiceProvider.php:48-54`.

`[R]` Private Laravel storage requires replacing direct disk URLs with an authorized stream/signed endpoint. Chatify’s direct-URL design cannot satisfy the revised requirement as-is.

### 3.9 Read receipts and unread counts

**Partial.** `[F-source]`

- One `last_read_at` per participant per conversation; no per-message `seen_at` or recipient list. `src/database/migrations/...:49`; `src/Models/ConversationParticipant.php:66-69`.
- Unread counts computed with `created_at > last_read_at`, excluding own messages. `src/Services/MessageService.php:155-172`.
- Broadcast via `ConversationInboxUpdated` with `unread_count`; no Laravel notification classes or aggregate unread table. `src/Services/InboxBroadcastService.php:18-43`; `src/Http/Resources/ConversationResource.php:20-44`.
- `MessageResource::read` uses the **viewer’s** `last_read_at`, so a sender who marked the conversation read can see their own message as read before recipient reads it; `ConversationRead` event is the accurate signal. `src/Http/Resources/MessageResource.php:19-28`; `src/Models/Message.php:92-99`; `src/Events/ConversationRead.php:38-45`.
- Unread counts exclude neither system messages nor hidden messages. `[F-source]` compare `src/Services/MessageService.php:68-84` with `:163-171`.
- Saved messages always report zero. `[F-source]` `src/Services/MessageService.php:157-159`.

### 3.10 Typing indicators

**Native.** `[F-source]`

- `UserTyping implements ShouldBroadcastNow`; private conversation channel, payload `conversation_id`, `user_id`, `is_typing`. `src/Events/UserTyping.php:13-44`.
- Server HTTP endpoint authorizes `view`, validates boolean, suppresses when blocked, dispatches event. `src/routes/api.php:49-50`; `src/Http/Controllers/Api/TypingController.php:20-47`.
- Uses 60/min `chatify-messages` limiter. `src/ChatifyServiceProvider.php:64-73`.
- Client sends stop after 1.8s idle; no server-side TTL. `frontend/src/composables/useTyping.ts:6,43-80`.
- It is a server event, not Echo `whisper`. `[R]` The custom design may keep either approach; a server TTL is recommended to avoid stale state.

### 3.11 Online/offline presence

**Native, but not a Laravel presence channel.** `[F-source]`

- Cache-based presence with 45-second TTL and heartbeat/offline endpoints. `src/Services/PresenceService.php:15-17,23-56`; `src/routes/api.php:80-81`; `src/Http/Controllers/Api/PresenceController.php:14-26`.
- Privacy via `active_status`, viewer-aware visibility. `src/Services/PresenceService.php:58-79`; `src/Services/UserSettingsService.php:63-69`; `src/Http/Resources/UserResource.php:44-55`.
- Broadcasts `UserPresenceChanged` to per-user private channels. `src/Events/UserPresenceChanged.php:13-43`; `src/Services/PresenceService.php:84-124`.
- `routes/channels.php` defines only two private channels, no presence channel, no `PresenceChannel`, no `whisper`. `src/routes/channels.php:8-17`.

### 3.12 Broadcasting and events

**Native and extensive.** `[F-source]`

Ten events, all `ShouldBroadcastNow` on private channels:

| Event | Payload | Channel / name | Dispatch |
|---|---|---|---|
| `MessageSent` | Full `MessageResource` | `chatify.conversation.{id}` / `MessageSent` | `src/Events/MessageSent.php:15-42`; `src/Actions/Messages/SendMessage.php:94` |
| `MessageUpdated` | `MessageResource` | conversation / `MessageUpdated` | `src/Actions/Messages/UpdateMessage.php:28` |
| `MessageDeleted` | `id`, `conversation_id` | conversation / `MessageDeleted` | `src/Actions/Messages/DeleteMessage.php:39` |
| `ConversationRead` | `conversation_id`, `user_id`, `read_at` | conversation / `ConversationRead` | `src/Actions/Messages/MarkConversationRead.php:31` |
| `ConversationInboxUpdated` | `ConversationResource` incl. `unread_count` | `chatify.user.{id}` / `InboxUpdated` | `src/Services/InboxBroadcastService.php:36-41` |
| `UserTyping` | `conversation_id`, `user_id`, `is_typing` | conversation / `UserTyping` | `src/Http/Controllers/Api/TypingController.php:40-44` |
| `UserPresenceChanged` | `user_id`, `is_online` | user / `UserPresenceChanged` | `src/Services/PresenceService.php:119-123` |
| `UserBlockChanged` | blocker/target/blocked/messaging IDs | user / `UserBlockChanged` | `src/Services/BlockService.php:152-166` |
| `GroupParticipantsChanged` | conversation, change type, actor, targets, count, preview | conversation / `GroupParticipantsChanged` | `src/Actions/Conversations/AddGroupParticipants.php:50`, `RemoveGroupParticipant.php:48`, `LeaveGroupConversation.php:43`, `UpdateGroupParticipantRole.php:37`, `TransferGroupOwnership.php:23` |
| `GroupMembershipRevoked` | conversation, user, reason | user / `GroupMembershipRevoked` | `src/Actions/Conversations/RemoveGroupParticipant.php:49-53`, `LeaveGroupConversation.php:44-45` |

Channel authorization: conversation channel requires a participant row; user channel requires self. `[F-source]` `src/routes/channels.php:8-17`; broadcast auth route `src/routes/api.php:96`; `src/Http/Controllers/Api/BroadcastAuthController.php:13-16`.

`[R]` The custom design will mirror the useful ID/state-only subset but avoid broadcasting full `MessageResource` payloads, which can include attachment URLs and body content.

### 3.13 Authentication and middleware

**Configurable, but headless defaults to Sanctum.** `[F-source]`

- API middleware comes from `chatify.api.middleware`, defaulting to `web,auth` when bundled web UI is enabled and `api,auth:sanctum` when web UI is disabled. `src/config/chatify.php:29-35`.
- `CHATIFY_API_MIDDLEWARE=web,auth` can force session auth + CSRF even with web UI disabled. `src/config/chatify.php:31-34`; `src/Console/InstallCommand.php:58`.
- The package itself has no CSRF middleware; CSRF comes from the host `web` group. `src/Http/Middleware/` contains only `SetLocaleFromRequest.php`.
- Broadcast auth is an authenticated API route. `src/routes/api.php:96`; `src/Http/Controllers/Api/BroadcastAuthController.php:13-16`.
- Rate limiters: 60/min messages and 10/min uploads. `src/ChatifyServiceProvider.php:64-73`; applied at `src/routes/api.php:42-43,49-52,60-67,86-91`.

`[F-project]` Our application uses session auth, CSRF, `auth.active` and `can:{action},{subject}` middleware. Chatify’s middleware string would need explicit configuration; our `auth.active` and `can:` checks are not part of its stack.

### 3.14 Extensibility and customization

**Narrow seam, not a persistence replacement.** `[F-source]`

- Only one contract: `RecipientResolver`, bound to a final default implementation. `src/Contracts/RecipientResolver.php:9-12`; `src/ChatifyServiceProvider.php:31`; `src/Services/DefaultRecipientResolver.php:10-23`.
- Seven model classes are config-overridable, but policies type-hint concrete package models and migrations assume the package schema. `src/config/chatify.php:10-18`; `src/Support/ChatifyModels.php:11-44`; `src/Support/ChatifyModel.php:21-30`; `src/Policies/ConversationPolicy.php:17`; `src/Policies/MessagePolicy.php:17`.
- All 14 services and ~20 actions are `final`. Representative evidence: `src/Services/AttachmentService.php:16`, `ConversationService.php:17`, `MessageService.php:17`, `PresenceService.php:13`; `src/Actions/Messages/SendMessage.php:20`, `DeleteMessage.php:14`; `src/Actions/Conversations/CreateGroupConversation.php:11`.
- Policies are final; Gate mapping could be re-registered from the host, but this is an inference from Laravel behavior, not a documented package seam. `src/Policies/ConversationPolicy.php:11`; `src/Policies/MessagePolicy.php:11`; `src/ChatifyServiceProvider.php:58-62`.
- Resources are non-final but instantiated directly, so subclassing alone does not change responses. `src/Http/Controllers/Api/ConversationController.php:49,68,98`; `MessageController.php:38,84,96`.
- Headless “mode” is only `web.enabled=false`; it disables web routes, not migrations, policies, DB persistence or broadcast channels. `src/config/chatify.php:128-133`; `src/ChatifyServiceProvider.php:40,42,46,123-130,132-137`.
- There is no API boot-config endpoint for a standalone SPA; config is embedded in Blade. `src/views/pages/app.blade.php:8`; `frontend/src/composables/useBootConfig.ts:18-26`; `src/routes/api.php:34-96`.
- Install/publish commands force-overwrite config, migrations, channels, views, assets and frontend source. `src/Console/InstallCommand.php:25-55`; `src/Console/PublishCommand.php:17-47`; `src/Console/BuildCommand.php:57-70`.

`[R]` Persistence, authorization semantics and response shaping cannot be swapped cleanly without maintaining a fork.

---

## 4. Complete requirement coverage matrix

| # | Requirement | Chatify native | Gap for our application | Custom design |
|---:|---|---|---|---|
| 1 | Direct messages | Native `[F-source]` `ConversationService.php:23-58,352-362` | None major | `messenger_conversations type=dm` + unique pair `[R]` |
| 2 | Group conversations | Native `[F-source]` `ConversationService.php:60-93` | Participant cap 50 from config `[F-source]` `config/chatify.php:147-155` | Configurable `[R]` |
| 3 | Group admins, roles, permissions | Native group management permissions `[F-source]` `ParticipantPermissionService.php:12-25` | No message-level group permissions; must integrate with our ACL `[F-source]` | `messenger_group_permissions` + `PermissionService` `[F-project]` / `[R]` |
| 4 | Participant add/remove | Native add/remove/leave/hide/block `[F-source]` `ConversationService.php:95-140,287-300` | No invite/accept/status lifecycle `[F-source]` | Explicit participant status `[R]` |
| 5 | Saved messages | Native `[F-source]` `ConversationService.php:302-350` | No dedicated route; fine via generic endpoints | Dedicated `type=saved` `[R]` |
| 6 | Message replies | Native `[F-source]` `SendMessage.php:68-79` | Forward validation inconsistency `[F-source]` `SendMessage.php:81-90` | Strict in-conversation FK `[R]` |
| 7 | Edit and delete | Native operations `[F-source]` `MessageService.php:118-146` | No history/version/tombstone; sender-only delete `[F-source]` | Revisions + version + tombstone `[R]` |
| 8 | Typing indicators | Native server event `[F-source]` `UserTyping.php:13-44` | No server TTL; server event not whisper | Ephemeral TTL strategy `[R]` |
| 9 | Read receipts | Partial `[F-source]` `MessageService.php:155-172` | One timestamp/conversation; viewer-side flag can mislead `[F-source]` | `messenger_read_states` + ID events `[R]` |
| 10 | Online/offline presence | Native cache/event `[F-source]` `PresenceService.php:15-124` | Not a true presence channel; hard-coded TTL | Ephemeral presence strategy `[F-doc]` / `[R]` |
| 11 | Attachments | Partial `[F-source]` `AttachmentService.php:129-145,406-450` | Default public disk/direct URLs; no MIME sniffing; album download gap; no retention | Private disk + authorized endpoint `[R]` |
| 12 | Message and attachment search | Message `LIKE` only `[F-source]` `MessageService.php:105-116` | No attachment search; no filters; unescaped wildcards; unindexed pattern | FULLTEXT + indexed metadata `[A]` / `[R]` |
| 13 | Notifications and unread counts | Broadcast unread counts `[F-source]` `InboxBroadcastService.php:18-43` | No notifications table/global unread; no Laravel Notifications | Queue fan-out + `messenger_notifications` `[R]` |
| 14 | Support ticket conversations | Absent `[F-source]` `Conversation.php:20-24` | Must add type/link without touching legacy tickets | `type=ticket` + `ticket_reference` `[F-project]` / `[R]` |
| 15 | Configurable retention | Absent `[F-source]` `config/chatify.php`; `ChatifyServiceProvider.php:48-54` | Major blocker | Policies + prune command + backup replay `[R]` |
| 16 | Responsive mobile/desktop UI | Bundled UI is Tailwind, not Vuetify `[F-source]` `frontend/package.json:12-30` | Must rebuild all UI in Vuetify | Existing Vuetify SPA `[F-project]` / `[R]` |

---

## 5. Three-approach comparison

### 5.1 Summary verdicts

| Criterion | A — Chatify + custom extensions | B — Chatify headless backend + Vuetify UI | C — Custom Laravel backend |
|---|---|---|---|
| Feature coverage | High out of the box; groups/saved/typing/presence native; retention/tickets/search/versioning missing | Same backend coverage; frontend rebuilt; gaps remain | All 16 designed explicitly; more initial implementation |
| Required custom development | High: retention, tickets, storage privacy, ACL bridge, revisions, search, membership lifecycle, middleware | High: same backend gaps + own SPA + boot config endpoint + API adapters | High but coherent: build exactly what is required |
| Database compatibility | Poor: destructive `dropIfExists` migration, `ch_*` UUID schema, no custom audit/version columns | Same schema risk; can configure table names but not semantics | Strong: new `messenger_*` tables only; legacy/AI untouched `[F-project]` |
| Authentication integration | `web,auth` possible; `auth.active`/`can:` must be added outside package | Explicit `CHATIFY_API_MIDDLEWARE=web,auth` required; no boot API | Native reuse of existing session/CSRF/ACL `[F-project]` |
| ACL integration | Final policies type-hint package models; semantics differ; must bridge or bypass | Same; custom frontend cannot fix backend semantics | `PermissionService` + policies + group roles from day one `[F-project]` |
| Realtime support | Strong native event set on private channels; full resource payloads | Strong backend events; Vuetify client must consume package names/payloads | Reverb/Echo ID-state events; compatible but requires validation `[F-doc]` / `[O]` |
| Attachment handling | Extension/size validation, UUID names; public disk/direct URLs by default; no retention | Need private disk config + authorized URLs; still no MIME sniffing/retention | Private disk, validated MIME/extension/size, authorized endpoint, retention reconciliation `[R]` |
| Security | Good baseline (basename, UUID names, policies), but direct URLs, user enumeration, unbounded pages, no DNS check in link preview | Same backend risks plus headless boot/CSRF gap | Controls designed for this app: private files, bounded pagination, no content in events/logs `[R]` |
| Performance | UUID indexes, `LIKE '%...%'`, unbounded `per_page`, timestamp-only `after` pagination | Same backend constraints | BIGINT keyset pagination, FULLTEXT/indexes, chunked jobs `[A]` / `[R]` |
| Maintainability | Fork/wrapper around final services; two authorization systems; package-specific conventions | Own UI but locked to package API/DB; no boot config endpoint | Single coherent architecture using project conventions `[F-project]` / `[R]` |
| Upgrade risk | High: forced publish overwrites, destructive migration, full-rewrite lineage, no in-repo upgrade guide | High: same package risk; custom frontend reduces UI overwrite but not backend | Low: no third-party messenger package to upgrade `[R]` |
| Long-term technical debt | Highest | Medium-high | Lowest for full requirements `[R]` |

### 5.2 Option A — Chatify v2 with custom extensions

**Feature coverage:** Broadest immediately. Chatify already implements DMs, groups with roles, saved messages, replies, editing, deletion, typing, presence, ten broadcast events and attachments. `[F-source]`

**Custom development required:** Configurable retention and scheduled purge; ticket conversations; private-disk authorized URL replacement; MIME sniffing; revisions/version/tombstones; invite/status lifecycle; attachment search; bounded pagination; `auth.active` and our `can:`/ACL integration; Vuetify UI replacement or coexistence.

**Database compatibility:** Unsafe. The package migration drops `ch_*` tables; table names are mostly configurable but `ch_message_user_states` is not; model/policy/service assumptions are package-specific. `[F-source]` migration `:14-28`; `MessageUserState.php:14`. A separate database would reduce blast radius but still leaves destructive upgrade behavior.

**Security/performance:** Good basics but direct public URLs by default, no true MIME-content validation, unbounded `per_page`, user enumeration endpoint, unescaped LIKE search and timestamp-only pagination. `[F-source]`

**Verdict:** `[R]` Not recommended. Highest technical debt: every major requirement gap touches final classes or package-owned schema.

### 5.3 Option B — Chatify headless backend with our Vuetify frontend

**Feature coverage:** Backend coverage same as A; all UI must be rebuilt in Vuetify. `[F-source]` `frontend/package.json:12-30` confirms bundled UI is Vue + Pinia + Tailwind 4.

**Auth integration:** Set `CHATIFY_API_MIDDLEWARE=web,auth` explicitly; headless default would otherwise be `api,auth:sanctum`. `[F-source]` `src/config/chatify.php:29-35`; `src/Console/InstallCommand.php:58`. Then add `auth.active` and `can:` checks around package routes or in middleware. No boot-config API exists, so our app must provide CSRF token, API base, feature flags and limits itself. `[F-source]` `src/routes/api.php:34-96`; `src/views/pages/app.blade.php:8`.

**ACL integration:** Still constrained by final package policies and concrete model type hints. `[F-source]` `src/Policies/*.php`; `src/ChatifyServiceProvider.php:58-62`.

**Maintenance:** The UI is decoupled from package upgrades, but backend gaps and destructive migration risk remain. Package controllers instantiate resources directly and expose package-specific JSON shapes; our Vuetify store must adapt to them. `[F-source]` `src/Http/Controllers/Api/*.php`.

**Verdict:** `[R]` Viable fallback if speed is dominant and the team accepts lock-in, feature gaps and a fork-prone backend. It is not the recommended foundation for a complete, long-lived messenger.

### 5.4 Option C — Completely custom Laravel backend and schema

**Feature coverage:** No native head start, but every requirement is designed in `revised-messenger-architecture.md` and `revised-messenger-database-design.md`: DM/group/saved/ticket types, group roles/permissions, membership lifecycle, replies, revisions, typing, read states, presence, attachments, search, notifications, retention and backup replay. `[R]`

**Database compatibility:** Strong. New `messenger_*` tables only; verified legacy `conversations`, `messages`, `tickets`, `attachments`, `customers`, `whatsapp_groups` and `ai_*` tables are untouched. `[F-project]`

**Auth/ACL:** Native reuse of session auth, CSRF, `auth.active`, `can:` and `PermissionService`; no second auth stack. `[F-project]`

**Realtime:** Reverb/Echo with ID/state-only events; compatibility still requires Phase C0 validation. `[F-doc]` / `[O]`

**Attachments:** Dedicated private disk, validated uploads, authorized downloads, retention reconciliation. `[R]`

**Security/performance:** No package direct-URL exposure, no unbounded package pagination, no destructive package migration, no final-service fork, no Tailwind dependency, BIGINT keyset indexes and chunked retention. `[R]`

**Verdict:** `[R]` **Recommended.**

### 5.5 What to borrow from Chatify without depending on it

`[R]` Optional, non-binding design references only:

- Group role names and four permission keys (`edit_info`, `add_members`, `remove_members`, `manage_admins`). `[F-source]` `ParticipantPermissionService.php:12-25`
- Self-conversation pattern for saved messages. `[F-source]` `ConversationService.php:302-350`
- Private conversation/user channel naming and participant-based authorization idea. `[F-source]` `src/routes/channels.php:8-17`
- Separation of typing, read, inbox, membership and presence events. `[F-source]` `src/Events/*.php`
- Path traversal defense via `basename()` and UUID stored file names. `[F-source]` `AttachmentService.php:133-137,413-419`

This is “option C with informed borrowing,” not Chatify installation.

---

## 6. Preservation and approval boundary

| Existing project requirement | Effect of recommendation C |
|---|---|
| Laravel 13 / PHP 8.4 | Preserved; no upgrade. `[F-project]` |
| Vue 3 + Vuetify 3 SPA | Preserved; new components follow existing patterns. `[F-project]` |
| Session auth + CSRF + `PermissionService` | Reused directly; no Sanctum for this task. `[F-project]` |
| No Inertia/Tailwind/Livewire | Honored; Chatify’s Tailwind frontend is not installed. `[F-source]` / `[F-project]` |
| Existing AI functionality | Untouched. `[F-project]` |
| Legacy WhatsApp tables | Untouched. `[F-project]` |
| Production data | Untouched in Phase B. |
| Redis | Not mandatory; only separately justified. `[R]` |
| Private attachment storage | Dedicated private `messenger` disk, authorized access only. `[R]` |

`[R]` **No implementation is authorized by this assessment.** Before Phase C, you must approve:

1. Foundation choice A / B / **C (recommended)**.
2. Reverb/Echo compatibility validation plan.
3. Group permission key catalogue.
4. Whether malware scanning is required.
5. Backup retention window and restore-replay procedure.
6. Whether encryption at disk/backup level is required.

---

## 7. Completion statement

`[R]` Chatify v2.0.0 was reassessed from actual source under the revised MySQL + private-filesystem architecture. It is a credible messenger implementation with strong native coverage of many features, but it fails the complete requirement set without destructive migrations, final-class workarounds, a second ACL model, public/private storage rework and a retention system it does not have.

**Recommendation: C — build a custom Laravel messenger behind new `messenger_*` tables, reusing the existing SPA, session/CSRF auth, ACL and private filesystem conventions.**

No package was installed, no migration was created or run, no application code was changed, no production data was modified, and Phase C has not started.
