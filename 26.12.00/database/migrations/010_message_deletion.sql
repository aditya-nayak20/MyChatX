-- Run once after migration 009, after a verified backup.
ALTER TABLE messages ADD COLUMN deleted_for_everyone_at DATETIME NULL;
CREATE TABLE message_hidden_for_users (
 user_id BIGINT UNSIGNED NOT NULL,
 message_id BIGINT UNSIGNED NOT NULL,
 hidden_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 PRIMARY KEY(user_id,message_id),
 CONSTRAINT fk_hidden_user FOREIGN KEY(user_id) REFERENCES users(id) ON DELETE CASCADE,
 CONSTRAINT fk_hidden_message FOREIGN KEY(message_id) REFERENCES messages(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
