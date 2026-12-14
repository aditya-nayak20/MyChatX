# MyChatX 26.12.00 Backend — Phase 2 Foundation

**Status:** APIs implemented in source; not deployed or integration-tested. PHP 8.3+, PDO MySQL, procedural Core PHP.

## Setup
1. Create database `mychatx` in MySQL.
2. Run `database/migrations/001_auth_users.sql` then `database/migrations/002_messaging.sql`, then `database/migrations/003_email_verification.sql`, then `database/migrations/004_presence_typing.sql`, then `database/migrations/005_read_receipts.sql`, then `database/migrations/006_delivery_receipts.sql`, then `database/migrations/007_message_idempotency.sql`, then `database/migrations/008_message_replies.sql`, then `database/migrations/009_message_actions.sql`, then `database/migrations/010_message_deletion.sql`.
3. Configure environment variables `MYCHATX_DB_HOST`, `MYCHATX_DB_PORT`, `MYCHATX_DB_NAME`, `MYCHATX_DB_USER`, `MYCHATX_DB_PASSWORD` in Apache/PHP; do not commit credentials.
4. Serve the repository from Apache on localhost or HTTPS. Never use `file://`.
5. Set `MYCHATX_MAIL_FROM` to a valid sender address and `MYCHATX_OTP_PEPPER` to a securely generated random secret (at least 32 characters). Configure a working mail transport for PHP `mail()` (Windows XAMPP does not normally send mail without SMTP configuration). Keep the pepper secret and stable; rotating it invalidates outstanding codes.\n6. Registration creates **pending** accounts and attempts email delivery. Verify before login. No automatic sign-in occurs.

## Endpoints\n- `POST backend/api/verify-email.php` → verify email with JSON `{\"email\":\"user@example.com\",\"code\":\"123456\",\"csrf_token\":\"...\"}`; code is never returned by API.\n- `POST backend/api/resend-verification.php` → request new code with JSON `{\"email\":\"user@example.com\",\"csrf_token\":\"...\"}`. Requires CSRF from `auth.php?action=csrf`.
- `GET backend/api/register.php` → registration CSRF; `POST` → pending user registration (separate `mychatx_reg` session).
- `GET backend/api/auth.php?action=csrf` → CSRF token for auth and messaging mutations.
- `POST backend/api/auth.php?action=login` → session login; active accounts only.
- `GET backend/api/auth.php?action=me` → current active user.
- `POST backend/api/auth.php?action=logout` → clear session.
- `GET backend/api/conversations.php` → current user's conversations.
- `POST backend/api/conversations.php` → create direct/group conversation; body: `{"type":"direct","member_ids":[2],"csrf_token":"..."}`. Group requires at least three distinct members including creator.
- `GET backend/api/messages.php?conversation_id=1&before_id=100` → up to 50 messages in ascending order, with `has_more`. Use `before_id` for older messages or `after_id` for newer messages (never both).
- `POST backend/api/messages.php?conversation_id=1` → send text; body `{"body":"Hello","csrf_token":"..."}`.

Mutations require JSON, same-origin and CSRF token (in JSON or `X-CSRF-Token` header). Sessions use HttpOnly and SameSite Strict cookies. HTTPS is required except local loopback. Queries use prepared PDO statements. Message APIs check conversation membership.

## Critical limitations / next work
- **No production launch**: endpoints have not yet been exercised against a running MySQL instance or tested in browsers.
- OTP verification and PHP mail transport hooks are implemented but **not tested**; SMTP/mail delivery must be configured. Password reset, login/OTP UI wiring, global IP rate limiting and brute-force protection remain to be implemented.
- Sessions are PHP-native; add session storage hardening, rotation policy, audit logging, logout-all and session revocation before production.
- Conversation creation currently allows duplicate direct conversations; add a canonical direct pair constraint and transactional uniqueness strategy.
- Messages are plain text in the database, **not end-to-end encrypted**. No real-time push/WebSockets, delivery receipts, media uploads or attachments.
- Groups, channels, communities, calls, AI, notifications, linked devices and passkeys need separate backend modules and tests.
- Apply migrations only after backing up your database; review SQL and permissions for your environment.

## Phase 3: Incremental message synchronization
The Chats UI polls every five seconds while the tab is visible, uses `after_id` to fetch new messages, and loads older messages with `before_id` on upward scroll. This is **HTTP polling**, not WebSockets or instant delivery. The frontend and backend have not been run together in a browser/MySQL environment yet. Load tests, reconnect handling, unread state, delivery/read receipts, duplicate direct-chat prevention and production session/rate limiting remain outstanding.

## Phase 4: Presence and typing (HTTP polling, not WebSockets)
- `POST backend/api/presence.php` with JSON `{"csrf_token":"..."}` records current user activity; `GET backend/api/presence.php?conversation_id=N` returns online flags for other active conversation members. Online means heartbeat within 45 seconds, not guaranteed real connectivity.
- `POST backend/api/typing.php?conversation_id=N` with JSON `{"typing":true,"csrf_token":"..."}` updates a seven-second typing signal; `typing:false` clears it. `GET` returns active typing names. All endpoints require an authenticated session and conversation membership for reads and typing.
- Chats page sends activity and polls approximately every five seconds while visible. This is a first-pass integration, **not browser/database tested**.
- **Privacy/production gaps:** No presence visibility controls, block enforcement, per-IP rate limiting, WebSocket delivery, reconnect protocol, or production monitoring. Heartbeat and typing state are server-visible metadata. No E2EE is implemented.

## Phase 5: Unread counts and read cursors
- `GET backend/api/conversations.php` includes `unread_count` (messages from other users with ID greater than the current user's read cursor).
- `GET backend/api/read-receipts.php?conversation_id=N` returns members' last-read message IDs, subject to membership checks.
- `POST backend/api/read-receipts.php?conversation_id=N` with JSON `{"message_id":123,"csrf_token":"..."}` advances only the authenticated member's read cursor after verifying the message belongs to the conversation.
- Chats UI displays unread badges, filters unread chats, and acknowledges fetched messages when the chat is visible. This is **read cursor tracking**, not transport delivery acknowledgement or verified display/read of every individual message. It does not implement blue ticks or E2EE.
- Run migration 005 only once; it uses ALTER TABLE and is not idempotent. Back up before applying. No database/browser integration test has been performed.

## Phase 6: Delivery acknowledgements and message status
- Apply `database/migrations/006_delivery_receipts.sql` **once** after migration 005 (non-idempotent ALTER TABLE).
- `POST backend/api/delivery-receipts.php?conversation_id=N` accepts JSON `{"message_id":123,"csrf_token":"..."}`. Only authenticated conversation members can advance their own delivery cursor, and the message must belong to the conversation.
- `GET backend/api/message-status.php?conversation_id=N` returns member delivery/read cursors for a member of that conversation.
- Chats UI acknowledges fetched messages while visible and shows `Sent`, `Delivered`, `Read` based on other members' cursor values. In group chats, delivered/read labels require **all active other members** to have advanced their cursor. This is a **client-fetch acknowledgement**, not a device-level push delivery guarantee, and is not WebSocket based. There is no E2EE.
- **Important:** Status is a best-effort cursor-based prototype, not reliable WhatsApp-equivalent ticks. Integration tests and UI/browser checks have not been run. The previous frontend had a literal escaped newline in one code path; this phase replaces it with a normal line break.

## Phase 8: WebSocket reconnect and migration corrections
- Chat client now reconnects with capped exponential backoff, closes its WebSocket while the document is hidden, and reconnects when visible again. HTTP polling remains enabled as fallback. WebSocket server is still a database-polling invalidation prototype, not Redis pub/sub.
- Migration 002 corrected: the original SQL repeated PRIMARY KEY(id) in conversations/messages and would fail on a fresh MySQL install. If migration 002 was already applied successfully using a manually corrected copy, do not re-run it.
- The chat JS source had an accidental literal backslash-n outside a string; corrected in this phase. No runtime/browser tests were performed.

## Phase 9: Idempotent message submission
- Run migration `007_message_idempotency.sql` **once** after 006, after a database backup. It adds a nullable UUIDv4 client key and a unique constraint on (conversation_id, sender_id, client_message_id).
- `POST backend/api/messages.php?conversation_id=N` now requires JSON `client_message_id` (lowercase UUIDv4), `body`, and `csrf_token`. First successful submission returns HTTP 201 with `duplicate:false`. An identical retry returns HTTP 200 with the same `message_id` and `duplicate:true`. Reusing a key for different text returns HTTP 409.
- Chats frontend reuses the same key for a manual retry of the same text in the same conversation following a request failure. No automatic background retry, persistent offline queue, or cross-device retry persistence exists. Changing text intentionally generates a new key. Browsers must support `crypto.randomUUID()` in a secure context (localhost or HTTPS).
- **Compatibility:** Old clients that POST without `client_message_id` now receive HTTP 422 and must be updated. Existing rows retain NULL keys. MySQL migrations and live browser integration remain untested.

## Phase 10: In-conversation message search
- `GET backend/api/search-messages.php?conversation_id=N&q=text` returns up to 50 newest matching text messages, after verifying the authenticated user is an active member of the conversation. Queries are literal SQL LIKE searches, not full-text indexed search; large histories may require a dedicated search index.
- Chats search button opens a prompt and renders a dismissible results panel. Clicking a result scrolls/highlights it only when the message is already loaded in the DOM. Otherwise the UI advises scrolling into older history; direct jump-to-message is not implemented yet.
- Search text and message bodies are sent to the PHP server and stored as existing plaintext message content; there is no E2EE. PHP/MySQL/browser integration tests have not been performed.

## Phase 11: Message replies
- Run `database/migrations/008_message_replies.sql` once after migration 007, with a database backup. Adds nullable `messages.reply_to_message_id` and a foreign key to messages.
- POST messages accepts optional `reply_to_message_id`; backend checks the target exists **in the same conversation**. The idempotency key cannot be reused with a different reply target.
- GET messages now includes `reply_to_message_id`. Chat UI offers a reply action, composer preview and cancel. Display currently shows the referenced message ID, not a fetched original-message excerpt. Edit, forward, delete, and star are not implemented.
- No PHP/MySQL/browser integration test has been run. Apply migration before using updated APIs.

## Phase 12: Message edit and personal stars
- Apply `009_message_actions.sql` **once** after 008, with a database backup. Adds `messages.edited_at` and `message_stars`.
- `POST backend/api/message-actions.php` accepts authenticated CSRF-protected JSON: `{"action":"edit","message_id":123,"body":"updated","csrf_token":"..."}` or `{"action":"star"|"unstar","message_id":123,"csrf_token":"..."}`. Editing is sender-only and limited to 15 minutes using the database UTC clock; starred state is per user.
- `GET backend/api/starred-messages.php` returns at most 100 starred messages in conversations the user currently belongs to.
- Chats UI has Edit and Star buttons. Current UI does not load existing starred state, does not expose Unstar, and the separate Starred Messages page is not yet wired to this API. No delete/forward support yet. Edits to already-loaded messages in another browser are not refreshed by the incremental message polling; a full reload is required. No browser/MySQL integration tests were performed.

## Phase 13: Message deletion (prototype)
- Run `010_message_deletion.sql` **once** after 009, with a database backup. It adds a global deletion timestamp and a per-user hidden-message table.
- `POST backend/api/delete-message.php` takes CSRF-protected JSON `{"message_id":123,"scope":"me"|"everyone","csrf_token":"..."}`. The user must be an active conversation member. `me` hides the message only for that user; `everyone` requires original sender and message created within 60 minutes (database UTC clock). Global delete clears message body but retains metadata and a tombstone.
- GET message pagination and search exclude personally hidden messages. Global tombstones remain in message history. This is **not** guaranteed erasure of logs, backups, other clients' cached copies, screenshots or previously delivered notifications. Conversation previews, unread counts, stars and other secondary endpoints may still require deletion-aware filtering.
- Chat UI uses a basic two-confirmation deletion flow. Already-loaded messages in other browsers are not automatically refreshed. Delete for everyone may be inaccessible after 60 minutes. Forwarding and robust multi-device deletion sync remain unimplemented.
- No PHP/MySQL/browser integration testing has been completed; run migration before enabling this code.

## Phase 14: Text forwarding and conversation-list fix
- `POST backend/api/forward-message.php` accepts `message_id`, `target_conversation_id`, UUIDv4 `client_message_id` and `csrf_token`. Source and destination membership are checked; personally hidden and globally deleted source messages cannot be forwarded. Forward creates a fresh plaintext text message with the requesting user as sender. It does not preserve attribution or original message lineage. UUID key prevents identical duplicate inserts, but a new key can intentionally create another forward.
- Chats UI provides a basic prompt listing other conversations and accepts a destination conversation ID. This is not a polished conversation picker and a failed request is not automatically retried.
- Fixed a PHP single-quoted SQL literal in `conversations.php` that prevented PHP parsing. Conversation previews and unread counts now exclude personally hidden messages and use tombstone text for globally deleted messages. This does not guarantee live synchronization of edits/deletions in already-open browser sessions.
- No migrations are required for this phase beyond 001–010. PHP lint, live database and browser tests have not been run.

## Phase 15: Starred Messages page integration
- `frontend/pages/starred-messages/index.html` now uses `starred-messages-live.js` rather than local demo messages. Authenticated GET `starred-messages.php` loads at most 100 saved text messages; search filters those 100 client-side. Unstar uses CSRF-protected `message-actions.php`; Copy uses browser Clipboard API.
- Starred API now excludes per-user hidden and globally deleted messages. It does not implement pagination beyond 100, media stars, message deep links, or instant synchronization with other open browser tabs. Chat page star buttons do not yet load existing starred state.
- No new migration. Requires previous migrations through 010. PHP/MySQL/browser integration tests have not been run.

## Phase 16: Star toggle and conversation links
- Message GET pagination includes per-user `is_starred` computed via `message_stars`; the chat star button now reflects the server state on load and toggles `star`/`unstar` with CSRF-protected requests.
- The chat link button copies a URL containing `conversation_id` and `message_id`; current startup opens the conversation but does **not** scroll to or fetch the exact message. Clipboard access requires browser permission/secure context.
- This phase does not add a migration. Requires previous migrations 001–010; no live PHP/MySQL/browser integration tests were run. Existing loaded star states may become stale across tabs until reloaded.

## Phase 17: Message deep links and context jump
- `GET backend/api/message-context.php?conversation_id=N&message_id=M` requires authentication, active membership and a visible target message. Returns a bounded window of up to 51 messages with IDs within target ±25, excluding per-user hidden messages. This is an ID-range window, not guaranteed to include 25 neighboring messages in a busy multi-conversation database.
- Chat page recognizes `conversation_id` and `message_id` query parameters and loads/highlights the target. Search results now use the context endpoint if a message is not currently rendered. No server-side cross-device event synchronization has been implemented.
- Context jump replaces currently rendered message history and may require scrolling or re-opening to recover the usual latest-message view. PHP/MySQL/browser integration testing remains outstanding. No new migration is needed beyond 001–010.

## Phase 18: Multi-device loaded-message sync (polling)
- `GET backend/api/message-sync.php?conversation_id=N&ids=1,2,3` requires authentication and active conversation membership. Accepts up to 100 numeric message IDs and returns only currently visible-to-user messages, including edit/delete tombstone and personal star status. Missing IDs indicate messages hidden for the user or no longer available.
- Chats UI checks up to 100 rendered messages during the existing 5-second visible-tab polling cycle and replaces changed bubbles. The endpoint does not provide push notifications, does not synchronize messages not currently rendered, and does not guarantee delivery within five seconds (network, tab visibility and polling errors may delay it). Existing WebSocket invalidation only watches new message IDs, not edits or deletes.
- No database migration. Requires 001–010. No live PHP/MySQL/browser integration tests performed.

## Phase 19: WebSocket mutation invalidation and starter checks
- Optional Python WebSocket gateway snapshot now compares the highest message ID, highest edited timestamp and highest delete-for-everyone timestamp for each of up to 100 member conversations. Changes emit `conversations_changed` so the existing chat client refreshes visible messages via authenticated PHP APIs.
- **Limitations:** Gateway still polls MySQL per connected client every 2 seconds. Timestamp aggregates have one-second resolution and can miss some rapid updates or edits of older messages when a newer edited timestamp already exists. Per-user Delete for Me and Star/Unstar do not emit WebSocket invalidations; they rely on the existing 5-second visible-tab polling. This is not a scalable event bus or guaranteed instant delivery.
- Added `tests/test_realtime_static.py` and `tests/README.md` with standard-library static checks. Run `python -m unittest discover -s tests -p 'test_*.py'` from `26.12.00`. These checks are **not** MySQL, PHP, WebSocket, or browser integration tests; no live environment was exercised in this change.

## Phase 20: Expanded WebSocket invalidation
- Optional Python gateway snapshot now includes per-user hidden-message counts and star counts plus sum of starred message IDs, so Star/Unstar and Delete for Me can trigger `conversations_changed` events in addition to new/edit/delete-for-everyone changes.
- Mutation timestamps are compared at microsecond resolution when supported by the MySQL column type. Existing columns may have only second precision. The MAX timestamp aggregate can still miss edits of older messages when a newer edit already exists; star fingerprints can theoretically collide. This is a best-effort invalidation signal, not a reliable ordered event stream.
- The gateway continues polling MySQL every two seconds per connection, with client-side five-second fallback polling. Redis Pub/Sub, guaranteed delivery, persistent event IDs, integration tests, and production scaling remain unimplemented. No database migration was added. Static checks were updated but not executed in a live runtime.

## Phase 22 (partial): private file attachment backend
- Apply `database/migrations/011_attachments.sql` after 001–010 (back up database first).
- `POST backend/api/upload-attachment.php`: authenticated multipart request with `conversation_id`, `csrf_token` and `file`; max 10 MiB, JPEG/PNG/WebP/PDF/TXT only; server MIME sniffing; membership check. Creates a text placeholder message and a linked attachment record.
- `GET backend/api/list-attachments.php?conversation_id=N`: authenticated, membership-scoped list of up to 100 non-hidden, non-globally-deleted attachments.
- `GET backend/api/download-attachment.php?attachment_id=N`: authenticated download only for conversation members, excluding personally hidden and globally deleted messages.
- **Important deployment requirement:** `backend/private_uploads` must be outside the publicly served document root or explicitly denied by the web server. The supplied `.htaccess` protects Apache configurations that honor it, **not Nginx or misconfigured Apache**. Verify direct file URLs are inaccessible before use.
- **Not yet implemented:** chat UI file picker/list display, inline image previews, voice/video files, antivirus/content scanning, quota/retention cleanup, E2E encryption, and live PHP/MySQL/browser testing. Do not deploy publicly until those security and runtime checks are complete.

## Phase 23: Chat attachment UI (initial)
- The chat attachment (+) button now opens a file picker for JPEG/PNG/WebP/PDF/TXT files up to 10 MiB, submits multipart form data to the Phase 22 upload endpoint, and refreshes messages/conversations.
- In an open chat, the **Media, links & docs** details link now opens a conversation-scoped list of shared files with authenticated download links.
- The chat still displays attachment messages as a text placeholder. No inline thumbnails, voice/video upload, progress bar, resumable uploads, antivirus scan, or automatic cleanup.
- **Deployment:** apply migration 011, configure PHP upload_max_filesize and post_max_size to allow 10 MiB, and ensure private_uploads is inaccessible by direct HTTP requests. Do not treat this feature as production-tested: no PHP/MySQL/browser integration tests were run.

## Phase 24: Authenticated image preview (initial)
- The Shared Files panel now provides an explicit **Preview image** action for JPEG, PNG and WebP attachments. It fetches the attachment using the authenticated download endpoint, verifies the response MIME type and size, and displays it in a dismissible overlay. Object URLs are revoked on dismissal.
- Preview requires a valid signed-in session and Phase 22's `011_attachments.sql` migration. This is **not** an inline thumbnail inside message bubbles; it loads the image on demand. PDF and TXT remain download-only. No video, voice, upload progress or mobile-device runtime testing is included.

## Phase 25: Voice notes (initial)
- The chat composer now has a microphone button using browser MediaRecorder. Tap once to start, again to stop; recording stops automatically after 60 seconds. The browser asks for microphone permission; HTTPS or localhost is required.
- After recording, the user confirms sending or discards. Voice notes use the existing authenticated attachment upload with a 5 MiB voice limit, and appear as [Voice message] placeholders in message history.
- Supported server-detected MIME types include audio/webm, video/webm (browser-generated WebM audio), audio/ogg, application/ogg, audio/mp4, audio/x-m4a. Actual browser and server MIME detection may differ; test target browsers and PHP finfo. No transcoding or antivirus scanning.
- Voice playback is available from the Shared Files panel after an authenticated download. Voice notes do **not** yet render as inline audio players in message bubbles; no waveform, background recording, draft persistence or E2E encryption.
- Migration 011, private upload access controls, PHP upload limits and live end-to-end tests remain mandatory before production use.

## Phase 26: Inline voice player (initial)
- Chat messages with matching audio attachment records now show an on-demand **Play voice note** button. The browser fetches audio through the authenticated attachment download API and renders native audio controls inside the message bubble.
- The implementation rehydrates players after message load and message mutation sync. Only the latest 100 shared attachment records are returned by the listing API, so older voice messages may not show inline controls.
- Audio is downloaded into a browser Blob when clicked; this is not streaming, and playback requires supported MIME types and browser codecs. There is no waveform, recording timer UI, E2E encryption, or production browser testing.

## Phase 27: Small video sharing (initial)
- File picker accepts MP4 and WebM videos, up to 10 MiB. Upload API identifies video/mp4 and video/webm with server-side MIME sniffing and creates a [Video message] placeholder. Existing private attachment download and conversation membership checks apply.
- Chat bubbles show an on-demand Load video button; video is fetched as an authenticated Blob and rendered using native HTML5 video controls. No external video URL is exposed, and there is no transcoding, thumbnail generation, streaming/range support, or compression.
- Some audio-only WebM recordings are detected as video/webm by PHP finfo; filenames starting with voice- are treated as voice notes by the UI. This heuristic is not a security boundary and should be replaced with explicit media metadata in a later migration.
- Only the latest 100 attachment records are returned by the listing API. Live PHP/MySQL and browser compatibility testing remains outstanding. Do not publicly deploy before verifying private upload access controls and malware/content scanning.

## Phase 28: Message reactions (initial)
- Apply `database/migrations/012_message_reactions.sql` after 011 (back up the database first). A user can set one reaction per message, replace it or remove it.
- `POST backend/api/message-reactions.php`: JSON `message_id`, `emoji` (👍 ❤️ 😂 😮 😢 🙏 or empty to remove), and `csrf_token`. Membership, hidden-message, global-deletion and rate-limit checks apply.
- `GET backend/api/message-reactions.php?conversation_id=N&ids=1,2`: up to 100 IDs, returns counts and whether the current user reacted.
- The chat UI now offers a basic prompt-based emoji picker and reaction chips with counts; chips toggle the current user's reaction. The client refreshes reactions during message loads and fallback polling.
- **Limitations:** prompt UI is provisional; reaction changes are polled rather than instantly pushed via WebSocket; reaction GET requires migration 012; PHP/MySQL and browser integration tests have not been run.

## Phase 29: Inline emoji reaction picker
- The chat message reaction button now opens a compact six-emoji picker inside the selected message bubble instead of a browser prompt. Includes a Remove action, keyboard focus on the first option, Escape dismissal and outside-click dismissal.
- Reaction persistence still uses the Phase 28 `message-reactions.php` API and requires migration `012_message_reactions.sql`.
- **Limitations:** this is a functional UI iteration, not a full WhatsApp-style floating/positioned context menu. Reactions still refresh through API polling, and browser/PHP/MySQL integration tests have not been run.

## Phase 30: Grouped message actions menu
- Message bubbles now group existing Reply, React, Edit (sender only), Star, Copy Link, Forward and Delete controls under an accessible `⋯` toggle. The menu starts closed and opening another message's menu closes the previous one.
- Existing API permissions and action limitations remain unchanged. This is a client-side organization improvement, not new server authorization.
- **Limitations:** the menu is inline rather than a positioned popover; keyboard focus management and mobile long-press behavior remain future work. Live browser tests have not been run.

## Phase 31: Conversation pinned messages
- Apply `database/migrations/013_pinned_messages.sql` after 012 (back up first). Pin/unpin actions are available to active conversation members for visible, non-deleted messages. Up to **three** pinned messages per conversation; a transaction and conversation-row lock serialize concurrent pin requests.
- `POST backend/api/pinned-messages.php`: JSON `message_id`, `action` (`pin` or `unpin`), and `csrf_token`.
- `GET backend/api/pinned-messages.php?conversation_id=N`: returns up to three visible pins. Chat UI shows a pinned-message strip and a pin action in each message's ⋯ menu. Clicking a pin attempts to jump to that message.
- **Limitations:** pins are shared at the conversation level; any active member may unpin them (no admin-only rules). Personally hidden or globally deleted messages are filtered from GET. No pin expiration, real-time push, PHP/MySQL integration tests or browser tests yet.

## Phase 32: Per-user chat archive and unarchive
- Apply `database/migrations/014_chat_archive.sql` after 013; back up the database first. The new `conversation_archives` table tracks each user's archived conversations separately, without deleting chats or messages.
- `POST backend/api/chat-archive.php` accepts JSON `conversation_id`, `action` (`archive` or `unarchive`) and `csrf_token`. Active conversation membership is required.
- `GET backend/api/conversations.php` now returns `is_archived`. The chat list has an Archived filter and per-chat Archive/Unarchive controls. Archived chats are excluded from All, Groups and Unread filters.
- **Limitations:** archived chats remain accessible; new incoming messages do not automatically unarchive them. The list API returns only the latest 100 conversations. Live PHP/MySQL/browser tests have not been run.

## Phase 33: Chat mute preferences
- Back up the database and apply `database/migrations/015_chat_mutes.sql` after migration 014.
- `POST backend/api/chat-mute.php`: JSON `conversation_id`, `duration` (`8h`, `1w`, `always`, or `off`) and `csrf_token`. Active conversation membership required; expiry timestamps are stored in UTC. `NULL` expiry means muted indefinitely.
- `GET backend/api/conversations.php` includes `is_muted` and `muted_until` for the requesting user. Chat list displays a bell control and a muted icon with duration details; the current selection uses a basic browser prompt.
- **Important:** this phase stores mute preferences only. Notification delivery services must explicitly consult `conversation_mutes` to suppress push/desktop alerts. Chat messages, unread counts and polling remain active; no real PHP/MySQL/browser integration tests were performed.

## Phase 34: Per-user pinned chats
- Back up the database and apply `database/migrations/016_chat_pins.sql` after migration 015.
- `POST backend/api/chat-pin.php`: JSON `conversation_id`, `action` (`pin` or `unpin`) and `csrf_token`. Membership and active-account checks apply. Up to three pinned chats per user, serialized using a user-row lock.
- `GET backend/api/conversations.php` includes `is_pinned` and orders pinned chats before others. The chat UI displays a pin icon and a pin/unpin control; pinned chats appear first within each selected filter, including Archived.
- **Limitations:** the conversations API still caps results at 100; pinned conversations beyond that limit may not appear. No drag-and-drop ordering or pin reorder, and no live PHP/MySQL/browser integration tests yet.

## Phase 35: Mark chat unread / read
- Back up and apply `database/migrations/017_manual_unread.sql` after migration 016.
- `POST backend/api/chat-unread.php`: JSON `conversation_id`, `action` (`unread` or `read`) and `csrf_token`. Active membership required. `unread` sets a per-user manual marker without rolling back read receipts. `read` removes the marker and advances the read cursor to the latest message.
- `GET backend/api/conversations.php` now returns `is_marked_unread`. The Unread filter includes manually marked chats; the list displays a dot when no actual unread messages exist, plus a Mark Read/Unread control.
- **Limitations:** opening a chat does not yet clear the manual unread marker automatically; use Mark as Read. The feature is not equivalent to undoing already-sent read receipts. No live PHP/MySQL/browser tests were run.

## Phase 36: Per-chat theme and wallpaper
- Back up the database and apply `database/migrations/018_chat_appearance.sql` after migration 017.
- `GET backend/api/chat-appearance.php?conversation_id=N` reads the signed-in user's chat appearance (defaults: blue/dots). `POST backend/api/chat-appearance.php` accepts JSON `conversation_id`, `theme` (blue/green/purple/slate), `wallpaper` (dots/plain/grid/warm), and `csrf_token`. Active conversation membership is checked.
- In Chats, open the details sidebar and select **🎨 Theme & wallpaper**. A native dialog lets the user select and save preferences. CSS scopes the outgoing bubble color and chat wallpaper to the current conversation; switching chats loads its saved preferences.
- **Limitations:** predefined colors/patterns only; no image uploads, custom wallpapers, dark mode or cross-device live update. Live PHP/MySQL and browser integration tests have not been run.

## Phase 37: Disappearing text messages (initial implementation)
- Back up the database, then apply `database/migrations/019_disappearing_messages.sql` after 018. Adds `messages.expires_at` and a conversation-wide retention setting.
- `GET backend/api/disappearing-settings.php?conversation_id=N` reads duration. `POST backend/api/disappearing-settings.php` accepts JSON `conversation_id`, `duration_seconds` (0, 86400, 604800 or 7776000) and `csrf_token`. Group admins and direct-chat members can change the setting.
- New **text messages sent through `messages.php`** receive a UTC expiry timestamp at insertion; existing messages do not change. GET messages filters expired rows. Chat Details has an ⏳ Disappearing messages dialog.
- **Required scheduled cleanup:** run `php backend/cron/expire-messages.php` via the server's PHP CLI every minute, using the same DB environment variables as the web app. The job permanently deletes expired rows in batches; FK cascade behavior must be verified against your deployed schema.
- **Security and completeness limitations:** This is **not yet a complete privacy/retention guarantee**. Other endpoints (message search, forwarding, attachments, starred messages, conversation previews, etc.) have not all been updated to filter expired messages; the scheduled cleanup is essential. Attachments may leave files on disk even if their DB rows are deleted. Messages created via upload/forward endpoints are not yet assigned an expiry. Do not represent this as end-to-end secure or production-ready. Live PHP/MySQL, CLI and browser tests have not been run.

## Phase 38: Expiry integration (incremental)
- Requires Phase 37 migration `019_disappearing_messages.sql` and the existing minute-by-minute CLI expiry job; no new migration in this phase.
- Upload and forward endpoints now assign `messages.expires_at` using the destination conversation's current expiry policy. Source forwards reject expired messages.
- Search, starred, sync, context, reactions, pinned messages, edit/delete actions, attachment listing/download, and conversation previews/counts now filter expired messages where applicable.
- The CLI cleanup collects private attachment filenames before deleting message records and unlinks them **after successful DB commit**. It logs file cleanup failures; operators must reconcile any orphaned files. Never expose `private_uploads` over HTTP.
- **Not production verified:** No live PHP/MySQL, migration, browser or filesystem tests were performed. Validate foreign-key cascade/reply relationships, MySQL compatibility, and all other consumers before deployment. Scheduled cleanup is required; it is not secure deletion of backups, copies, screenshots, downloaded files, or cached content. Any filesystem unlink failure may leave orphaned files. Review any other message-writing or reading endpoints added later.
