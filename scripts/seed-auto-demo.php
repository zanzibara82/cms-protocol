<?php

declare(strict_types=1);

// Автомобильная витрина NovaCMS: демо-раздел «Авто» на доске объявлений, каталог
// автозапчастей в магазине и лендинг /auto на теме «Лендинг». Скрипт идемпотентен:
// категории и объявления ищутся по slug, а существующие записи обновляются.
// По умолчанию печатает план; --write применяет изменения.
//
// Требует установленных приложений «Интернет-магазин» и «Доска объявлений» и свежих
// миграций (версии 1.1.0 и 1.6.0).

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

require_once __DIR__ . '/../core/bootstrap.php';
require_once __DIR__ . '/../apps/commerce/lib/boot.php';
require_once __DIR__ . '/../apps/classifieds/lib/boot.php';

set_exception_handler(static function (Throwable $error): void {
    fwrite(STDERR, 'Отказ: ' . $error->getMessage() . "\n");
    exit(1);
});

$write = array_key_exists('write', getopt('', ['write']));
$asset = static fn (string $name): string => '/assets/auto/' . $name;

/**
 * @param array<string, mixed> $values
 * @return array<string, mixed>
 */
function autoLandingSection(string $anchor, array $values): array
{
    return array_merge([
        'anchor' => $anchor,
        'badge' => '',
        'title' => '',
        'lead_text' => '',
        'note' => '',
        'image' => '',
        'image_alt' => '',
        'buttons' => [],
        'items' => [],
        'settings' => [],
        'layout' => '',
        'width' => 'full',
        'visible' => true,
    ], $values);
}

/**
 * @return array<string, array{title: string, order: int}>
 */
function autoCommerceCategoriesSpec(): array
{
    return [
        'zapchasti' => ['title' => 'Автозапчасти', 'order' => 10],
        'masla-filtry' => ['title' => 'Масла и фильтры', 'order' => 11],
        'tormoza' => ['title' => 'Тормозная система', 'order' => 12],
        'shiny-diski' => ['title' => 'Шины и диски', 'order' => 13],
        'elektrika' => ['title' => 'Электрика и свет', 'order' => 14],
    ];
}

/**
 * @return list<array<string, mixed>>
 */
function autoCommerceProductsSpec(): array
{
    return [
        [
            'slug' => 'maslo-5w30-4l',
            'sku' => 'OIL-5W30-4',
            'title' => 'Моторное масло 5W-30, 4 л',
            'brand' => 'AutoLine',
            'lead_text' => 'Синтетическое моторное масло для бензиновых двигателей 1.6 и 1.8. Допуск API SP, ACEA C3.',
            'cover' => '/assets/auto/part-oil.svg',
            'categories' => ['zapchasti', 'masla-filtry'],
            'oem' => 'AL-5W30-4',
            'part_condition' => 'NEW',
            'car_make' => 'Lada',
            'car_model' => 'Vesta',
            'year_from' => '2018',
            'year_to' => '2024',
            'warranty_months' => '12',
            'fitment_notes' => 'Бензиновые двигатели 1.6 и 1.8, допуск API SP / ACEA C3',
            'price_retail' => 3290.0,
            'price_promo' => null,
            'stock' => 24,
            'body' => [
                ['title' => 'Когда менять', 'text' => 'Рекомендуемый интервал замены — каждые 10 000 км или раз в год при городской эксплуатации.'],
                ['title' => 'Что внутри', 'text' => 'Канистра 4 литра, синтетическая основа, пакет присадок для защиты двигателя от износа и отложений.'],
            ],
        ],
        [
            'slug' => 'filtry-salona-ugolnyj',
            'sku' => 'CAB-FILTER-01',
            'title' => 'Фильтр салона угольный, Toyota Camry',
            'brand' => 'FilterPro',
            'lead_text' => 'Угольный салонный фильтр для Toyota Camry XV70: задерживает пыль, пыльцу и неприятные запахи.',
            'cover' => '/assets/auto/part-filter.svg',
            'categories' => ['zapchasti', 'masla-filtry'],
            'oem' => 'FP-1901C',
            'part_condition' => 'NEW',
            'car_make' => 'Toyota',
            'car_model' => 'Camry',
            'year_from' => '2018',
            'year_to' => '2024',
            'warranty_months' => '6',
            'fitment_notes' => 'Поколение XV70, угольный фильтр, замена раз в 15 000 км',
            'price_retail' => 890.0,
            'price_promo' => null,
            'stock' => 40,
            'body' => [
                ['title' => 'Особенности', 'text' => 'Активированный уголь и многослойная структура удерживают мелкодисперсную пыль и запахи.'],
            ],
        ],
        [
            'slug' => 'kolodki-toyota-camry',
            'sku' => 'BRK-CAMRY-18',
            'title' => 'Тормозные колодки передние, Toyota Camry',
            'brand' => 'StopTech',
            'lead_text' => 'Передние тормозные колодки для Toyota Camry XV70 без датчика износа. Комплект на ось.',
            'cover' => '/assets/auto/part-brakes.svg',
            'categories' => ['zapchasti', 'tormoza'],
            'oem' => '04465-0K290',
            'part_condition' => 'NEW',
            'car_make' => 'Toyota',
            'car_model' => 'Camry',
            'year_from' => '2018',
            'year_to' => '2025',
            'warranty_months' => '12',
            'fitment_notes' => 'Передняя ось, без датчика износа, комплект 4 колодки',
            'price_retail' => 5490.0,
            'price_promo' => 4990.0,
            'stock' => 12,
            'body' => [
                ['title' => 'Описание', 'text' => 'Керамическая смесь с низким уровнем шума и пыли. В комплект входят противоскрипные пластины.'],
            ],
        ],
        [
            'slug' => 'shiny-205-55-r16',
            'sku' => 'TIRE-2055516',
            'title' => 'Шины летние 205/55 R16, комплект 4 шт.',
            'brand' => 'RoadGrip',
            'lead_text' => 'Летние шины для легковых автомобилей: уверенное сцепление на мокрой дороге и комфортная езда.',
            'cover' => '/assets/auto/part-tires.svg',
            'categories' => ['zapchasti', 'shiny-diski'],
            'oem' => 'RG-2055516',
            'part_condition' => 'NEW',
            'car_make' => 'Kia',
            'car_model' => 'Rio',
            'year_from' => '2017',
            'year_to' => '2023',
            'warranty_months' => '24',
            'fitment_notes' => 'Комплект 4 шт., индекс нагрузки 91V, летний рисунок',
            'price_retail' => 28600.0,
            'price_promo' => 27900.0,
            'stock' => 8,
            'body' => [
                ['title' => 'Характеристики', 'text' => 'Размер 205/55 R16, индекс нагрузки 91 (615 кг), индекс скорости V (240 км/ч).'],
            ],
        ],
        [
            'slug' => 'fara-led-levaya',
            'sku' => 'HEAD-LED-L',
            'title' => 'Фара LED левая, Toyota Camry, б/у',
            'brand' => 'Toyota Original',
            'lead_text' => 'Оригинальная светодиодная фара левая после разборки. Проверена, крепления целые, без трещин.',
            'cover' => '/assets/auto/part-headlight.svg',
            'categories' => ['zapchasti', 'elektrika'],
            'oem' => '81150-30A70',
            'part_condition' => 'USED',
            'car_make' => 'Toyota',
            'car_model' => 'Camry',
            'year_from' => '2018',
            'year_to' => '2021',
            'warranty_months' => '',
            'fitment_notes' => 'Оригинал, левая сторона, разъём и блок управления в комплекте',
            'price_retail' => 12900.0,
            'price_promo' => null,
            'stock' => 1,
            'body' => [
                ['title' => 'Состояние', 'text' => 'Б/у, без сколов и трещин. Стекло прозрачное, все светодиоды проверены.'],
            ],
        ],
        [
            'slug' => 'akb-60ah-obratnaya-polyarnost',
            'sku' => 'BAT-60-R',
            'title' => 'Аккумулятор 60 Ач, обратная полярность',
            'brand' => 'VoltPower',
            'lead_text' => 'Необслуживаемый автомобильный аккумулятор 60 Ач с обратной полярностью и пусковым током 540 А.',
            'cover' => '/assets/auto/part-battery.svg',
            'categories' => ['zapchasti', 'elektrika'],
            'oem' => 'VP-60R',
            'part_condition' => 'NEW',
            'car_make' => 'Lada',
            'car_model' => 'Granta',
            'year_from' => '2015',
            'year_to' => '2024',
            'warranty_months' => '24',
            'fitment_notes' => '60 Ач, 12 В, обратная полярность, пусковой ток 540 А',
            'price_retail' => 7990.0,
            'price_promo' => 7490.0,
            'stock' => 15,
            'body' => [
                ['title' => 'Параметры', 'text' => 'Ёмкость 60 Ач, напряжение 12 В, полярность обратная (R), размер 242×175×190 мм.'],
            ],
        ],
    ];
}

/**
 * @return list<array<string, mixed>>
 */
function autoClassifiedsListingsSpec(string $privateSellerId, string $salonSellerId, string $salonName): array
{
    return [
        [
            'slug' => 'haval-jolion-2023',
            'owner_id' => $privateSellerId,
            'title' => 'Haval Jolion 2023, 1.5T 4WD',
            'body' => "Один владелец, официальный дилер, полное обслуживание по регламенту.\n\nКомплектация Tech Plus: панорамная крыша, камеры 360°, подогрев передних и задних сидений, адаптивный круиз-контроль. Возможен обмен на седан с доплатой.",
            'price' => '2690000',
            'location' => 'Москва',
            'cover' => '/assets/auto/car-haval-jolion.webp',
            'make' => 'Haval',
            'model' => 'Jolion',
            'year' => '2023',
            'mileage' => '28000',
            'engine_volume' => '1.5',
            'engine_power' => '143',
            'fuel' => 'Бензин',
            'transmission' => 'Автомат',
            'drive' => 'Полный',
            'body_type' => 'Кроссовер',
            'color' => 'Чёрный',
            'condition_type' => 'USED',
            'owners_count' => '1',
            'vin' => 'XW7BF4FK0PA123456',
            'exchange' => '1',
            'seller_type' => 'PRIVATE',
            'salon_name' => '',
        ],
        [
            'slug' => 'geely-monjaro-2022',
            'owner_id' => $salonSellerId,
            'title' => 'Geely Monjaro 2022, 2.0T 4WD',
            'body' => "Проверенный автомобиль из парка автосалона: один владелец, сервисная история, юридически чистый.\n\nКомплектация Flagship: кожаный салон, проекция на лобовое стекло, аудиосистема Bose, электропривод багажника. Поможем с оформлением и trade-in.",
            'price' => '3390000',
            'location' => 'Москва',
            'cover' => '/assets/auto/car-geely-monjaro.webp',
            'make' => 'Geely',
            'model' => 'Monjaro',
            'year' => '2022',
            'mileage' => '41500',
            'engine_volume' => '2.0',
            'engine_power' => '238',
            'fuel' => 'Бензин',
            'transmission' => 'Автомат',
            'drive' => 'Полный',
            'body_type' => 'Кроссовер',
            'color' => 'Синий',
            'condition_type' => 'USED',
            'owners_count' => '1',
            'vin' => 'Z8TNF4FK0PM123457',
            'exchange' => '',
            'seller_type' => 'SALON',
            'salon_name' => $salonName,
        ],
        [
            'slug' => 'jetour-dashing-2023',
            'owner_id' => $privateSellerId,
            'title' => 'Jetour Dashing 2023, 1.6T',
            'body' => "Продаю в связи с переездом. Автомобиль на гарантии завода, все ТО пройдены вовремя.\n\nКомплектация Dreamline: двухзонный климат, камера заднего вида, бесключевой доступ, светодиодная оптика. Готов рассмотреть обмен на кроссовер меньшего размера.",
            'price' => '2749000',
            'location' => 'Санкт-Петербург',
            'cover' => '/assets/auto/car-jetour-dashing.webp',
            'make' => 'Jetour',
            'model' => 'Dashing',
            'year' => '2023',
            'mileage' => '19800',
            'engine_volume' => '1.6',
            'engine_power' => '186',
            'fuel' => 'Бензин',
            'transmission' => 'Автомат',
            'drive' => 'Передний',
            'body_type' => 'Кроссовер',
            'color' => 'Серый',
            'condition_type' => 'USED',
            'owners_count' => '1',
            'vin' => 'X9L2S4FK0RA123458',
            'exchange' => '1',
            'seller_type' => 'PRIVATE',
            'salon_name' => '',
        ],
        [
            'slug' => 'li-l7-2024',
            'owner_id' => $salonSellerId,
            'title' => 'Li L7 2024, гибрид, 4WD',
            'body' => "Свежий пример из шоурума: гибрид с запасом хода более 1000 км, полный привод и премиальный салон.\n\nКомплектация Max: пневмоподвеска, массаж и вентиляция передних сидений, холодильник, проекционный дисплей. Возможен trade-in вашего автомобиля.",
            'price' => '5990000',
            'location' => 'Москва',
            'cover' => '/assets/auto/car-li-l7.webp',
            'make' => 'Li',
            'model' => 'L7',
            'year' => '2024',
            'mileage' => '12000',
            'engine_volume' => '1.5',
            'engine_power' => '449',
            'fuel' => 'Гибрид',
            'transmission' => 'Автомат',
            'drive' => 'Полный',
            'body_type' => 'Кроссовер',
            'color' => 'Белый',
            'condition_type' => 'USED',
            'owners_count' => '1',
            'vin' => 'LC0C74C41RA123459',
            'exchange' => '1',
            'seller_type' => 'SALON',
            'salon_name' => $salonName,
        ],
        [
            'slug' => 'omoda-c7-2023',
            'owner_id' => $privateSellerId,
            'title' => 'Omoda C7 2023, 1.6T',
            'body' => "Аккуратный городской кроссовер, второй владелец, вложений не требует.\n\nКомплектация Supreme: панорама, беспроводная зарядка, камера 360°, подогрев руля. Небольшой торг при осмотре, обмен не рассматриваю.",
            'price' => '2850000',
            'location' => 'Казань',
            'cover' => '/assets/auto/car-omoda-c7.webp',
            'make' => 'Omoda',
            'model' => 'C7',
            'year' => '2023',
            'mileage' => '24300',
            'engine_volume' => '1.6',
            'engine_power' => '186',
            'fuel' => 'Бензин',
            'transmission' => 'Робот',
            'drive' => 'Передний',
            'body_type' => 'Кроссовер',
            'color' => 'Серый',
            'condition_type' => 'USED',
            'owners_count' => '2',
            'vin' => 'LVVDB11B0RD123460',
            'exchange' => '',
            'seller_type' => 'PRIVATE',
            'salon_name' => '',
        ],
    ];
}

$nav = autoCommerceCategoriesSpec();
$products = autoCommerceProductsSpec();
$listingsPlan = autoClassifiedsListingsSpec('', '', 'Автосалон Аврора');

if (!$write) {
    echo "План авто-демо:\n";
    echo '  Категории магазина: ' . implode(', ', array_keys($nav)) . "\n";
    echo '  Товары автозапчастей: ' . count($products) . "\n";
    echo "  Категории доски: avto, avto-legkovye, avto-zapchasti\n";
    echo '  Объявления автомобилей: ' . count($listingsPlan) . "\n";
    echo "  Страница-лендинг: /auto (тема landing)\n";
    echo "Добавьте --write, чтобы применить изменения.\n";
    exit(0);
}

// ---------------------------------------------------------------------------
// Категории магазина
// ---------------------------------------------------------------------------

$commerceCategoryIds = [];
$moment = utcStamp(nowUtc());

foreach ($nav as $slug => $spec) {
    $row = one('SELECT id FROM ' . t('commerce_category') . ' WHERE slug = ?', [$slug]);

    if ($row !== null) {
        run(
            'UPDATE ' . t('commerce_category') . ' SET title = ?, order_index = ?, visible = 1, updated_at = ? WHERE id = ?',
            [$spec['title'], $spec['order'], $moment, (string) $row['id']]
        );
        $commerceCategoryIds[$slug] = (string) $row['id'];

        continue;
    }

    $created = commerceCreateCategory([
        'slug' => $slug,
        'title' => $spec['title'],
        'order_index' => $spec['order'],
    ]);

    if (($created['ok'] ?? false) !== true) {
        throw new RuntimeException('Категория магазина «' . $slug . '»: ' . (string) ($created['error'] ?? ''));
    }

    $commerceCategoryIds[$slug] = (string) $created['id'];
}

// ---------------------------------------------------------------------------
// Товары автозапчастей
// ---------------------------------------------------------------------------

foreach ($products as $spec) {
    $categoryIds = [];

    foreach ($spec['categories'] as $categorySlug) {
        if (!isset($commerceCategoryIds[$categorySlug])) {
            throw new RuntimeException('Нет категории магазина ' . $categorySlug);
        }

        $categoryIds[] = $commerceCategoryIds[$categorySlug];
    }

    $fields = [
        'title' => (string) $spec['title'],
        'slug' => (string) $spec['slug'],
        'sku' => (string) $spec['sku'],
        'lead_text' => (string) $spec['lead_text'],
        'cover' => (string) $spec['cover'],
        'brand' => (string) $spec['brand'],
        'barcode' => '',
        'oem' => (string) $spec['oem'],
        'part_condition' => (string) $spec['part_condition'],
        'car_make' => (string) $spec['car_make'],
        'car_model' => (string) $spec['car_model'],
        'year_from' => (string) $spec['year_from'],
        'year_to' => (string) $spec['year_to'],
        'warranty_months' => (string) $spec['warranty_months'],
        'fitment_notes' => (string) $spec['fitment_notes'],
        'currency' => COMMERCE_CURRENCY_DEFAULT,
        'status' => 'PUBLISHED',
        'seo_title' => '',
        'seo_description' => '',
        'noindex' => '0',
    ];
    $values = [
        'fields' => $fields,
        'prices' => [
            'price_retail' => (float) $spec['price_retail'],
            'price_promo' => $spec['price_promo'] === null ? null : (float) $spec['price_promo'],
            'price_cost' => null,
        ],
        'stock' => (int) $spec['stock'],
        'body' => (array) $spec['body'],
        'slug' => (string) $spec['slug'],
        'categories' => $categoryIds,
    ];

    $existing = one('SELECT id FROM ' . t('commerce_product') . ' WHERE slug = ?', [(string) $spec['slug']]);

    if ($existing !== null) {
        $saved = commerceUpdateProduct((string) $existing['id'], $values, (string) $spec['slug']);
    } else {
        $saved = commerceCreateProduct($values);
    }

    if (($saved['ok'] ?? false) !== true) {
        throw new RuntimeException('Товар «' . (string) $spec['slug'] . '»: ' . (string) ($saved['error'] ?? ''));
    }
}

// ---------------------------------------------------------------------------
// Категории, продавцы и объявления доски
// ---------------------------------------------------------------------------

/**
 * @return array{id: string, parent_id: ?string, slug: string, title: string, order_index: int, visible: bool}
 */
function autoEnsureClassifiedsCategory(string $slug, string $title, ?string $parentId, int $orderIndex): array
{
    $moment = utcStamp(nowUtc());
    $row = one('SELECT id FROM ' . t('classifieds_category') . ' WHERE slug = ?', [$slug]);

    if ($row !== null) {
        run(
            'UPDATE ' . t('classifieds_category') . ' SET parent_id = ?, title = ?, order_index = ?, visible = 1, updated_at = ? WHERE id = ?',
            [$parentId, $title, $orderIndex, $moment, (string) $row['id']]
        );

        return (array) classifiedsCategoryById((string) $row['id']);
    }

    $id = newId();
    insert('classifieds_category', [
        'id' => $id,
        'parent_id' => $parentId,
        'slug' => $slug,
        'title' => $title,
        'order_index' => $orderIndex,
        'visible' => 1,
        'created_at' => $moment,
        'updated_at' => $moment,
    ]);

    return (array) classifiedsCategoryById($id);
}

/**
 * @return string id пользователя-продавца
 */
function autoEnsureSeller(string $email, string $name, string $phone, string $city, string $about): string
{
    $moment = utcStamp(nowUtc());
    $user = one('SELECT id FROM ' . t('user') . ' WHERE email = ?', [$email]);

    if ($user === null) {
        $id = newId();
        insert('user', [
            'id' => $id,
            'email' => $email,
            'password_hash' => hashPassword(bin2hex(random_bytes(12))),
            'name' => $name,
            'role' => 'seller',
            'session_version' => 0,
            'created_at' => $moment,
        ]);
    } else {
        $id = (string) $user['id'];
        run('UPDATE ' . t('user') . ' SET name = ? WHERE id = ?', [$name, $id]);
    }

    $profile = one('SELECT user_id FROM ' . t('classifieds_seller_profile') . ' WHERE user_id = ?', [$id]);

    if ($profile === null) {
        insert('classifieds_seller_profile', [
            'user_id' => $id,
            'phone' => $phone,
            'city' => $city,
            'about' => $about,
            'show_phone' => 1,
            'created_at' => $moment,
            'updated_at' => $moment,
        ]);
    } else {
        run(
            'UPDATE ' . t('classifieds_seller_profile') . ' SET phone = ?, city = ?, about = ?, show_phone = 1, updated_at = ? WHERE user_id = ?',
            [$phone, $city, $about, $moment, $id]
        );
    }

    return $id;
}

$avtoRoot = autoEnsureClassifiedsCategory('avto', 'Авто', null, 10);
$avtoPassenger = autoEnsureClassifiedsCategory('avto-legkovye', 'Легковые автомобили', $avtoRoot['id'], 10);
autoEnsureClassifiedsCategory('avto-zapchasti', 'Запчасти', $avtoRoot['id'], 11);

$privateName = 'Иван Петров';
$salonName = 'Автосалон Аврора';
$privateSellerId = autoEnsureSeller(
    'seller.auto@example.ru',
    $privateName,
    '+7 999 100-20-30',
    'Москва',
    'Частный продавец. Отвечаю быстро, показываю автомобиль по договорённости, помогу с проверкой и оформлением.'
);
$salonSellerId = autoEnsureSeller(
    'salon.auto@example.ru',
    $salonName,
    '+7 495 100-20-40',
    'Москва',
    'Автосалон с проверенными автомобилями с пробегом и новыми кроссоверами. Trade-in, кредит и оформление документов в день сделки.'
);

$listingSpecs = autoClassifiedsListingsSpec($privateSellerId, $salonSellerId, $salonName);

foreach ($listingSpecs as $spec) {
    $existing = one('SELECT id, status FROM ' . t('classifieds_listing') . ' WHERE slug = ?', [(string) $spec['slug']]);
    $post = [
        'title' => (string) $spec['title'],
        'slug' => (string) $spec['slug'],
        'category' => $avtoPassenger['id'],
        'body' => (string) $spec['body'],
        'price' => (string) $spec['price'],
        'negotiable' => '',
        'location' => (string) $spec['location'],
        'status' => 'PUBLISHED',
        'seo_title' => (string) $spec['title'] . ' — купить в ' . (string) $spec['location'],
        'seo_description' => 'Продажа автомобиля ' . (string) $spec['title'] . ': ' . (string) $spec['mileage'] . ' км, ' . (string) $spec['engine_volume'] . ' л, ' . (string) $spec['transmission'] . ', ' . (string) $spec['fuel'] . '. Цена ' . (string) $spec['price'] . ' ₽.',
        'noindex' => '',
        'views_public' => '1',
        'make' => (string) $spec['make'],
        'model' => (string) $spec['model'],
        'year' => (string) $spec['year'],
        'mileage' => (string) $spec['mileage'],
        'engine_volume' => (string) $spec['engine_volume'],
        'engine_power' => (string) $spec['engine_power'],
        'fuel' => (string) $spec['fuel'],
        'transmission' => (string) $spec['transmission'],
        'drive' => (string) $spec['drive'],
        'body_type' => (string) $spec['body_type'],
        'color' => (string) $spec['color'],
        'condition_type' => (string) $spec['condition_type'],
        'owners_count' => (string) $spec['owners_count'],
        'vin' => (string) $spec['vin'],
        'exchange' => (string) $spec['exchange'],
        'seller_type' => (string) $spec['seller_type'],
        'salon_name' => (string) $spec['salon_name'],
    ];
    $check = classifiedsValidateListing($post, $existing === null ? '' : (string) $existing['id']);

    if ($check['errors'] !== []) {
        throw new RuntimeException('Объявление «' . (string) $spec['slug'] . '»: ' . implode('; ', $check['errors']));
    }

    $values = $check['values'];
    $values['image'] = (string) $spec['cover'];
    $values['gallery'] = [];

    if ($existing !== null) {
        $saved = classifiedsUpdateListing((string) $existing['id'], $values);
    } else {
        $saved = classifiedsCreateListing((string) $spec['owner_id'], $values);
    }

    if (($saved['ok'] ?? false) !== true) {
        throw new RuntimeException('Объявление «' . (string) $spec['slug'] . '»: ' . (string) ($saved['error'] ?? ''));
    }
}

// ---------------------------------------------------------------------------
// Лендинг /auto
// ---------------------------------------------------------------------------

$sellHref = '/classifieds/cabinet/new?category=' . rawurlencode((string) $avtoPassenger['id']);
$salonSearchHref = '/classifieds/search?' . http_build_query(['auto' => ['seller_type' => 'SALON']]);

$carsForSlider = [];

foreach ([
    'haval-jolion-2023',
    'geely-monjaro-2022',
    'jetour-dashing-2023',
    'li-l7-2024',
    'omoda-c7-2023',
] as $carSlug) {
    foreach ($listingSpecs as $spec) {
        if ((string) $spec['slug'] !== $carSlug) {
            continue;
        }

        $carsForSlider[] = [
            'image' => $asset(basename((string) $spec['cover'])),
            'title' => (string) $spec['title'],
            'text' => (string) $spec['year'] . ' · ' . number_format((int) $spec['mileage'], 0, ',', ' ') . ' км · '
                . (string) $spec['engine_volume'] . ' л · ' . (string) $spec['transmission'] . ' · ' . (string) $spec['fuel'],
            'href' => '/classifieds/' . rawurlencode((string) $spec['slug']),
            'note' => (string) $spec['seller_type'] === 'SALON' ? 'Автосалон' : ((string) $spec['condition_type'] === 'NEW' ? 'Новый' : 'С пробегом'),
        ];
    }
}

$sections = [
    autoLandingSection('obzor', [
        'kind' => 'hero',
        'badge' => 'Авто · Запчасти · Автосалоны',
        'title' => 'Авто, запчасти и автосалоны — на одной площадке',
        'lead_text' => "Покупайте и продавайте автомобили с пробегом и новые, подбирайте запчасти по марке, модели и OEM-номеру, выбирайте проверенные автосалоны.\n\nВсё в одном месте: объявления с подробными характеристиками, каталог автозапчастей и удобный подбор автомобиля.",
        'note' => 'Автомобили с пробегом и новые · Автозапчасти · Автосалоны и частные продавцы',
        'image' => $asset('auto-hero.jpg'),
        'image_alt' => 'Современный кроссовер на тёмном фоне с янтарной подсветкой',
        'buttons' => [
            ['label' => 'Смотреть автомобили', 'href' => '/classifieds/c/avto', 'blank' => ''],
            ['label' => 'Подобрать запчасти', 'href' => '/shop/c/zapchasti', 'blank' => ''],
            ['label' => 'Продать авто', 'href' => $sellHref, 'blank' => ''],
        ],
    ]),
    autoLandingSection('nav', [
        'kind' => 'page_nav',
    ]),
    autoLandingSection('napravleniya', [
        'kind' => 'band',
        'badge' => 'Три направления',
        'title' => 'Купить, продать или обслужить автомобиль',
        'lead_text' => 'Площадка закрывает весь путь автовладельца: выбрать машину, продать старую, найти запчасти и обратиться к автосалону. Каждый раздел использует структурированные поля, поэтому поиск и карточки остаются понятными.',
        'note' => 'Автомобили · Автозапчасти · Автосалоны',
    ]),
    autoLandingSection('uslugi', [
        'kind' => 'cards',
        'badge' => 'Сервисы',
        'title' => 'Всё для сделки и ухода за машиной',
        'lead_text' => 'Покупка и продажа автомобилей, подбор запчастей и предложения автосалонов — в одном интерфейсе.',
        'items' => [
            ['title' => 'Покупка автомобиля', 'text' => 'Подбор по марке, модели, году, пробегу, коробке, приводу и бюджету среди частных продавцов и салонов.', 'note' => 'Авто с пробегом и новые', 'href' => '/classifieds/c/avto'],
            ['title' => 'Продажа автомобиля', 'text' => 'Структурированная карточка с характеристиками, фотографиями, VIN и пометкой о возможном обмене.', 'note' => 'Частные продавцы и салоны', 'href' => $sellHref],
            ['title' => 'Автозапчасти', 'text' => 'OEM-номер, состояние, марка и модель автомобиля, годы выпуска, гарантия и примечание по применяемости.', 'note' => 'Подбор по применяемости', 'href' => '/shop/c/zapchasti'],
            ['title' => 'Автосалоны', 'text' => 'Отдельный тип продавца, название салона и фильтр «Автосалон» в поиске объявлений.', 'note' => 'Проверенные продавцы', 'href' => $salonSearchHref],
            ['title' => 'Обмен и trade-in', 'text' => 'Отмечайте в объявлении, что готовы рассмотреть обмен или trade-in при покупке следующей машины.', 'note' => 'Гибкий расчёт'],
            ['title' => 'Умный подбор', 'text' => 'Фильтры по марке, модели, году от и до, цене, пробегу, КПП, топливу, кузову и типу продавца.', 'note' => 'Фильтры автомобилей', 'href' => '/classifieds/c/avto'],
        ],
    ]),
    autoLandingSection('avtomobili', [
        'kind' => 'cards_slider',
        'badge' => 'Автомобили',
        'title' => 'Свежие предложения',
        'lead_text' => 'Примеры объявлений с заполненными характеристиками: откройте карточку и посмотрите, как работают новые поля автомобиля.',
        'items' => $carsForSlider,
        'buttons' => [
            ['label' => 'Все автомобили', 'href' => '/classifieds/c/avto', 'blank' => ''],
        ],
    ]),
    autoLandingSection('zapchasti', [
        'kind' => 'split',
        'badge' => 'Автозапчасти',
        'title' => 'Запчасти, которые точно подойдут',
        'lead_text' => 'В магазине появился блок «Для автозапчастей». Он помогает не угадывать совместимость, а сразу видеть OEM-номер, состояние и применяемость к конкретной марке и модели.',
        'items' => [
            ['title' => 'OEM-номер', 'text' => 'Оригинальный артикул производителя хранится отдельно от SKU и участвует в поиске по витрине.'],
            ['title' => 'Состояние', 'text' => 'Новая деталь или б/у — понятная пометка в карточке товара и в разметке schema.org.'],
            ['title' => 'Применяемость', 'text' => 'Марка, модель и годы выпуска автомобиля до и после — покупатель сразу понимает, подойдёт ли деталь.'],
            ['title' => 'Гарантия и примечание', 'text' => 'Срок гарантии в месяцах и текстовое уточнение по установке или комплектации.'],
            ['title' => 'Поиск по авто и OEM', 'text' => 'Витрина ищет по названию, артикулу, OEM-номеру, марке и модели автомобиля.'],
        ],
        'image' => $asset('part-brakes.svg'),
        'image_alt' => 'Тормозные колодки — иллюстрация товара автозапчастей',
        'buttons' => [
            ['label' => 'Перейти в каталог запчастей', 'href' => '/shop/c/zapchasti', 'blank' => ''],
        ],
        'note' => 'Демо-каталог: масла, фильтры, тормоза, шины, электрика и аккумуляторы.',
    ]),
    autoLandingSection('salony', [
        'kind' => 'split',
        'badge' => 'Автосалоны',
        'title' => 'Автосалоны — рядом с вами',
        'lead_text' => 'Продавец может указать, что он автосалон, и название салона. Такие объявления легко отличить в ленте и отфильтровать в поиске.',
        'items' => [
            ['title' => 'Тип продавца', 'text' => 'В объявлении выбирается «Частное лицо» или «Автосалон», а для салона указывается название.'],
            ['title' => 'Отдельная метка', 'text' => 'В карточке и на странице объявления видно, что автомобиль продаёт автосалон.'],
            ['title' => 'Фильтр в поиске', 'text' => 'В подборе автомобиля есть фильтр «Продавец», который показывает только салоны или только частников.'],
            ['title' => 'Связь и сделка', 'text' => 'Покупатель видит контакты продавца, профиль и остальные автомобили салона.'],
        ],
        'image' => $asset('car-geely-monjaro.webp'),
        'image_alt' => 'Кроссовер Geely Monjaro из демо-объявления автосалона',
        'buttons' => [
            ['label' => 'Найти автосалоны', 'href' => $salonSearchHref, 'blank' => ''],
        ],
        'note' => 'В демо-каталоге два объявления от автосалона «Аврора».',
    ]),
    autoLandingSection('kak-kupit', [
        'kind' => 'steps',
        'badge' => 'Как купить',
        'title' => 'От выбора до ключей — четыре шага',
        'lead_text' => 'Понятный путь для покупателя и продавца без лишних звонков и переписок.',
        'items' => [
            ['title' => 'Подберите автомобиль', 'text' => 'Укажите марку, модель, год, бюджет, пробег, коробку и кузов — лента покажет подходящие объявления.'],
            ['title' => 'Проверьте карточку', 'text' => 'Изучите характеристики, пробег, VIN, фотографии и продавца: частное лицо или автосалон.'],
            ['title' => 'Свяжитесь с продавцом', 'text' => 'Напишите в кабинет или позвоните, задайте вопросы и договоритесь об осмотре.'],
            ['title' => 'Оформите сделку', 'text' => 'Осмотрите автомобиль, проверьте документы и оформите договор. Обмен и trade-in отмечены в карточке.'],
        ],
    ]),
    autoLandingSection('cifry', [
        'kind' => 'banner',
        'badge' => 'Что нового',
        'title' => 'Автомобильные поля уже в CMS',
        'lead_text' => 'Мы добавили структурированные характеристики в магазин и на доску объявлений — без отдельных плагинов.',
        'items' => [
            ['note' => '17', 'text' => 'полей автомобиля: марка, модель, год, пробег, двигатель, КПП, привод, кузов, VIN, обмен и другие'],
            ['note' => '8', 'text' => 'полей автозапчасти: OEM, состояние, применяемость, годы выпуска, гарантия и примечание'],
            ['note' => '5', 'text' => 'автомобилей в демо-каталоге — с пробегом и с разными типами продавцов'],
            ['note' => '2', 'text' => 'типа продавца: частное лицо и автосалон с отдельным фильтром'],
        ],
        'buttons' => [
            ['label' => 'Смотреть экраны', 'href' => '#ekrany', 'blank' => ''],
        ],
        'note' => 'Демо-данные создаются скриптом scripts/seed-auto-demo.php --write.',
    ]),
    autoLandingSection('ekrany', [
        'kind' => 'gallery',
        'badge' => 'Экраны',
        'title' => 'Как это выглядит',
        'lead_text' => 'Каталог автомобилей, карточка объявления, витрина запчастей и новые поля в админке.',
        'items' => [
            ['image' => $asset('screen-catalog.png'), 'title' => 'Каталог автомобилей', 'note' => 'карточки с годом, пробегом, коробкой, топливом и продавцом'],
            ['image' => $asset('screen-listing.png'), 'title' => 'Карточка автомобиля', 'note' => 'характеристики, VIN, обмен и контакты продавца'],
            ['image' => $asset('screen-shop.png'), 'title' => 'Автозапчасти в магазине', 'note' => 'OEM, состояние и применяемость в карточках товаров'],
            ['image' => $asset('screen-admin.png'), 'title' => 'Поля в админке', 'note' => 'блок «Для автозапчастей» в форме товара и поля автомобиля в объявлении'],
        ],
        'note' => 'Все экраны сняты на dev-стенде с демо-данными.',
    ]),
    autoLandingSection('faq', [
        'kind' => 'faq',
        'badge' => 'Вопросы',
        'title' => 'Частые вопросы',
        'lead_text' => 'Коротко о подборе автомобиля, запчастях и работе с объявлениями.',
        'items' => [
            ['title' => 'Как найти автомобиль по параметрам?', 'text' => 'Откройте раздел «Авто» и раскройте блок «Подбор автомобиля»: укажите марку, модель, год от и до, цену, максимальный пробег, коробку, топливо, кузов и тип продавца. Фильтры сохраняются в адресе страницы.'],
            ['title' => 'Какие поля есть в карточке автомобиля?', 'text' => 'Марка, модель, год выпуска, пробег, объём и мощность двигателя, топливо, коробка передач, привод, кузов, цвет, состояние (новый или с пробегом), число владельцев, VIN, возможность обмена, тип продавца и название автосалона.'],
            ['title' => 'Как продать автомобиль?', 'text' => 'Зарегистрируйтесь как продавец, откройте кабинет и создайте объявление. Заполните блок «Автомобиль», загрузите фотографии и отправьте объявление на проверку. После одобрения оно появится в каталоге.'],
            ['title' => 'Чем автосалон отличается от частного продавца?', 'text' => 'В объявлении выбирается тип продавца. Для автосалона указывается название, в карточке появляется метка «Автосалон», а в поиске работает фильтр «Продавец».'],
            ['title' => 'Как подобрать автозапчасть?', 'text' => 'В карточке товара указаны OEM-номер, состояние, марка и модель автомобиля, годы выпуска и примечание по применяемости. Поиск по магазину ищет по названию, артикулу, OEM и модели автомобиля.'],
            ['title' => 'Можно ли указать обмен или trade-in?', 'text' => 'Да, в форме объявления есть флажок «Возможен обмен или trade-in». Он выводится меткой в карточке автомобиля и в ленте.'],
        ],
    ]),
    autoLandingSection('dalshe', [
        'kind' => 'cta',
        'badge' => 'Поехали',
        'title' => 'Найдите свой следующий автомобиль',
        'lead_text' => 'Откройте каталог автомобилей, подберите запчасти или разместите объявление о продаже — всё уже работает на демо-данных.',
        'buttons' => [
            ['label' => 'Открыть объявления', 'href' => '/classifieds/c/avto', 'blank' => ''],
            ['label' => 'Каталог запчастей', 'href' => '/shop/c/zapchasti', 'blank' => ''],
        ],
    ]),
];

$page = findPage('auto');
$pageValues = [
    'title' => 'Авто — покупка и продажа автомобилей, автозапчасти и автосалоны',
    'slug' => 'auto',
    'description' => 'Автомобильная площадка: объявления о продаже авто, подбор запчастей по OEM и применяемости, предложения автосалонов.',
    'status' => PAGES_STATUS_PUBLISHED,
    'noindex' => '0',
    'layout' => 'landing',
];

if ($page === null) {
    $created = createPage($pageValues);

    if (($created['ok'] ?? false) !== true) {
        throw new RuntimeException('Страница /auto: ' . (string) ($created['error'] ?? ''));
    }

    $page = pageById((string) $created['id']);
} else {
    $updated = updatePage((string) $page['id'], $pageValues);

    if (($updated['ok'] ?? false) !== true) {
        throw new RuntimeException('Страница /auto: ' . (string) ($updated['error'] ?? ''));
    }
}

if ($page === null) {
    throw new RuntimeException('Страница /auto не найдена после сохранения.');
}

$pageId = (string) $page['id'];
$removed = 0;

foreach (pageSections($pageId) as $existing) {
    $deleted = sectionDelete((string) $existing['id']);

    if (($deleted['ok'] ?? false) !== true) {
        throw new RuntimeException('Не удалось убрать прежнюю секцию «' . (string) $existing['sec_key'] . '»');
    }

    $removed++;
}

foreach ($sections as $section) {
    $result = createSection($pageId, $section);

    if (($result['ok'] ?? false) !== true) {
        throw new RuntimeException('Блок «' . (string) $section['anchor'] . '»: ' . (string) ($result['error'] ?? ''));
    }
}

$savedSeo = pageSeoSave($pageId, [
    'seo_title' => 'Авто — купить или продать автомобиль, автозапчасти и автосалоны',
    'h1' => 'Авто, запчасти и автосалоны — на одной площадке',
    'seo_description' => 'Автомобильная площадка NovaCMS: объявления о продаже новых и подержанных автомобилей с подбором по параметрам, каталог автозапчастей с OEM и применяемостью, предложения автосалонов.',
    'canonical' => '/auto',
    'robots' => 'index, follow',
    'og_title' => 'Авто, запчасти и автосалоны — на одной площадке',
    'og_description' => 'Купите или продайте автомобиль, подберите запчасти по OEM и применяемости, выберите автосалон.',
    'og_image' => $asset('auto-hero.jpg'),
    'schema_mode' => 'auto',
]);

if (($savedSeo['ok'] ?? false) !== true) {
    throw new RuntimeException('SEO /auto: ' . (string) ($savedSeo['error'] ?? ''));
}

auditLog('page.auto_demo_seeded', 'page', $pageId, ['sections' => count($sections)], 'Авто-лендинг и демо-данные');

echo 'Готово: /auto — ' . count($sections) . ' блоков (убрано прежних: ' . $removed . ").\n";
echo 'Магазин: категорий ' . count($commerceCategoryIds) . ', товаров ' . count($products) . ".\n";
echo 'Доска: категорий 3, объявлений ' . count($listingSpecs) . ".\n";
