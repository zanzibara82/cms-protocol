<?php

declare(strict_types=1);

// Объявления доски: списки для витрины и кабинета, проверка формы и правка статусов.
// Транзакции tx() здесь не требуются: правятся одиночные строки, а составные части
// (изображения и характеристики) будут позже.

/** Колонки карточки: без описания и служебных колонок — список и витрина ими не сыт.
 *  C5: boosted_at ведёт сортировку лент, featured_until даёт бейдж «Выделено». */
const CLASSIFIEDS_CARD_COLUMNS = 'l.id, l.slug, l.title, l.category_id, l.price, l.currency, l.negotiable,'
    . ' l.location, l.make, l.model, l.year, l.mileage, l.engine_volume, l.engine_power, l.fuel, l.transmission,'
    . ' l.drive, l.body_type, l.color, l.condition_type, l.owners_count, l.vin, l.exchange, l.seller_type, l.salon_name,'
    . ' l.image, l.status, l.expires_at, l.boosted_at, l.featured_until, l.created_at';

/** Полный набор: страница объявления и кабинет переживают описание, SEO и решение проверки. */
const CLASSIFIEDS_FULL_COLUMNS = CLASSIFIEDS_CARD_COLUMNS . ', l.owner_id, l.body, l.seo_title,'
    . ' l.seo_description, l.noindex, l.moderation_note, l.submitted_at, l.views_count, l.views_public,'
    . ' l.last_viewed_at, l.updated_at';

/** Страница каталога: строк на лист. */
/** Публичная запись видна, пока срок не истёк; NULL оставлен для старых строк. */
const CLASSIFIEDS_ACTIVE_SQL = '(l.expires_at IS NULL OR l.expires_at > UTC_TIMESTAMP())';

const CLASSIFIEDS_PER_PAGE = 20;

/** На главной доске свежих объявлений в один экран. */
const CLASSIFIEDS_HOME_LIMIT = 12;

/**
 * Приводит строку базы к договору шаблонов: NULL там, где пусто, и строгие типы.
 *
 * @param array<string, mixed> $row
 * @return array{id: string, owner_id: string, category_id: string, slug: string, title: string, body: string, price: ?float, currency: string, negotiable: bool, location: ?string, make: ?string, model: ?string, year: ?int, mileage: ?int, engine_volume: ?float, engine_power: ?int, fuel: ?string, transmission: ?string, drive: ?string, body_type: ?string, color: ?string, condition_type: ?string, owners_count: ?int, vin: ?string, exchange: bool, seller_type: string, salon_name: ?string, image: ?string, status: string, expires_at: ?string, boosted_at: ?string, featured_until: ?string, moderation_note: ?string, submitted_at: ?string, seo_title: ?string, seo_description: ?string, noindex: bool, views_count: int, views_public: bool, last_viewed_at: ?string, created_at: string, updated_at: string}
 */
function classifiedsListingShape(array $row): array
{
    $nullableString = static function (mixed $value): ?string {
        return $value === null || (string) $value === '' ? null : (string) $value;
    };

    return [
        'id' => (string) $row['id'],
        'owner_id' => (string) $row['owner_id'],
        'category_id' => (string) $row['category_id'],
        'slug' => (string) $row['slug'],
        'title' => (string) $row['title'],
        'body' => (string) $row['body'],
        'price' => $row['price'] === null ? null : (float) $row['price'],
        'currency' => (string) $row['currency'],
        'negotiable' => (int) $row['negotiable'] === 1,
        'location' => $row['location'] !== null && (string) $row['location'] !== '' ? (string) $row['location'] : null,
        'make' => $nullableString($row['make'] ?? null),
        'model' => $nullableString($row['model'] ?? null),
        'year' => ($row['year'] ?? null) !== null ? (int) $row['year'] : null,
        'mileage' => ($row['mileage'] ?? null) !== null ? (int) $row['mileage'] : null,
        'engine_volume' => ($row['engine_volume'] ?? null) !== null ? (float) $row['engine_volume'] : null,
        'engine_power' => ($row['engine_power'] ?? null) !== null ? (int) $row['engine_power'] : null,
        'fuel' => $nullableString($row['fuel'] ?? null),
        'transmission' => $nullableString($row['transmission'] ?? null),
        'drive' => $nullableString($row['drive'] ?? null),
        'body_type' => $nullableString($row['body_type'] ?? null),
        'color' => $nullableString($row['color'] ?? null),
        'condition_type' => $nullableString($row['condition_type'] ?? null),
        'owners_count' => ($row['owners_count'] ?? null) !== null ? (int) $row['owners_count'] : null,
        'vin' => $nullableString($row['vin'] ?? null),
        'exchange' => (int) ($row['exchange'] ?? 0) === 1,
        'seller_type' => (string) ($row['seller_type'] ?? 'PRIVATE') === 'SALON' ? 'SALON' : 'PRIVATE',
        'salon_name' => $nullableString($row['salon_name'] ?? null),
        'image' => $row['image'] !== null && (string) $row['image'] !== '' ? (string) $row['image'] : null,
        'status' => (string) $row['status'],
        'expires_at' => $row['expires_at'] !== null && (string) $row['expires_at'] !== '' ? (string) $row['expires_at'] : null,
        'boosted_at' => $row['boosted_at'] !== null && (string) $row['boosted_at'] !== '' ? (string) $row['boosted_at'] : null,
        'featured_until' => $row['featured_until'] !== null && (string) $row['featured_until'] !== '' ? (string) $row['featured_until'] : null,
        'moderation_note' => $row['moderation_note'] !== null && (string) $row['moderation_note'] !== '' ? (string) $row['moderation_note'] : null,
        'submitted_at' => $row['submitted_at'] !== null && (string) $row['submitted_at'] !== '' ? (string) $row['submitted_at'] : null,
        'seo_title' => $row['seo_title'] !== null && (string) $row['seo_title'] !== '' ? (string) $row['seo_title'] : null,
        'seo_description' => $row['seo_description'] !== null && (string) $row['seo_description'] !== '' ? (string) $row['seo_description'] : null,
        'noindex' => (int) $row['noindex'] === 1,
        'views_count' => (int) $row['views_count'],
        'views_public' => (int) $row['views_public'] === 1,
        'last_viewed_at' => $row['last_viewed_at'] !== null && (string) $row['last_viewed_at'] !== '' ? (string) $row['last_viewed_at'] : null,
        'created_at' => (string) $row['created_at'],
        'updated_at' => (string) $row['updated_at'],
    ];
}

/**
 * Истёк ли срок публикации. NULL — бессрочная запись (старые объявления и черновики),
 * поэтому такие карточки не прячем. Сравнение идёт в UTC, как и хранение дат.
 *
 * @param array<string, mixed> $listing
 */
function classifiedsListingIsExpired(array $listing, ?DateTimeImmutable $now = null): bool
{
    $expires = fromDb(isset($listing['expires_at']) ? (string) $listing['expires_at'] : null);

    return $expires !== null && $expires <= ($now ?? nowUtc());
}

/** Новая дата окончания публикации: срок отсчитывается от момента действия. */
function classifiedsListingNewExpiry(?DateTimeImmutable $now = null): string
{
    return utcStamp(($now ?? nowUtc())->modify('+' . CLASSIFIEDS_LISTING_DAYS . ' days'));
}

/** Момент окончания публикации для подписи в кабинете; NULL означает бессрочно. */
/** @param array<string, mixed> $listing */
function classifiedsListingExpiresAt(array $listing): ?DateTimeImmutable
{
    return fromDb(isset($listing['expires_at']) ? (string) $listing['expires_at'] : null);
}

/**
 * Объявление по id целиком: кабинет и страница работают по одной форме договора.
 *
 * @return array{id: string, owner_id: string, category_id: string, slug: string, title: string, body: string, price: ?float, currency: string, negotiable: bool, location: ?string, make: ?string, model: ?string, year: ?int, mileage: ?int, engine_volume: ?float, engine_power: ?int, fuel: ?string, transmission: ?string, drive: ?string, body_type: ?string, color: ?string, condition_type: ?string, owners_count: ?int, vin: ?string, exchange: bool, seller_type: string, salon_name: ?string, image: ?string, status: string, expires_at: ?string, boosted_at: ?string, featured_until: ?string, moderation_note: ?string, submitted_at: ?string, seo_title: ?string, seo_description: ?string, noindex: bool, views_count: int, views_public: bool, last_viewed_at: ?string, created_at: string, updated_at: string}|null
 */
function classifiedsListingById(string $id): ?array
{
    $row = one('SELECT ' . CLASSIFIEDS_FULL_COLUMNS . ' FROM ' . t('classifieds_listing') . ' l WHERE l.id = ?', [$id]);

    return $row === null ? null : classifiedsListingShape($row);
}

/**
 * Открытое объявление по адресу: черновики витрине не светятся. Обратная ссылка на
 * категорию нужна хлебной крошке страницы — она экономит вторую выборку.
 *
 * @return array<string, mixed>|null
 */
function classifiedsPublishedListingWithCategory(string $slug): ?array
{
    $row = one(
        'SELECT ' . CLASSIFIEDS_FULL_COLUMNS . ', c.slug AS category_slug, c.title AS category_title'
        . ' FROM ' . t('classifieds_listing') . ' l'
        . ' LEFT JOIN ' . t('classifieds_category') . ' c ON c.id = l.category_id'
        . " WHERE l.slug = ? AND l.status = 'PUBLISHED' AND " . CLASSIFIEDS_ACTIVE_SQL,
        [$slug]
    );

    return $row === null ? null : $row;
}

/**
 * Объявление любого статуса по адресу — для предпросмотра и кабинета: владельцу
 * черновик виден по прямой ссылке, гостю адрес отвечает как несуществующий.
 *
 * @return array{id: string, owner_id: string, category_id: string, slug: string, title: string, body: string, price: ?float, currency: string, negotiable: bool, location: ?string, make: ?string, model: ?string, year: ?int, mileage: ?int, engine_volume: ?float, engine_power: ?int, fuel: ?string, transmission: ?string, drive: ?string, body_type: ?string, color: ?string, condition_type: ?string, owners_count: ?int, vin: ?string, exchange: bool, seller_type: string, salon_name: ?string, image: ?string, status: string, expires_at: ?string, boosted_at: ?string, featured_until: ?string, moderation_note: ?string, submitted_at: ?string, seo_title: ?string, seo_description: ?string, noindex: bool, views_count: int, views_public: bool, last_viewed_at: ?string, created_at: string, updated_at: string}|null
 */
function classifiedsListingAnyStatus(string $slug): ?array
{
    $row = one('SELECT ' . CLASSIFIEDS_FULL_COLUMNS . ' FROM ' . t('classifieds_listing') . ' l WHERE l.slug = ?', [$slug]);

    return $row === null ? null : classifiedsListingShape($row);
}

/**
 * Список объявлений категории вместе с веткой потомков: корень «Авто» показывает
 * и «Авто / Запчасти», как читатель и ожидает от доски.
 *
 * @param array{id: string, parent_id: ?string, slug: string, title: string, order_index: int, visible: bool} $category
 * @return array{rows: list<array<string, mixed>>, total: int, pages: int, current: int}
 */
function classifiedsCategoryFeed(array $category, int $page): array
{
    $ids = array_merge([$category['id']], classifiedsCategoryDescendants($category['id']));
    $marks = implode(',', array_fill(0, count($ids), '?'));

    $total = (int) value(
        'SELECT COUNT(*) FROM ' . t('classifieds_listing') . ' l'
        . " WHERE l.category_id IN ({$marks}) AND l.status = 'PUBLISHED' AND " . CLASSIFIEDS_ACTIVE_SQL,
        $ids
    );

    if ($total === 0) {
        return ['rows' => [], 'total' => 0, 'pages' => 0, 'current' => max(1, $page)];
    }

    $pages = (int) ceil($total / CLASSIFIEDS_PER_PAGE);
    $current = min(max(1, $page), $pages);
    $offset = ($current - 1) * CLASSIFIEDS_PER_PAGE;

    $rows = all(
        'SELECT ' . CLASSIFIEDS_CARD_COLUMNS . ' FROM ' . t('classifieds_listing') . ' l'
        . " WHERE l.category_id IN ({$marks}) AND l.status = 'PUBLISHED' AND " . CLASSIFIEDS_ACTIVE_SQL
        . ' ORDER BY l.boosted_at DESC, l.created_at DESC, l.id DESC'
        . ' LIMIT ' . (string) CLASSIFIEDS_PER_PAGE . ' OFFSET ' . (string) $offset,
        $ids
    );

    return ['rows' => $rows, 'total' => $total, 'pages' => $pages, 'current' => $current];
}

/**
 * Свежие публикации главной доски: одна выборка на экран, пагинации нет.
 *
 * @return list<array<string, mixed>>
 */
function classifiedsHomeFeed(): array
{
    return all(
        'SELECT ' . CLASSIFIEDS_CARD_COLUMNS . ' FROM ' . t('classifieds_listing') . ' l'
        . " WHERE l.status = 'PUBLISHED' AND " . CLASSIFIEDS_ACTIVE_SQL
        . ' ORDER BY l.boosted_at DESC, l.created_at DESC, l.id DESC'
        . ' LIMIT ' . (string) CLASSIFIEDS_HOME_LIMIT
    );
}

/**
 * Список объявлений продавца для кабинета.
 *
 * @return list<array<string, mixed>>
 */
function classifiedsOwnerListings(string $ownerId): array
{
    return all(
        'SELECT ' . CLASSIFIEDS_CARD_COLUMNS . ', l.moderation_note, l.submitted_at, l.views_count, l.views_public'
        . ' FROM ' . t('classifieds_listing') . ' l'
        . ' WHERE l.owner_id = ?'
        . ' ORDER BY l.created_at DESC, l.id DESC',
        [$ownerId]
    );
}

/** Занят ли адрес другого объявления; своё ($exceptId) не считается занятием. */
function classifiedsListingSlugTaken(string $slug, string $exceptId = ''): bool
{
    if ($exceptId === '') {
        return one(
            'SELECT id FROM ' . t('classifieds_listing') . ' WHERE slug = ?',
            [$slug]
        ) !== null;
    }

    return one(
        'SELECT id FROM ' . t('classifieds_listing') . ' WHERE slug = ? AND id <> ?',
        [$slug, $exceptId]
    ) !== null;
}

/**
 * Проверка формы объявления. Категория обязана существовать и быть видимой — публикация
 * в закрытой ветке засыпает адреса, которые никто не найдёт по навигации.
 *
 * @param array<string, string> $post
 * @param string $exceptId объявление, которое правим: своя ссылка не считается занятой
 * @return array{errors: array<string, string>, values: array{title: string, slug: string, category: string, body: string, price: string, price_float: ?float, negotiable: int, location: string, status: string, seo_title: string, seo_description: string, noindex: int, views_public: int, make: string, model: string, year: ?int, mileage: ?int, engine_volume: ?float, engine_power: ?int, fuel: string, transmission: string, drive: string, body_type: string, color: string, condition_type: string, owners_count: ?int, vin: string, exchange: int, seller_type: string, salon_name: string}}
 */
function classifiedsValidateListing(array $post, string $exceptId = ''): array
{
    $errors = [];
    $title = trim((string) ($post['title'] ?? ''));
    $typedSlug = trim((string) ($post['slug'] ?? ''));
    $category = trim((string) ($post['category'] ?? ''));
    $body = (string) ($post['body'] ?? '');
    $priceRaw = str_replace([' ', ','], ['', '.'], trim((string) ($post['price'] ?? '')));
    $negotiable = ($post['negotiable'] ?? '') === '1' ? 1 : 0;
    $location = trim((string) ($post['location'] ?? ''));
    $statusRaw = strtoupper(trim((string) ($post['status'] ?? '')));
    $status = in_array($statusRaw, CLASSIFIEDS_STATUS, true) ? $statusRaw : 'DRAFT';
    $seoTitle = trim((string) ($post['seo_title'] ?? ''));
    $seoDescription = trim((string) ($post['seo_description'] ?? ''));
    $noindex = ($post['noindex'] ?? '') === '1' ? 1 : 0;
    // Показывать ли счётчик просмотров гостям: решает владелец, по умолнию показываем.
    $viewsPublic = ($post['views_public'] ?? '') === '1' ? 1 : 0;

    // Автомобильный блок: поля необязательные, но заполненные значения проверяются строго.
    $make = trim((string) ($post['make'] ?? ''));
    $model = trim((string) ($post['model'] ?? ''));
    $yearRaw = trim((string) ($post['year'] ?? ''));
    $mileageRaw = str_replace(' ', '', trim((string) ($post['mileage'] ?? '')));
    $engineVolumeRaw = str_replace([' ', ','], ['', '.'], trim((string) ($post['engine_volume'] ?? '')));
    $enginePowerRaw = str_replace(' ', '', trim((string) ($post['engine_power'] ?? '')));
    $fuel = trim((string) ($post['fuel'] ?? ''));
    $transmission = trim((string) ($post['transmission'] ?? ''));
    $drive = trim((string) ($post['drive'] ?? ''));
    $bodyType = trim((string) ($post['body_type'] ?? ''));
    $color = trim((string) ($post['color'] ?? ''));
    $conditionType = strtoupper(trim((string) ($post['condition_type'] ?? '')));
    $ownersRaw = str_replace(' ', '', trim((string) ($post['owners_count'] ?? '')));
    $vin = strtoupper((string) preg_replace('/\s+/', '', trim((string) ($post['vin'] ?? ''))));
    $exchange = ($post['exchange'] ?? '') === '1' ? 1 : 0;
    $sellerType = strtoupper(trim((string) ($post['seller_type'] ?? '')));
    $salonName = trim((string) ($post['salon_name'] ?? ''));

    if ($sellerType === '') {
        $sellerType = 'PRIVATE';
    }

    $year = null;
    $mileage = null;
    $engineVolume = null;
    $enginePower = null;
    $ownersCount = null;

    if ($title === '') {
        $errors['title'] = 'Заголовок пустой — напишите, о чём объявление.';
    } elseif (mb_strlen($title) > CLASSIFIEDS_TITLE_MAX) {
        $errors['title'] = 'Заголовок длиннее ' . CLASSIFIEDS_TITLE_MAX . ' символов — сократите.';
    }

    $slugCheck = classifiedsSlugPlan($typedSlug, $title, static fn (string $candidate): bool => classifiedsListingSlugTaken($candidate, $exceptId), 'listing');

    if ($slugCheck['error'] !== '') {
        $errors['slug'] = $slugCheck['error'];
    }

    if ($category === '') {
        $errors['category'] = 'Выберите категорию — без неё объявление никто не найдёт.';
    } else {
        $row = classifiedsCategoryById($category);

        if ($row === null || $row['visible'] === false) {
            $errors['category'] = 'Такой категории на доске нет — выберите из списка.';
        }
    }

    $bodyClean = trim($body);

    if ($bodyClean === '') {
        $errors['body'] = 'Описание пустое — покупателю нужно знать о товаре всё.';
    } elseif (mb_strlen($bodyClean) > CLASSIFIEDS_BODY_MAX) {
        $errors['body'] = 'Описание длиннее ' . CLASSIFIEDS_BODY_MAX . ' символов — сократите.';
    }

    $price = null;

    if ($priceRaw !== '') {
        if (preg_match('/^\d{1,10}(\.\d{1,2})?$/', $priceRaw) !== 1) {
            $errors['price'] = 'Цена — только число и копейки, пример: 1500 или 1500.50.';
        } else {
            $price = (float) $priceRaw;
        }
    } elseif ($negotiable === 0) {
        // Без цены и без пометки «договорная» объявление читается как «сколько угодно».
        $errors['price'] = 'Укажите цену или поставьте пометку «договорная».';
    }

    if (mb_strlen($location) > CLASSIFIEDS_LOCATION_MAX) {
        $errors['location'] = 'Местоположение длиннее ' . CLASSIFIEDS_LOCATION_MAX . ' символов — сократите.';
    }

    if (mb_strlen($seoTitle) > 120) {
        $errors['seo_title'] = 'SEO-заголовок длиннее 120 символов — сократите.';
    }

    if (mb_strlen($seoDescription) > 300) {
        $errors['seo_description'] = 'SEO-описание длиннее 300 символов — сократите.';
    }

    if (mb_strlen($make) > CLASSIFIEDS_MAKE_MAX) {
        $errors['make'] = 'Марка длиннее ' . CLASSIFIEDS_MAKE_MAX . ' символов — сократите.';
    }

    if (mb_strlen($model) > CLASSIFIEDS_MODEL_MAX) {
        $errors['model'] = 'Модель длиннее ' . CLASSIFIEDS_MODEL_MAX . ' символов — сократите.';
    }

    if ($yearRaw !== '') {
        $yearNumber = preg_match('/^\d{4}$/', $yearRaw) === 1 ? (int) $yearRaw : 0;

        if ($yearNumber < CLASSIFIEDS_YEAR_MIN || $yearNumber > CLASSIFIEDS_YEAR_MAX) {
            $errors['year'] = 'Год выпуска — четыре цифры от ' . CLASSIFIEDS_YEAR_MIN . ' до ' . CLASSIFIEDS_YEAR_MAX . '.';
        } else {
            $year = $yearNumber;
        }
    }

    if ($mileageRaw !== '') {
        if (preg_match('/^\d{1,7}$/', $mileageRaw) !== 1 || (int) $mileageRaw > CLASSIFIEDS_MILEAGE_MAX) {
            $errors['mileage'] = 'Пробег — целое число километров до ' . number_format(CLASSIFIEDS_MILEAGE_MAX, 0, ',', ' ') . '.';
        } else {
            $mileage = (int) $mileageRaw;
        }
    }

    if ($engineVolumeRaw !== '') {
        if (preg_match('/^\d{1,2}(\.\d)?$/', $engineVolumeRaw) !== 1
            || (float) $engineVolumeRaw <= 0
            || (float) $engineVolumeRaw > CLASSIFIEDS_ENGINE_VOLUME_MAX) {
            $errors['engine_volume'] = 'Объём двигателя — от 0,1 до ' . CLASSIFIEDS_ENGINE_VOLUME_MAX . ' л, например 1.6.';
        } else {
            $engineVolume = (float) $engineVolumeRaw;
        }
    }

    if ($enginePowerRaw !== '') {
        if (preg_match('/^\d{1,4}$/', $enginePowerRaw) !== 1
            || (int) $enginePowerRaw < 1
            || (int) $enginePowerRaw > CLASSIFIEDS_ENGINE_POWER_MAX) {
            $errors['engine_power'] = 'Мощность — целое число от 1 до ' . CLASSIFIEDS_ENGINE_POWER_MAX . ' л.с.';
        } else {
            $enginePower = (int) $enginePowerRaw;
        }
    }

    $enumChecks = [
        'fuel' => ['Топливо', $fuel, CLASSIFIEDS_FUELS],
        'transmission' => ['Коробка передач', $transmission, CLASSIFIEDS_TRANSMISSIONS],
        'drive' => ['Привод', $drive, CLASSIFIEDS_DRIVES],
        'body_type' => ['Кузов', $bodyType, CLASSIFIEDS_BODY_TYPES],
    ];

    foreach ($enumChecks as $key => [$label, $value, $choices]) {
        if ($value !== '' && !in_array($value, $choices, true)) {
            $errors[$key] = $label . ' — выберите значение из списка.';
        }
    }

    if (mb_strlen($color) > CLASSIFIEDS_COLOR_MAX) {
        $errors['color'] = 'Цвет длиннее ' . CLASSIFIEDS_COLOR_MAX . ' символов — сократите.';
    }

    if ($conditionType !== '' && !array_key_exists($conditionType, CLASSIFIEDS_VEHICLE_CONDITIONS)) {
        $errors['condition_type'] = 'Состояние — выберите «Новый» или «С пробегом».';
        $conditionType = '';
    }

    if ($ownersRaw !== '') {
        if (preg_match('/^\d{1,2}$/', $ownersRaw) !== 1 || (int) $ownersRaw > CLASSIFIEDS_OWNERS_MAX) {
            $errors['owners_count'] = 'Число владельцев — от 0 до ' . CLASSIFIEDS_OWNERS_MAX . '.';
        } else {
            $ownersCount = (int) $ownersRaw;
        }
    }

    if ($vin !== '') {
        if (preg_match('/^[A-HJ-NPR-Z0-9]{17}$/', $vin) !== 1) {
            $errors['vin'] = 'VIN — 17 латинских букв и цифр без I, O и Q.';
        }
    }

    if (!array_key_exists($sellerType, CLASSIFIEDS_SELLER_TYPES)) {
        $errors['seller_type'] = 'Тип продавца — выберите частное лицо или автосалон.';
        $sellerType = 'PRIVATE';
    }

    if ($sellerType === 'SALON') {
        if ($salonName === '') {
            $errors['salon_name'] = 'Укажите название автосалона.';
        }
    } else {
        $salonName = '';
    }

    if (mb_strlen($salonName) > CLASSIFIEDS_SALON_MAX) {
        $errors['salon_name'] = 'Название автосалона длиннее ' . CLASSIFIEDS_SALON_MAX . ' символов — сократите.';
    }

    return [
        'errors' => $errors,
        'values' => [
            'title' => $title,
            'slug' => $slugCheck['slug'],
            'category' => $category,
            'body' => $bodyClean,
            'price' => $price === null ? '' : (string) $price,
            'price_float' => $price,
            'negotiable' => $negotiable,
            'location' => $location,
            'status' => $status,
            'seo_title' => $seoTitle,
            'seo_description' => $seoDescription,
            'noindex' => $noindex,
            'views_public' => $viewsPublic,
            'make' => $make,
            'model' => $model,
            'year' => $year,
            'mileage' => $mileage,
            'engine_volume' => $engineVolume,
            'engine_power' => $enginePower,
            'fuel' => $fuel,
            'transmission' => $transmission,
            'drive' => $drive,
            'body_type' => $bodyType,
            'color' => $color,
            'condition_type' => $conditionType,
            'owners_count' => $ownersCount,
            'vin' => $vin,
            'exchange' => $exchange,
            'seller_type' => $sellerType,
            'salon_name' => $salonName,
        ],
    ];
}

/**
 * Новое объявление: сделано только в кабинете, владелец — тот, кто открывает форму.
 *
 * @param array<string, mixed> $values результат classifiedsValidateListing()
 * @return array{ok: bool, error: string, id: string, notice: string}
 */
function classifiedsCreateListing(string $ownerId, array $values, ?DateTimeImmutable $now = null): array
{
    $moment = $now ?? nowUtc();
    $slug = (string) $values['slug'];

    if ($slug === '') {
        return ['ok' => false, 'error' => 'Адрес не собрался из названия.', 'id' => '', 'notice' => ''];
    }

    $id = newId();
    // Цена и валюта пишутся только вместе: без рублёвой цены поле остаётся NULL,
    // и карточка показывает «договорная».
    $price = $values['price_float'];

    // Валидатор проверял занятость адреса спокойно, но между проверкой и вставкой сосед
    // успел закоммититься — уникальный ключ classifieds_listing_slug ловит проигравшего
    // отказом базы, и сырой 500 человеку не ответ. Причина — та же формулировка, что и у
    // штатной занятости; характеристики и галерея не пишутся вовсе: транзакция откатилась.
    try {
        tx(static function () use ($id, $ownerId, $values, $slug, $price, $moment): void {
            insert('classifieds_listing', [
                'id' => $id,
                'owner_id' => $ownerId,
                'category_id' => (string) $values['category'],
                'slug' => $slug,
                'title' => (string) $values['title'],
                'body' => (string) $values['body'],
                'price' => $price,
                'currency' => (string) ($values['currency'] ?? CLASSIFIEDS_CURRENCY),
                'negotiable' => (int) $values['negotiable'],
                'location' => (string) $values['location'] !== '' ? (string) $values['location'] : null,
                'make' => (string) ($values['make'] ?? '') !== '' ? (string) $values['make'] : null,
                'model' => (string) ($values['model'] ?? '') !== '' ? (string) $values['model'] : null,
                'year' => $values['year'] ?? null,
                'mileage' => $values['mileage'] ?? null,
                'engine_volume' => $values['engine_volume'] ?? null,
                'engine_power' => $values['engine_power'] ?? null,
                'fuel' => (string) ($values['fuel'] ?? '') !== '' ? (string) $values['fuel'] : null,
                'transmission' => (string) ($values['transmission'] ?? '') !== '' ? (string) $values['transmission'] : null,
                'drive' => (string) ($values['drive'] ?? '') !== '' ? (string) $values['drive'] : null,
                'body_type' => (string) ($values['body_type'] ?? '') !== '' ? (string) $values['body_type'] : null,
                'color' => (string) ($values['color'] ?? '') !== '' ? (string) $values['color'] : null,
                'condition_type' => (string) ($values['condition_type'] ?? '') !== '' ? (string) $values['condition_type'] : null,
                'owners_count' => $values['owners_count'] ?? null,
                'vin' => (string) ($values['vin'] ?? '') !== '' ? (string) $values['vin'] : null,
                'exchange' => (int) ($values['exchange'] ?? 0) === 1 ? 1 : 0,
                'seller_type' => (string) ($values['seller_type'] ?? 'PRIVATE') === 'SALON' ? 'SALON' : 'PRIVATE',
                'salon_name' => (string) ($values['salon_name'] ?? '') !== '' ? (string) $values['salon_name'] : null,
                'image' => isset($values['image']) && (string) $values['image'] !== '' ? (string) $values['image'] : null,
                'status' => (string) $values['status'],
                'expires_at' => (string) $values['status'] === 'PUBLISHED' ? classifiedsListingNewExpiry($moment) : null,
                'moderation_note' => null,
                'submitted_at' => (string) $values['status'] === 'PENDING_REVIEW' ? utcStamp($moment) : null,
                'seo_title' => (string) $values['seo_title'] !== '' ? (string) $values['seo_title'] : null,
                'seo_description' => (string) $values['seo_description'] !== '' ? (string) $values['seo_description'] : null,
                'noindex' => (int) $values['noindex'],
                'views_public' => (int) ($values['views_public'] ?? 1),
                'created_at' => utcStamp($moment),
                'updated_at' => utcStamp($moment),
            ]);

            if (isset($values['attributes']) && is_array($values['attributes'])) {
                classifiedsReplaceListingAttributes($id, $values['attributes']);
            }

            if (isset($values['gallery']) && is_array($values['gallery'])) {
                classifiedsReplaceListingImages($id, array_values(array_map('strval', $values['gallery'])), $moment);
            }
        });
    } catch (Throwable $error) {
        return [
            'ok' => false,
            'error' => duplicateReason($error, 'По такому адресу уже есть объявление — придумайте другой.'),
            'id' => '',
            'notice' => '',
        ];
    }

    logInfo('classifieds.listing_created', ['listingId' => $id, 'slug' => $slug, 'status' => (string) $values['status']]);

    return ['ok' => true, 'error' => '', 'id' => $id, 'notice' => 'listing_saved'];
}

/**
 * Правка объявления: строка, характеристики и галерея едят одной транзакцией — сбой посреди
 * сохранения не оставляет объявление с новым текстом и старыми атрибутами. Владение проверяет
 * вызывающий код (кабинет), форма приносит готовый статус и категорию — здесь только запись.
 *
 * @param array<string, mixed> $values результат classifiedsValidateListing()
 * @return array{ok: bool, error: string, notice: string}
 */
function classifiedsUpdateListing(string $id, array $values, ?DateTimeImmutable $now = null): array
{
    $listing = classifiedsListingById($id);

    if ($listing === null) {
        return ['ok' => false, 'error' => 'Объявления уже нет — обновите список.', 'notice' => ''];
    }

    $slug = (string) $values['slug'];

    if ($slug === '') {
        return ['ok' => false, 'error' => 'Не задан адрес объявления.', 'notice' => ''];
    }

    $moment = $now ?? nowUtc();
    $status = (string) $values['status'];
    // Первая публикация и повторная после черновика получают новый срок. Правка истёкшего
    // срок НЕ сдвигает: бесплатно продлевать истёкшее из правки нельзя — продление это
    // явное действие владельца («Опубликовать» в кабинете) или платное продление.
    // Обычное редактирование опубликованного срок не сдвигает.
    $expiresAt = $listing['expires_at'];
    // Отправка на проверку начинает новый круг: старая причина отказа больше не актуальна.
    $moderationNote = $status === 'PENDING_REVIEW' ? null : $listing['moderation_note'];
    $submittedAt = $status === 'PENDING_REVIEW' ? utcStamp($moment) : null;

    if ($status !== 'PUBLISHED') {
        $expiresAt = null;
    } elseif ($expiresAt === null || (string) $listing['status'] !== 'PUBLISHED') {
        $expiresAt = classifiedsListingNewExpiry($moment);
    }

    if ($status !== 'REJECTED') {
        $moderationNote = null;
    }

    // Тот же слаг-конфликт, что у создания: валидатор пропустил адрес, сосед появился
    // позже проверки. UPDATE ловит отказ уникального ключа — человеку возвращается та же
    // причина об адресе, а правимое объявление остаётся в прежнем виде: tx() откатила
    // всё, что успели переписать характеристики и галерея.
    try {
        tx(static function () use ($id, $values, $status, $expiresAt, $moderationNote, $submittedAt, $moment): void {
            run(
                'UPDATE ' . t('classifieds_listing')
                . ' SET category_id = ?, slug = ?, title = ?, body = ?, price = ?, negotiable = ?, location = ?,'
                . ' make = ?, model = ?, year = ?, mileage = ?, engine_volume = ?, engine_power = ?, fuel = ?,'
                . ' transmission = ?, drive = ?, body_type = ?, color = ?, condition_type = ?, owners_count = ?,'
                . ' vin = ?, exchange = ?, seller_type = ?, salon_name = ?,'
                . ' image = ?, status = ?, expires_at = ?, moderation_note = ?, submitted_at = ?, seo_title = ?, seo_description = ?, noindex = ?, views_public = ?, updated_at = ? WHERE id = ?',
                [
                    (string) $values['category'],
                    (string) $values['slug'],
                    (string) $values['title'],
                    (string) $values['body'],
                    $values['price_float'],
                    (int) $values['negotiable'],
                    (string) $values['location'] !== '' ? (string) $values['location'] : null,
                    (string) ($values['make'] ?? '') !== '' ? (string) $values['make'] : null,
                    (string) ($values['model'] ?? '') !== '' ? (string) $values['model'] : null,
                    $values['year'] ?? null,
                    $values['mileage'] ?? null,
                    $values['engine_volume'] ?? null,
                    $values['engine_power'] ?? null,
                    (string) ($values['fuel'] ?? '') !== '' ? (string) $values['fuel'] : null,
                    (string) ($values['transmission'] ?? '') !== '' ? (string) $values['transmission'] : null,
                    (string) ($values['drive'] ?? '') !== '' ? (string) $values['drive'] : null,
                    (string) ($values['body_type'] ?? '') !== '' ? (string) $values['body_type'] : null,
                    (string) ($values['color'] ?? '') !== '' ? (string) $values['color'] : null,
                    (string) ($values['condition_type'] ?? '') !== '' ? (string) $values['condition_type'] : null,
                    $values['owners_count'] ?? null,
                    (string) ($values['vin'] ?? '') !== '' ? (string) $values['vin'] : null,
                    (int) ($values['exchange'] ?? 0) === 1 ? 1 : 0,
                    (string) ($values['seller_type'] ?? 'PRIVATE') === 'SALON' ? 'SALON' : 'PRIVATE',
                    (string) ($values['salon_name'] ?? '') !== '' ? (string) $values['salon_name'] : null,
                    isset($values['image']) && (string) $values['image'] !== '' ? (string) $values['image'] : null,
                    $status,
                    $expiresAt,
                    $moderationNote,
                    $submittedAt,
                    (string) $values['seo_title'] !== '' ? (string) $values['seo_title'] : null,
                    (string) $values['seo_description'] !== '' ? (string) $values['seo_description'] : null,
                    (int) $values['noindex'],
                    (int) ($values['views_public'] ?? 1),
                    utcStamp($moment),
                    $id,
                ]
            );

            if (isset($values['attributes']) && is_array($values['attributes'])) {
                classifiedsReplaceListingAttributes($id, $values['attributes']);
            }

            if (isset($values['gallery']) && is_array($values['gallery'])) {
                classifiedsReplaceListingImages($id, array_values(array_map('strval', $values['gallery'])), $moment);
            }
        });
    } catch (Throwable $error) {
        return [
            'ok' => false,
            'error' => duplicateReason($error, 'По такому адресу уже есть объявление — придумайте другой.'),
            'notice' => '',
        ];
    }

    logInfo('classifieds.listing_updated', ['listingId' => $id, 'slug' => (string) $values['slug'], 'status' => $status]);

    return ['ok' => true, 'error' => '', 'notice' => 'listing_saved'];
}

/**
 * Адрес категории на доске. Живёт в lib-слое: адрес строят и контроллер, и разметка
 * для поисковиков, и JSON-выдача — им нужен один и тот же путь.
 */
function classifiedsCategoryHref(string $slug): string
{
    return '/classifieds/c/' . rawurlencode($slug);
}

/** Адрес объявления на доске. */
function classifiedsListingHref(string $slug): string
{
    return '/classifieds/' . rawurlencode($slug);
}

/**
 * Смена статуса объявления владельцем: публикация или снятие. Полная проверка
 * права владения — на вызывающем (кабинет), здесь только допустимые статусы.
 *
 * @return array{ok: bool, error: string, notice: string}
 */
function classifiedsListingSetStatus(string $id, string $ownerId, string $status, ?DateTimeImmutable $now = null): array
{
    if (!in_array($status, CLASSIFIEDS_STATUS, true)) {
        return ['ok' => false, 'error' => 'Неизвестный статус объявления.', 'notice' => ''];
    }

    $listing = classifiedsListingById($id);

    if ($listing === null || (string) $listing['owner_id'] !== $ownerId) {
        return ['ok' => false, 'error' => 'Объявления уже нет — обновите список.', 'notice' => ''];
    }

    $moment = $now ?? nowUtc();
    $expiresAt = $status === 'PUBLISHED' ? classifiedsListingNewExpiry($moment) : null;
    $submittedAt = $status === 'PENDING_REVIEW' ? utcStamp($moment) : null;
    $note = $status === 'PENDING_REVIEW' ? null : $listing['moderation_note'];

    run(
        'UPDATE ' . t('classifieds_listing') . ' SET status = ?, expires_at = ?, moderation_note = ?,'
        . ' submitted_at = ?, updated_at = ? WHERE id = ?',
        [$status, $expiresAt, $note, $submittedAt, utcStamp($moment), $id]
    );
    logInfo('classifieds.listing_status', ['listingId' => $id, 'status' => $status]);

    // Событие доски: снятие с публикации — тоже событие, о нём подписчик узнаёт из
    // приёмника, а не из витрины, где объявления просто исчезают.
    if ($status === 'DRAFT' && (string) $listing['status'] === 'PUBLISHED') {
        classifiedsWebhookEvent('listing.hidden', classifiedsWebhookListingData($listing));
    }

    return [
        'ok' => true,
        'error' => '',
        'notice' => match ($status) {
            'PUBLISHED' => 'listing_published',
            'PENDING_REVIEW' => 'listing_submitted',
            default => 'listing_hidden',
        },
    ];
}

/**
 * Клонирование объявления в черновик владельца. Копируются текст, цена, категория и атрибуты,
 * но НЕ изображения: файлы общие, и удаление копии стёрло бы их у оригинала.
 *
 * @return array{ok: bool, error: string, id: string, notice: string}
 */
function classifiedsListingClone(string $id, string $ownerId, ?DateTimeImmutable $now = null): array
{
    $listing = classifiedsListingById($id);

    if ($listing === null || (string) $listing['owner_id'] !== $ownerId) {
        return ['ok' => false, 'error' => 'Объявление не найдено — возможно, оно уже удалено.', 'id' => '', 'notice' => ''];
    }

    $suffix = ' (копия)';
    $title = (string) $listing['title'];

    if (mb_strlen($title . $suffix) > CLASSIFIEDS_TITLE_MAX) {
        $title = rtrim(mb_substr($title, 0, CLASSIFIEDS_TITLE_MAX - mb_strlen($suffix))) . $suffix;
    } else {
        $title .= $suffix;
    }

    $slugPlan = classifiedsSlugPlan('', $title, static fn (string $candidate): bool => classifiedsListingSlugTaken($candidate), 'listing');

    if ($slugPlan['slug'] === '' || $slugPlan['error'] !== '') {
        return ['ok' => false, 'error' => 'Не удалось подобрать адрес для копии.', 'id' => '', 'notice' => ''];
    }

    $moment = $now ?? nowUtc();
    $newId = newId();
    $slug = $slugPlan['slug'];
    $attributes = [];

    foreach (all(
        'SELECT attribute_id, value_text, value_number FROM ' . t('classifieds_listing_attribute') . ' WHERE listing_id = ?',
        [$id]
    ) as $row) {
        $attributes[(string) $row['attribute_id']] = [
            'value_text' => $row['value_text'] === null ? null : (string) $row['value_text'],
            'value_number' => $row['value_number'] === null ? null : (float) $row['value_number'],
        ];
    }

    tx(static function () use ($newId, $ownerId, $listing, $slug, $title, $moment, $attributes): void {
        insert('classifieds_listing', [
            'id' => $newId,
            'owner_id' => $ownerId,
            'category_id' => (string) $listing['category_id'],
            'slug' => $slug,
            'title' => $title,
            'body' => (string) $listing['body'],
            'price' => $listing['price'],
            'currency' => (string) $listing['currency'],
            'negotiable' => $listing['negotiable'] ? 1 : 0,
            'location' => $listing['location'],
            'make' => $listing['make'] ?? null,
            'model' => $listing['model'] ?? null,
            'year' => $listing['year'] ?? null,
            'mileage' => $listing['mileage'] ?? null,
            'engine_volume' => $listing['engine_volume'] ?? null,
            'engine_power' => $listing['engine_power'] ?? null,
            'fuel' => $listing['fuel'] ?? null,
            'transmission' => $listing['transmission'] ?? null,
            'drive' => $listing['drive'] ?? null,
            'body_type' => $listing['body_type'] ?? null,
            'color' => $listing['color'] ?? null,
            'condition_type' => $listing['condition_type'] ?? null,
            'owners_count' => $listing['owners_count'] ?? null,
            'vin' => $listing['vin'] ?? null,
            'exchange' => !empty($listing['exchange']) ? 1 : 0,
            'seller_type' => (string) ($listing['seller_type'] ?? 'PRIVATE') === 'SALON' ? 'SALON' : 'PRIVATE',
            'salon_name' => $listing['salon_name'] ?? null,
            'image' => null,
            'status' => 'DRAFT',
            'expires_at' => null,
            'seo_title' => $listing['seo_title'],
            'seo_description' => $listing['seo_description'],
            'noindex' => $listing['noindex'] ? 1 : 0,
            // Счётчик у копии свой (с нуля), а показывать ли его гостям — как в оригинале.
            'views_public' => $listing['views_public'] ? 1 : 0,
            'created_at' => utcStamp($moment),
            'updated_at' => utcStamp($moment),
        ]);

        if ($attributes !== []) {
            classifiedsReplaceListingAttributes($newId, $attributes);
        }
    });

    logInfo('classifieds.listing_cloned', ['listingId' => $id, 'copyId' => $newId]);

    return ['ok' => true, 'error' => '', 'id' => $newId, 'notice' => 'listing_cloned'];
}

/**
 * Удаление объявления владельцем. Черновики удаляются молча; опубликованное сначала
 * снимается с публикации событием — подписчик узнаёт о исчезновении, а не замечает его
 * молчанием витрины: отсутствие объявления в выдаче и событие «снято» различаются.
 *
 * @return array{ok: bool, error: string, notice: string}
 */
function classifiedsListingDelete(string $id, string $ownerId): array
{
    $listing = classifiedsListingById($id);

    if ($listing === null || (string) $listing['owner_id'] !== $ownerId) {
        return ['ok' => false, 'error' => 'Объявления уже нет — обновите список.', 'notice' => ''];
    }

    $files = classifiedsListingGalleryHrefs($id);
    $cover = (string) ($listing['image'] ?? '');

    if ($cover !== '') {
        array_unshift($files, $cover);
    }

    // Событие уходит ДО стирания строки: приёмник, пришедший позже удаления, получил бы
    // обещание «сам заберёт детали» по адресу, которого уже нет. Данные события — снимок
    // строки с её текущим статусом: подписчик видит именно то, что было снято.
    if ((string) $listing['status'] === 'PUBLISHED') {
        classifiedsWebhookEvent('listing.hidden', classifiedsWebhookListingData($listing));
    }

    // Ниже живёт окно «событие ушло, DELETE не дошёл»: крэш процесса между этими строками
    // оставляет подписчика с честным «скрыто» и живым объявлением. Порядком (событие раньше
    // стирания) закрывается враньё в обратную сторону, а это окно — только полноценным
    // outbox: событие в таблице и доставка после фиксации, схема в этом цикле не меняется.
    // Отказ доставки сам по себе невосстановим: строка стирается, снимок уходит только в
    // журнал с payload (classifiedsWebhookSend) — сбой досылается руками.
    run('DELETE FROM ' . t('classifieds_listing') . ' WHERE id = ?', [$id]);
    logInfo('classifieds.listing_deleted', ['listingId' => $id]);

    foreach (array_unique($files) as $href) {
        classifiedsImageDelete($href);
    }

    return ['ok' => true, 'error' => '', 'notice' => 'listing_deleted'];
}
