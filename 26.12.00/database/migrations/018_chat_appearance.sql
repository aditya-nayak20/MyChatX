-- Phase 36: private per-user, per-conversation appearance preferences.
CREATE TABLE IF NOT EXISTS conversation_appearances (
 conversation_id BIGINT UNSIGNED NOT NULL,
 user_id BIGINT UNSIGNED NOT NULL,
 theme VARCHAR(16) NOT NULL DEFAULT 'blue',
 wallpaper VARCHAR(16) NOT NULL DEFAULT 'dots',
 updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
 PRIMARY KEY(conversation_id,user_id),
 CONSTRAINT fk_appearance_conversation FOREIGN KEY(conversation_id) REFERENCES conversations(id) ON DELETE CASCADE,
 CONSTRAINT fk_appearance_user FOREIGN KEY(user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
