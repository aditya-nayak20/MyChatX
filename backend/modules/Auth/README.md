# Authentication module — Phase 1
Implemented: procedural PHP + PDO MySQL registration endpoint at `backend/api/register.php`, CSRF token, validation, password hashing, session-scoped attempt limit and pending-only accounts.
Not implemented: OTP/email verification, login, email sending, password reset, persistent rate limiting, and production account activation.
Pending accounts cannot sign in. Configure the database and run `database/migrations/001_auth_users.sql` before using registration.
Do not expose the app publicly before adding server-wide rate limits, HTTPS and verification.
