<?php

declare(strict_types=1);

// Автомобильный слой доски: разбор фильтров подбора машины, подписи для карточек и
// страницы объявления. Поля хранятся в tbl_classifieds_listing (миграция 0008) и
// необязательны для обычных объявлений — мебели, техники и других разделов.

/**
 * Пустой набор фильтров подбора автомобиля. Ключи фиксированы, чтобы шаблон формы и
 * сборщик адреса не расходились в именах параметров.
 *
 * @return array{make: string, model: string, year_from: string, year_to: string, mileage_max: string, price_min: string, price_max: string, transmission: string, fuel: string, body_type: string, seller_type: string}
 */
function classifiedsAutoFilterDefaults(): array
{
    return [
        'make' => '',
        'model' => '',
        'year_from' => '',
        'year_to' => '',
        'mileage_max' => '',
        'price_min' => '',
        'price_max' => '',
        'transmission' => '',
        'fuel' => '',
        'body_type' => '',
        'seller_type' => '',
    ];
}

/**
 * Чистые фильтры подбора из GET-массива auto[]: мусор и значения вне справочников
 * отбрасываются, как и в фильтрах характеристик. Пустой результат означает «без подбора».
 *
 * @param array<string, mixed> $query
 * @return array<string, string>
 */
function classifiedsAutoFiltersFromQuery(array $query): array
{
    $raw = $query['auto'] ?? null;

    if (!is_array($raw)) {
        return [];
    }

    $out = [];

    foreach (['make', 'model'] as $key) {
        $value = is_scalar($raw[$key] ?? null) ? trim((string) $raw[$key]) : '';

        if ($value !== '') {
            $out[$key] = mb_substr($value, 0, $key === 'make' ? CLASSIFIEDS_MAKE_MAX : CLASSIFIEDS_MODEL_MAX);
        }
    }

    foreach (['year_from', 'year_to'] as $key) {
        $value = is_scalar($raw[$key] ?? null) ? trim((string) $raw[$key]) : '';

        if (preg_match('/^\d{4}$/', $value) === 1) {
            $year = (int) $value;

            if ($year >= CLASSIFIEDS_YEAR_MIN && $year <= CLASSIFIEDS_YEAR_MAX) {
                $out[$key] = (string) $year;
            }
        }
    }

    $mileage = is_scalar($raw['mileage_max'] ?? null) ? trim((string) $raw['mileage_max']) : '';

    if ($mileage !== '' && preg_match('/^\d{1,7}$/', $mileage) === 1 && (int) $mileage <= CLASSIFIEDS_MILEAGE_MAX) {
        $out['mileage_max'] = (string) (int) $mileage;
    }

    foreach (['price_min', 'price_max'] as $key) {
        $value = is_scalar($raw[$key] ?? null) ? str_replace([' ', ','], ['', '.'], trim((string) $raw[$key])) : '';

        if ($value !== '' && preg_match('/^\d{1,10}(\.\d{1,2})?$/', $value) === 1) {
            $out[$key] = $value;
        }
    }

    foreach ([
        'transmission' => CLASSIFIEDS_TRANSMISSIONS,
        'fuel' => CLASSIFIEDS_FUELS,
        'body_type' => CLASSIFIEDS_BODY_TYPES,
    ] as $key => $choices) {
        $value = is_scalar($raw[$key] ?? null) ? trim((string) $raw[$key]) : '';

        if ($value !== '' && in_array($value, $choices, true)) {
            $out[$key] = $value;
        }
    }

    $sellerType = is_scalar($raw['seller_type'] ?? null) ? strtoupper(trim((string) $raw['seller_type'])) : '';

    if ($sellerType !== '' && array_key_exists($sellerType, CLASSIFIEDS_SELLER_TYPES)) {
        $out['seller_type'] = $sellerType;
    }

    return $out;
}

/**
 * Применяет автомобильные фильтры к условиям ленты. Принимает уже очищенный набор,
 * повторная проверка внутри не мешает: функция публичная и для внешних вызовов.
 *
 * @param array<string, mixed> $auto
 * @param list<string> $parts
 * @param list<int|float|string> $args
 */
function classifiedsAutoApplyFilters(array $auto, array &$parts, array &$args): void
{
    $clean = classifiedsAutoFiltersFromQuery(['auto' => $auto]);

    if (array_key_exists('make', $clean)) {
        $parts[] = 'l.make LIKE ? ESCAPE ?';
        $args[] = '%' . escapeLike($clean['make']) . '%';
        $args[] = '\\';
    }

    if (array_key_exists('model', $clean)) {
        $parts[] = 'l.model LIKE ? ESCAPE ?';
        $args[] = '%' . escapeLike($clean['model']) . '%';
        $args[] = '\\';
    }

    foreach ([
        'year_from' => ['l.year >= ?', 'int'],
        'year_to' => ['l.year <= ?', 'int'],
        'mileage_max' => ['l.mileage <= ?', 'int'],
        'price_min' => ['l.price >= ?', 'price'],
        'price_max' => ['l.price <= ?', 'price'],
    ] as $key => [$sql, $type]) {
        if (!array_key_exists($key, $clean)) {
            continue;
        }

        $parts[] = $sql;
        $args[] = $type === 'int' ? (int) $clean[$key] : (float) $clean[$key];
    }

    foreach (['transmission', 'fuel', 'body_type', 'seller_type'] as $key) {
        if (array_key_exists($key, $clean)) {
            $parts[] = 'l.' . $key . ' = ?';
            $args[] = $clean[$key];
        }
    }
}

/**
 * Есть ли у объявления хотя бы одно заполненное автомобильное поле.
 *
 * @param array<string, mixed> $listing
 */
function classifiedsListingHasVehicle(array $listing): bool
{
    foreach ([
        'make', 'model', 'year', 'mileage', 'engine_volume', 'engine_power', 'fuel',
        'transmission', 'drive', 'body_type', 'color', 'condition_type', 'owners_count', 'vin', 'salon_name',
    ] as $key) {
        if (($listing[$key] ?? null) !== null && (string) $listing[$key] !== '') {
            return true;
        }
    }

    return (int) ($listing['exchange'] ?? 0) === 1
        || (string) ($listing['seller_type'] ?? 'PRIVATE') === 'SALON';
}

/** Относится ли категория к автомобильной ветке (корень avto/auto и её потомки). */
function classifiedsCategoryIsAuto(string $categoryId): bool
{
    foreach (classifiedsCategoryChain($categoryId) as $id) {
        $category = classifiedsCategoryById((string) $id);

        if ($category !== null && in_array(strtolower((string) $category['slug']), ['avto', 'auto', 'avtomobili'], true)) {
            return true;
        }
    }

    return false;
}

/** Подпись состояния автомобиля по коду NEW/USED. */
function classifiedsVehicleConditionLabel(?string $code): string
{
    return (string) (CLASSIFIEDS_VEHICLE_CONDITIONS[(string) $code] ?? '');
}

/** Подпись типа продавца по коду PRIVATE/SALON. */
function classifiedsSellerTypeLabel(?string $code): string
{
    return (string) (CLASSIFIEDS_SELLER_TYPES[(string) $code] ?? CLASSIFIEDS_SELLER_TYPES['PRIVATE']);
}

/**
 * Краткая строка характеристик для карточки: «2023 · 28 000 км · 1.5 л · Автомат · Бензин».
 *
 * @param array<string, mixed> $listing
 */
function classifiedsVehicleCardLine(array $listing): string
{
    $parts = [];

    if (($listing['year'] ?? null) !== null) {
        $parts[] = (string) $listing['year'];
    }

    if (($listing['mileage'] ?? null) !== null) {
        $parts[] = number_format((int) $listing['mileage'], 0, ',', ' ') . ' км';
    }

    if (($listing['engine_volume'] ?? null) !== null) {
        $parts[] = number_format((float) $listing['engine_volume'], 1, ',', '') . ' л';
    }

    if ((string) ($listing['transmission'] ?? '') !== '') {
        $parts[] = (string) $listing['transmission'];
    }

    if ((string) ($listing['fuel'] ?? '') !== '') {
        $parts[] = (string) $listing['fuel'];
    }

    return implode(' · ', $parts);
}

/**
 * Пары «подпись — значение» для блока «Автомобиль» на странице объявления.
 *
 * @param array<string, mixed> $listing
 * @return list<array{label: string, value: string}>
 */
function classifiedsVehicleSpecs(array $listing): array
{
    $rows = [];
    $make = trim((string) ($listing['make'] ?? ''));
    $model = trim((string) ($listing['model'] ?? ''));

    if ($make !== '' || $model !== '') {
        $rows[] = ['label' => 'Марка и модель', 'value' => trim($make . ' ' . $model)];
    }

    if (($listing['year'] ?? null) !== null) {
        $rows[] = ['label' => 'Год выпуска', 'value' => (string) $listing['year']];
    }

    if (($listing['mileage'] ?? null) !== null) {
        $rows[] = ['label' => 'Пробег', 'value' => number_format((int) $listing['mileage'], 0, ',', ' ') . ' км'];
    }

    $engine = [];

    if (($listing['engine_volume'] ?? null) !== null) {
        $engine[] = number_format((float) $listing['engine_volume'], 1, ',', '') . ' л';
    }

    if (($listing['engine_power'] ?? null) !== null) {
        $engine[] = (int) $listing['engine_power'] . ' л.с.';
    }

    if ($engine !== []) {
        $rows[] = ['label' => 'Двигатель', 'value' => implode(' · ', $engine)];
    }

    foreach ([
        'fuel' => 'Топливо',
        'transmission' => 'Коробка передач',
        'drive' => 'Привод',
        'body_type' => 'Кузов',
        'color' => 'Цвет',
        'vin' => 'VIN',
    ] as $key => $label) {
        $value = trim((string) ($listing[$key] ?? ''));

        if ($value !== '') {
            $rows[] = ['label' => $label, 'value' => $value];
        }
    }

    $condition = classifiedsVehicleConditionLabel(
        isset($listing['condition_type']) ? (string) $listing['condition_type'] : null
    );

    if ($condition !== '') {
        $rows[] = ['label' => 'Состояние', 'value' => $condition];
    }

    if (($listing['owners_count'] ?? null) !== null) {
        $count = (int) $listing['owners_count'];
        $rows[] = ['label' => 'Владельцев по ПТС', 'value' => (string) $count];
    }

    if ((int) ($listing['exchange'] ?? 0) === 1) {
        $rows[] = ['label' => 'Обмен', 'value' => 'Возможен'];
    }

    if ((string) ($listing['seller_type'] ?? 'PRIVATE') === 'SALON') {
        $salon = trim((string) ($listing['salon_name'] ?? ''));
        $rows[] = ['label' => 'Продавец', 'value' => $salon !== '' ? 'Автосалон «' . $salon . '»' : 'Автосалон'];
    }

    return $rows;
}
