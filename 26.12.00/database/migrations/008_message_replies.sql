-- Apply once after 007, with backup.
ALTER TABLE messages ADD COLUMN reply_to_message_id BIGINT UNSIGNED NULL;
ALTER TABLE messages ADD KEY idx_messages_reply (reply_to_message_id);
ALTER TABLE messages ADD CONSTRAINT fk_messages_reply FOREIGN KEY (reply_to_message_id) REFERENCES messages(id) ON DELETE SET NULL;
