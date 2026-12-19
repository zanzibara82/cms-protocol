<?php

declare(strict_types=1);

// Договорные атрибуты раздела: статусы, границы адресов и сберегательные ключи сессии.
// Латиница в этих константах допустима: она ходит в базу и в логи, но в интерфейс их
// печатает только map-commerce-подписей (COMMERCE_STATUS_LABELS) русскими словами.

/** @var list<string> */
const COMMERCE_PRODUCT_STATUSES = ['DRAFT', 'PUBLISHED'];

/** @var array<string, string> */
const COMMERCE_PRODUCT_STATUS_LABELS = [
    'DRAFT' => 'Черновик',
    'PUBLISHED' => 'Публикуется',
];

/** @var list<string> */
const COMMERCE_ORDER_STATUSES = ['NEW', 'PAID', 'SHIPPED', 'DONE', 'CANCELLED'];

/** @var array<string, string> */
const COMMERCE_ORDER_STATUS_LABELS = [
    'NEW' => 'Новый',
    'PAID' => 'Оплачен',
    'SHIPPED' => 'Отправлен',
    'DONE' => 'Доставлен',
    'CANCELLED' => 'Отменён',
];

// Живой цикл заказа (M3): откуда — куда можно. Отмена только до отправки: после неё
// товар уже уехал к покупателю. Оплаченный и доставленный — конечные точки распечатанных
// печатей, из них больше нет перехода.
/** @var array<string, list<string>> */
const COMMERCE_ORDER_FLOW = [
    'NEW' => ['PAID', 'CANCELLED'],
    'PAID' => ['SHIPPED', 'CANCELLED'],
    'SHIPPED' => ['DONE'],
    'DONE' => [],
    'CANCELLED' => [],
];

// Адрес «c» служит странице рубрики, «cart» и «order» — служебные экраны витрины,
// а «admin» занят при Пути администратора. Товар с таким адресом не создаётся:
// приоритет у статических маршрутов, и молчаливый выкуп сегмента человеком закрыт.
/** @var list<string> */
const COMMERCE_RESERVED_SLUGS = ['c', 'cart', 'order', 'admin'];

const COMMERCE_SLUG_MIN = 2;
const COMMERCE_SLUG_MAX = 60;

// Копия слота сессии с собственным префиксом: раздел не тянет ключи чужих разделов.
/** @var list<string> */
const COMMERCE_SESSION_CART = 'commerce_cart';

// Хост заказов по номеру и e-mail: счётчик проваленных попыток и метка заморозки
// «до какого табло» в сессии. Строгий порог — прямо в константе: сессия клиента
// чистится сама по выходу, и не должен превратиться в вечную баня штрих.
const COMMERCE_SESSION_LOOKUP_FAILS = 'commerce_lookup_fails';
const COMMERCE_SESSION_LOOKUP_UNTIL = 'commerce_lookup_until';
const COMMERCE_LOOKUP_MAX_FAILS = 5;
const COMMERCE_LOOKUP_COOLDOWN_MIN = 10;

const COMMERCE_CART_MAX_QTY = 999;
const COMMERCE_CART_MAX_LINES = 50;

const COMMERCE_TITLE_MAX = 160;
const COMMERCE_LEAD_MAX = 300;
const COMMERCE_COVER_MAX = 300;
const COMMERCE_SKU_MAX = 64;

// Автозапчасти: необязательные поля товара. OEM и применяемость участвуют в поиске
// витрины, состояние NEW/USED печатается в карточке и передаётся в schema.org.
/** @var list<string> */
const COMMERCE_PART_CONDITIONS = ['NEW', 'USED'];

/** @var array<string, string> */
const COMMERCE_PART_CONDITION_LABELS = [
    'NEW' => 'Новый',
    'USED' => 'Б/у',
];

const COMMERCE_OEM_MAX = 80;
const COMMERCE_CAR_MAKE_MAX = 80;
const COMMERCE_CAR_MODEL_MAX = 80;
const COMMERCE_FITMENT_MAX = 255;
const COMMERCE_AUTO_YEAR_MIN = 1950;
const COMMERCE_AUTO_YEAR_MAX = 2100;
const COMMERCE_WARRANTY_MAX_MONTHS = 120;
const COMMERCE_PRICE_MAX = 999999.99;
const COMMERCE_QTY_MAX = 999;
const COMMERCE_NAME_MAX = 160;
const COMMERCE_EMAIL_MAX = 190;
const COMMERCE_PHONE_MAX = 32;
const COMMERCE_ADDRESS_MAX = 300;
const COMMERCE_ORDER_COMMENT_MAX = 500;
const COMMERCE_CURRENCY_DEFAULT = 'RUB';

/** @var list<string> */
const COMMERCE_CURRENCIES = ['RUB', 'USD', 'EUR'];

// Скидки (M4): купоны вводит покупатель, промо-правила работают сами. Оба вида несут
// одинаковый размер скидки — процент или фиксированную сумму в валюте заказа.
/** @var list<string> */
const COMMERCE_DISCOUNT_KINDS = ['PERCENT', 'FIXED'];

/** @var array<string, string> */
const COMMERCE_DISCOUNT_KIND_LABELS = [
    'PERCENT' => 'Процент',
    'FIXED' => 'Фиксированно',
];

const COMMERCE_COUPON_CODE_MAX = 40;

// Купон идёт из корзины к оформлению с сессией: код набирается на экране корзины,
// валидность и визиты купона экран показывает свежими данными базы, а не обещаниями.
const COMMERCE_SESSION_COUPON = 'commerce_coupon';

// Поставщики и прайс-листы (M5): обмен ценами идёт файлом CSV с точкой с запятой.
// Поставщик необязателен у варианта, но записан — прайс-лист может обновить только
// его строки. Границы файла грубо-щедрые: 5 МБ и 10000 строк покрывают лавку любого
// разумного ассортимента, а больше прайс-листа за один присест всё равно не свести.
const COMMERCE_PRICEBOOK_FILE_MAX_BYTES = 5 * 1024 * 1024;
const COMMERCE_PRICEBOOK_MAX_ROWS = 10000;
const COMMERCE_SUPPLIER_NOTE_MAX = 300;

// Webhooks и API (M6): вебхук — адрес с секретом, подпись события идёт в заголовке;
// API витрины отвечает JSON-ом только опубликованными товарами.
const COMMERCE_WEBHOOK_URL_MAX = 500;
const COMMERCE_WEBHOOK_SECRET_MIN = 20;
const COMMERCE_WEBHOOK_SECRET_MAX = 200;
const COMMERCE_WEBHOOK_TIMEOUT = 5;

// Закрытые диапазоны адресов для адреса вебхука. Запрос шлёт сам сервер, а адрес
// указывает администратор магазина — без этого списка приёмником становится панель
// хостинга на 127.0.0.1, база на localhost:3306 или служба метаданных облака на
// 169.254.169.254. Список шире «приватных диапазонов» PHP: FILTER_FLAG_NO_PRIV_RANGE
// пропускает, например, 100.64.0.0/10 (сеть операторов) и диапазоны документации.
/** @var list<string> */
const COMMERCE_WEBHOOK_DENIED_NETWORKS = [
    '0.0.0.0/8',
    '10.0.0.0/8',
    '100.64.0.0/10',
    '127.0.0.0/8',
    '169.254.0.0/16',
    '172.16.0.0/12',
    '192.0.0.0/24',
    '192.0.2.0/24',
    '192.168.0.0/16',
    '198.18.0.0/15',
    '198.51.100.0/24',
    '203.0.113.0/24',
    '224.0.0.0/4',
    '240.0.0.0/4',
    '::/128',
    '::1/128',
    'fc00::/7',
    'fe80::/10',
    '2001:db8::/32',
    'ff00::/8',
];
const COMMERCE_API_PAGE_SIZE = 20;
