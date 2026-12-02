-- Вкладка SEO для контентных страниц. Отдельная таблица, а не колонки tbl_page: у главной нет
-- строки в tbl_page, а копирование, корзина и ревизии страницы перечисляют колонки ядра вручную.
-- page_id = '' означает главную страницу, остальные — идентификатор строки tbl_page.
--
-- Файл только дополняет схему: существующие страницы продолжают работать со значениями по
-- умолчанию. Повторяемость обеспечивает журнал миграций, как в 0006 и 0007.

CREATE TABLE IF NOT EXISTS tbl_page_seo (
  page_id VARCHAR(26) NOT NULL,
  seo_title VARCHAR(190) NOT NULL DEFAULT '',
  h1 VARCHAR(190) NOT NULL DEFAULT '',
  seo_description VARCHAR(500) NOT NULL DEFAULT '',
  canonical VARCHAR(255) NOT NULL DEFAULT '',
  robots VARCHAR(64) NOT NULL DEFAULT 'index, follow',
  og_title VARCHAR(190) NOT NULL DEFAULT '',
  og_description VARCHAR(500) NOT NULL DEFAULT '',
  og_image VARCHAR(255) NOT NULL DEFAULT '',
  schema_mode VARCHAR(20) NOT NULL DEFAULT 'auto',
  created_at DATETIME NOT NULL,
  updated_at DATETIME NOT NULL,
  PRIMARY KEY (page_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
