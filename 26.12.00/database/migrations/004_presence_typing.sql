-- Ephemeral presence and typing signals; UTC timestamps, no message content.
CREATE TABLE IF NOT EXISTS user_presence (
 user_id BIGINT UNSIGNED NOT NULL PRIMARY KEY,
 last_seen_at DATETIME NOT NULL,
 CONSTRAINT fk_presence_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE IF NOT EXISTS conversation_typing (
 conversation_id BIGINT UNSIGNED NOT NULL,
 user_id BIGINT UNSIGNED NOT NULL,
 expires_at DATETIME NOT NULL,
 PRIMARY KEY (conversation_id,user_id),
 KEY idx_typing_expiry(expires_at),
 CONSTRAINT fk_typing_conv FOREIGN KEY (conversation_id) REFERENCES conversations(id) ON DELETE CASCADE,
 CONSTRAINT fk_typing_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
