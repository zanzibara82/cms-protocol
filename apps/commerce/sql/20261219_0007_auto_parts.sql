-- Поля автозапчасти в карточке товара: OEM-номер, состояние (новая/б/у), применяемость
-- к марке и модели автомобиля с годами выпуска, гарантия и примечание по установке.
-- Поля необязательные: обычные товары магазина работают как раньше; блок «Для автозапчастей»
-- печатается на витрине только при заполненных значениях.
ALTER TABLE tbl_commerce_product
    ADD COLUMN oem VARCHAR(80) NULL AFTER barcode,
    ADD COLUMN part_condition VARCHAR(16) NOT NULL DEFAULT 'NEW' AFTER oem,
    ADD COLUMN car_make VARCHAR(80) NULL AFTER part_condition,
    ADD COLUMN car_model VARCHAR(80) NULL AFTER car_make,
    ADD COLUMN year_from SMALLINT UNSIGNED NULL AFTER car_model,
    ADD COLUMN year_to SMALLINT UNSIGNED NULL AFTER year_from,
    ADD COLUMN warranty_months SMALLINT UNSIGNED NULL AFTER year_to,
    ADD COLUMN fitment_notes VARCHAR(255) NULL AFTER warranty_months,
    ADD KEY commerce_product_oem (oem),
    ADD KEY commerce_product_auto (car_make, car_model, year_from, year_to);
