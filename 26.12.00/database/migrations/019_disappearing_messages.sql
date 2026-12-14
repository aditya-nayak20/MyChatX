ALTER TABLE messages ADD COLUMN expires_at DATETIME NULL DEFAULT NULL;
CREATE INDEX idx_messages_expiry ON messages(expires_at);
CREATE TABLE conversation_disappearing_settings (
 conversation_id BIGINT UNSIGNED PRIMARY KEY,
 duration_seconds INT UNSIGNED NOT NULL DEFAULT 0,
 updated_by BIGINT UNSIGNED NOT NULL,
 updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
 FOREIGN KEY(conversation_id) REFERENCES conversations(id) ON DELETE CASCADE,
 FOREIGN KEY(updated_by) REFERENCES users(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
