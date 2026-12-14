# MyChatX lightweight checks

From `26.12.00`, run `python -m unittest discover -s tests -p 'test_*.py'`. These are static checks, **not** runtime integration tests.

If installed, run `php -l backend/api/conversations.php`, `php -l backend/api/messages.php`, `php -l backend/api/message-sync.php` and `node --check frontend/pages/chats/chats-live.js`.

A real integration suite still needs a disposable MySQL database, applied migrations 001–010, PHP server, authenticated test users, browser automation, and tests of concurrent edit/delete/star/forward operations.
