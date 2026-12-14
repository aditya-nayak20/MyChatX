"""Run with: python -m unittest discover -s tests -p 'test_*.py' (from 26.12.00)."""
import ast
import pathlib
import unittest

ROOT = pathlib.Path(__file__).resolve().parents[1]

class RealtimeStaticTests(unittest.TestCase):
    def test_gateway_python_syntax(self):
        source = (ROOT / "realtime" / "server.py").read_text(encoding="utf-8")
        ast.parse(source)
    def test_gateway_includes_message_mutations(self):
        source = (ROOT / "realtime" / "server.py").read_text(encoding="utf-8")
        self.assertIn("MAX(UNIX_TIMESTAMP(m.edited_at)*1000000)", source)
        self.assertIn("MAX(UNIX_TIMESTAMP(m.deleted_for_everyone_at)*1000000)", source)
    def test_personal_star_and_hide_changes_invalidate(self):
        source = (ROOT / "realtime" / "server.py").read_text(encoding="utf-8")
        self.assertIn("message_hidden_for_users h", source)
        self.assertIn("message_stars ms", source)
        self.assertIn("starred_ids", source)
    def test_client_refreshes_visible_messages_on_websocket_signal(self):
        source = (ROOT / "frontend" / "pages" / "chats" / "chats-live.js").read_text(encoding="utf-8")
        self.assertIn('await syncVisibleMessages();await refreshReceipts()', source)
    def test_fallback_poll_refreshes_mutations(self):
        source = (ROOT / "frontend" / "pages" / "chats" / "chats-live.js").read_text(encoding="utf-8")
        self.assertIn('await loadMessages("new");await syncVisibleMessages();await refreshReceipts()', source)
    def test_chat_switch_resets_loading_state(self):
        source = (ROOT / "frontend" / "pages" / "chats" / "chats-live.js").read_text(encoding="utf-8")
        self.assertIn("state.selected=c.id;state.loading=false;", source)
    def test_authenticated_sync_endpoint_checks_membership(self):
        source = (ROOT / "backend" / "api" / "message-sync.php").read_text(encoding="utf-8")
        self.assertIn("conversation_members", source)
        self.assertIn("api_user()", source)

if __name__ == "__main__":
    unittest.main()
