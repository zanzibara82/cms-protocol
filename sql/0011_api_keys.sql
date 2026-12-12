-- Ключи доступа к машинному API записи (/api/v1/*). Полный ключ в базу не попадает:
-- хранится только sha256 и префикс для списка, секрет показывается один раз при создании.
-- Отзыв мягкий: строка остаётся в списке, но больше не пропускает запрос.

CREATE TABLE IF NOT EXISTS tbl_api_key (
  id VARCHAR(26) NOT NULL,
  label VARCHAR(190) NOT NULL DEFAULT '',
  key_prefix VARCHAR(16) NOT NULL,
  key_hash CHAR(64) NOT NULL,
  created_at DATETIME NOT NULL,
  last_used_at DATETIME NULL DEFAULT NULL,
  revoked_at DATETIME NULL DEFAULT NULL,
  PRIMARY KEY (id),
  UNIQUE KEY api_key_hash (key_hash)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
