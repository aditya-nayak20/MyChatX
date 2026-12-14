-- Apply once after migration 005; back up first.
ALTER TABLE conversation_members ADD COLUMN last_delivered_message_id BIGINT UNSIGNED NOT NULL DEFAULT 0;
