# MyChatX Backend
Procedural Core PHP + PDO/MySQL. Phase 1 registration is available at `backend/api/register.php` (GET CSRF, POST JSON registration).
Create a MySQL database `mychatx`, run `database/migrations/001_auth_users.sql`, and configure environment variables `MYCHATX_DB_HOST`, `MYCHATX_DB_PORT`, `MYCHATX_DB_NAME`, `MYCHATX_DB_USER`, `MYCHATX_DB_PASSWORD`.
Run via a local Apache/PHP server serving the project root. The signup page fetches `../../../backend/api/register.php` on the same origin. Do not open the HTML with `file://`.
This first phase stores registrations as `pending`; no OTP or login exists yet. The session attempt limit is not a substitute for IP-based or distributed rate limiting. Production deployment requires HTTPS, verification, stronger abuse protections and security testing.
