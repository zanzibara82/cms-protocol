-- Автомобильные поля объявления: структурированные характеристики машины для карточек,
-- поиска, фильтров и страницы объявления. Поля необязательные: обычные объявления доски
-- (мебель, техника и т. п.) продолжают работать без них. Значения выбираются из справочников
-- CLASSIFIEDS_FUELS / TRANSMISSIONS / DRIVES / BODY_TYPES / VEHICLE_CONDITIONS / SELLER_TYPES,
-- поэтому фильтры в ленте сравнивают строки напрямую.
ALTER TABLE tbl_classifieds_listing
    ADD COLUMN make VARCHAR(80) NULL AFTER location,
    ADD COLUMN model VARCHAR(80) NULL AFTER make,
    ADD COLUMN year SMALLINT UNSIGNED NULL AFTER model,
    ADD COLUMN mileage INT UNSIGNED NULL AFTER year,
    ADD COLUMN engine_volume DECIMAL(4,1) NULL AFTER mileage,
    ADD COLUMN engine_power SMALLINT UNSIGNED NULL AFTER engine_volume,
    ADD COLUMN fuel VARCHAR(32) NULL AFTER engine_power,
    ADD COLUMN transmission VARCHAR(32) NULL AFTER fuel,
    ADD COLUMN drive VARCHAR(32) NULL AFTER transmission,
    ADD COLUMN body_type VARCHAR(40) NULL AFTER drive,
    ADD COLUMN color VARCHAR(60) NULL AFTER body_type,
    ADD COLUMN condition_type VARCHAR(16) NULL AFTER color,
    ADD COLUMN owners_count TINYINT UNSIGNED NULL AFTER condition_type,
    ADD COLUMN vin VARCHAR(32) NULL AFTER owners_count,
    ADD COLUMN exchange TINYINT(1) NOT NULL DEFAULT 0 AFTER vin,
    ADD COLUMN seller_type VARCHAR(16) NOT NULL DEFAULT 'PRIVATE' AFTER exchange,
    ADD COLUMN salon_name VARCHAR(160) NULL AFTER seller_type,
    ADD KEY classifieds_listing_auto (make, model, year),
    ADD KEY classifieds_listing_auto_filters (transmission, fuel, body_type);
