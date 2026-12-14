# MyChatX 20.12.16

Development snapshot copied from `20.12.15` after the first-pass audit of 31 frontend pages.

## Scope
- Preserves the audited frontend, existing procedural PHP backend, database and audit report.
- Phase 2 target: secure signup, OTP verification, sign-in, session management, then real-time chat integration.
- Current application is a prototype. This copy does **not** mean backend authentication, OTP delivery, real messaging, calls, or AI execution are complete.
- Keep `20.12.15` unchanged as the previous snapshot.

## Next checks
1. Run browser smoke tests for all 31 pages and fix JavaScript/runtime errors.
2. Audit PHP registration and database migrations before extending authentication.
3. Implement OTP and login with CSRF, rate limits, password hashing, secure sessions and automated tests.
4. Implement messaging APIs and real-time transport after authentication is validated.

## UI redesign pass 1
- Redesigned `frontend/pages/chats` to match supplied mobile inbox, mobile conversation and desktop three-panel references using HTML/CSS/vanilla JS.
- Added responsive mobile brand/header, bottom tabs, floating compose, premium AI card, conversation action controls, contact cover and a demo attachment menu.
- Existing local-only text-message demo is preserved; calling, attachments, online presence and security badges are not connected to production services.
- Browser screenshots, real-device testing and backend integration are still required. Other pages retain their earlier design until their own redesign passes.
