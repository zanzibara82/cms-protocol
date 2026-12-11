-- Переводы авторского текста: заголовков и описаний страниц, а также текстов блоков.
-- Язык выбирается переключателем (/localization.php), оригинальный текст остаётся запасным:
-- отсутствующая строка перевода не меняет публичную страницу.
--
-- Одна строка на сущность и язык: данные хранятся JSON, чтобы не править ручные перечни
-- колонок в createPage/createSection/дублировании и корзине. Новые поля перевода добавляются
-- в белый список ядра, а не в схему. Файл только дополняет схему — как 0006–0009.

CREATE TABLE IF NOT EXISTS tbl_translation (
  entity_type VARCHAR(24) NOT NULL,
  entity_id VARCHAR(64) NOT NULL,
  lang VARCHAR(12) NOT NULL,
  data JSON NOT NULL,
  PRIMARY KEY (entity_type, entity_id, lang),
  KEY translation_entity (entity_type, entity_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
