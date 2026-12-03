-- Template Studio: пользовательские шаблоны страниц, собранные из существующих блоков.
-- Библиотека в core/template-library.php остаётся готовым каталогом; здесь администратор
-- сохраняет собственный набор блоков и применяет его к любой странице.
--
-- Файл только дополняет схему. Повторяемость обеспечивает журнал миграций, как в 0006–0008.

CREATE TABLE IF NOT EXISTS tbl_page_template (
  id VARCHAR(26) NOT NULL,
  slug VARCHAR(80) NOT NULL,
  title VARCHAR(190) NOT NULL,
  description VARCHAR(500) NOT NULL DEFAULT '',
  layout VARCHAR(32) NOT NULL DEFAULT 'default',
  sections JSON NOT NULL,
  created_at DATETIME NOT NULL,
  updated_at DATETIME NOT NULL,
  PRIMARY KEY (id),
  UNIQUE KEY page_template_slug (slug)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
