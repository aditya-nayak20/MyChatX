# Optional WebSocket notification gateway (prototype)

This is a **single-process database-polling WebSocket gateway**, not Redis pub/sub and not true database event streaming. PHP remains the sole writer for messages. The gateway sends only `conversations_changed` invalidations, not message bodies. Browser must fetch changes from authenticated PHP APIs.

Setup: `pip install -r realtime/requirements.txt`, configure the same `MYCHATX_DB_*` credentials used by PHP, set identical **random 32+ character** `MYCHATX_WS_SECRET` for both PHP and Python, and set `MYCHATX_WS_ORIGINS` to exact allowed frontend origins (for example `http://localhost`). Start locally: `uvicorn server:app --app-dir realtime --host 127.0.0.1 --port 8765`. For production, put it behind a WSS reverse proxy and configure strict origins.

PHP `POST backend/api/ws-ticket.php` requires an authenticated session and CSRF token; it returns a 60-second signed ticket. Connect to `ws://127.0.0.1:8765/ws?ticket=...` in local development only. Production: `wss://YOUR_DOMAIN/ws?ticket=...`. Never put credentials in committed files. Tickets are bearer credentials, can be replayed until expiry, and may appear in proxy access logs; disable query-string logging and use short expiry. This prototype has **no revocation or one-time nonce tracking**, no per-connection resource limits, and queries MySQL every two seconds per connected client. Do not deploy at scale. Use Redis pub/sub or Streams, centralized session revocation and production-grade throttling before launch.

WebSocket frontend integration is opt-in; existing HTTP polling continues as a fallback. No E2EE, WebRTC, or direct WS sending is implemented.
