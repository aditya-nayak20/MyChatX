-- Run once after 002_messaging.sql; back up database first.
ALTER TABLE conversation_members ADD COLUMN last_read_message_id BIGINT UNSIGNED NOT NULL DEFAULT 0;
CREATE INDEX idx_messages_sender ON messages(conversation_id,sender_id,id);
