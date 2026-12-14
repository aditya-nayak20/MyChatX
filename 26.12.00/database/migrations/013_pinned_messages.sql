-- Phase 31: conversation-wide pinned messages (up to three, enforced by API).
CREATE TABLE IF NOT EXISTS pinned_messages (
 conversation_id BIGINT UNSIGNED NOT NULL,
 message_id BIGINT UNSIGNED NOT NULL,
 pinned_by BIGINT UNSIGNED NOT NULL,
 pinned_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 PRIMARY KEY(conversation_id,message_id),
 KEY idx_pinned_message(message_id),
 CONSTRAINT fk_pin_conversation FOREIGN KEY(conversation_id) REFERENCES conversations(id) ON DELETE CASCADE,
 CONSTRAINT fk_pin_message FOREIGN KEY(message_id) REFERENCES messages(id) ON DELETE CASCADE,
 CONSTRAINT fk_pin_user FOREIGN KEY(pinned_by) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
