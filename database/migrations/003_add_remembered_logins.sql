-- Non-destructive migration: add `remembered_logins` table for multi-account Remember Me tokens.
-- Supports up to 5 independently revocable selector/validator tokens per browser.
-- Reversible rollback: DROP TABLE IF EXISTS remembered_logins;

CREATE TABLE IF NOT EXISTS remembered_logins (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  user_id BIGINT UNSIGNED NOT NULL,
  selector VARCHAR(64) NOT NULL,
  validator_hash CHAR(64) NOT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  expires_at DATETIME NOT NULL,
  last_used_at DATETIME NULL DEFAULT NULL,
  revoked_at DATETIME NULL DEFAULT NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_remembered_logins_selector (selector),
  KEY idx_remembered_logins_user (user_id, revoked_at, expires_at),
  CONSTRAINT fk_remembered_logins_user
    FOREIGN KEY (user_id) REFERENCES users(id)
    ON UPDATE CASCADE ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
