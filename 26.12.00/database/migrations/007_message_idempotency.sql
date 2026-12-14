-- Apply once after 006. Back up your database first.
-- Nullable keys preserve existing messages; uniqueness is per sender and conversation.
ALTER TABLE messages ADD COLUMN client_message_id CHAR(36) CHARACTER SET ascii COLLATE ascii_bin NULL;
ALTER TABLE messages ADD UNIQUE KEY uq_message_client_key (conversation_id,sender_id,client_message_id);
