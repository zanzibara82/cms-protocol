<?php

declare(strict_types=1);

// Тестовая страница о NovaCMS на теме «Лендинг»: возможности ядра, конструктор страниц и
// контента, темы и макеты, приложения, экраны админки и факты из README. Скриншоты скопированы
// из docs/screenshots в public/assets/cms, потому что CSP запрещает чужие хосты.
//
// По умолчанию печатает план; --write создаёт или обновляет страницу /test-novacms.

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

require_once __DIR__ . '/../core/bootstrap.php';

set_exception_handler(static function (Throwable $error): void {
    fwrite(STDERR, 'Отказ: ' . $error->getMessage() . "\n");
    exit(1);
});

$write = array_key_exists('write', getopt('', ['write']));
$slug = 'test-novacms';
$asset = static fn (string $name): string => '/assets/cms/' . $name;

/**
 * @param array<string, mixed> $values
 * @return array<string, mixed>
 */
function cmsLandingSection(string $anchor, array $values): array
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
 * @return list<array<string, mixed>>
 */
function cmsLandingSections(callable $asset): array
{
    return [
        cmsLandingSection('obzor', [
            'kind' => 'hero',
            'badge' => 'NovaCMS',
            'title' => 'Сайт, магазин и редакция — в одной CMS на PHP',
            'lead_text' => "Ядро отвечает за маршруты, доступ, шаблоны, установку и обновления. Разделы живут в приложениях и подключаются одним файлом манифеста, а страницы собираются из блоков в конструкторе.\n\nБез Composer-зависимостей: только PHP и MySQL. Разметка собирается из проверенных значений, сырой HTML в ответы не попадает.",
            'note' => '31 вид блоков · 5 встроенных разделов · 9 макетов · 2 темы в комплекте',
            'buttons' => [
                ['label' => 'Что умеет', 'href' => '#vozmozhnosti', 'blank' => ''],
                ['label' => 'Как начать', 'href' => '#start', 'blank' => ''],
            ],
        ]),
        cmsLandingSection('nav', [
            'kind' => 'page_nav',
        ]),
        cmsLandingSection('vozmozhnosti', [
            'kind' => 'band',
            'badge' => 'Возможности',
            'title' => 'Одна система для сайта, контента и редакции',
            'lead_text' => 'NovaCMS не прячет устройство за плагинами: ядро, приложения и конструктор лежат в проекте и обновляются вместе. Маршруты, роли, сессии, CSRF, шаблоны, установка и миграции уже внутри.',
            'note' => 'Выкладка — файлы плюс SQL-миграции; приложения ставятся и обновляются из админки.',
        ]),
        cmsLandingSection('bloki', [
            'kind' => 'cards',
            'badge' => 'Блоки',
            'title' => 'Страницы собираются из блоков, а не из HTML',
            'lead_text' => '31 вид блоков ядра плюс вклады приложений: от первого экрана и карточек до тарифов, галереи и формы заявки. У блока есть ширина, макет и место в структуре страницы.',
            'items' => [
                ['title' => 'Первый экран и полосы', 'text' => 'Заголовок, лид, кнопки, фон на всю ширину и тёмные баннеры.', 'note' => 'hero · band · banner'],
                ['title' => 'Карточки и шаги', 'text' => 'Сетки преимуществ, сценарии и пошаговые инструкции с картинками.', 'note' => 'cards · steps · chain'],
                ['title' => 'Текст и медиа', 'text' => 'Текст с картинкой, галерея, видео, цитаты и картинка с обтеканием.', 'note' => 'split · gallery · video'],
                ['title' => 'Цены и сравнения', 'text' => 'Тарифы, ведомости, вкладки и содержание длинной страницы.', 'note' => 'pricing · table · tabs'],
                ['title' => 'Вопросы и заявки', 'text' => 'FAQ с разметкой FAQPage, форма заявки, партнёры и призыв к действию.', 'note' => 'faq · lead · cta'],
                ['title' => 'Живые данные приложений', 'text' => 'Ленты новостей, карточки товаров, объявления и карта уровней курсов.', 'note' => 'apps'],
            ],
        ]),
        cmsLandingSection('constructor', [
            'kind' => 'split',
            'badge' => 'Конструктор',
            'title' => 'Свои типы записей — без правки ядра',
            'lead_text' => 'В конструкторе контента настраиваются поля, повторы, условия показа, таксономия и коллекции. Публичный раздел получает адреса /{type} и карточки /{type}/{entry}, а запись можно собирать из записей другого типа.',
            'items' => [
                ['title' => '10 типов полей', 'text' => 'Строка, текст, абзацы, число, флажок, список, картинка, ссылка, дата и связь с другими записями.'],
                ['title' => 'Повторы до 20 строк', 'text' => 'Редактор вводит несколько строк в одном поле, карточка печатает их списком.'],
                ['title' => 'Условия показа', 'text' => 'Поле появляется в форме только при нужном значении другого поля.'],
                ['title' => 'Таксономия и группы', 'text' => 'Словарь терминов с фильтром публичного списка и общие заголовки полей.'],
                ['title' => 'Глобальные наборы и коллекции', 'text' => 'Общие списки вариантов для полей выбора и запись, собирающая записи другого типа.'],
            ],
            'image' => $asset('admin.png'),
            'image_alt' => 'Сводка админки NovaCMS на dev-стенде',
            'buttons' => [
                ['label' => 'Войти в админку', 'href' => '/login', 'blank' => ''],
            ],
            'note' => 'Скриншот dev-стенда: сводка ядра в админке.',
        ]),
        cmsLandingSection('cifry', [
            'kind' => 'banner',
            'badge' => 'Цифры',
            'title' => 'Что уже в комплекте',
            'lead_text' => 'Короткие факты из текущей сборки — без обещаний того, чего в проекте ещё нет.',
            'items' => [
                ['note' => '5', 'text' => 'встроенных разделов: новости, магазин, доска, SEO и курсы'],
                ['note' => '31', 'text' => 'вид блоков ядра плюс вклады приложений'],
                ['note' => '9', 'text' => 'макетов страниц и четыре варианта ширины секции'],
                ['note' => '17', 'text' => 'готовых шаблонов в библиотеке и 16 категорий'],
            ],
            'buttons' => [
                ['label' => 'Смотреть экраны', 'href' => '#ekrany', 'blank' => ''],
            ],
            'note' => 'Цифры сверены с README и core/pages.php.',
        ]),
        cmsLandingSection('ekrany', [
            'kind' => 'gallery',
            'badge' => 'Экраны',
            'title' => 'Админка и публичные разделы',
            'lead_text' => 'Скриншоты dev-стенда с демо-данными: сводка, материалы, магазин, доска, SEO и витрина каталога.',
            'items' => [
                ['image' => $asset('admin.png'), 'title' => 'Сводка ядра', 'note' => 'сайт, приложения, версии и плашка PHP'],
                ['image' => $asset('admin-news.png'), 'title' => 'Новости', 'note' => 'материалы, фильтры и действия над записью'],
                ['image' => $asset('admin-commerce.png'), 'title' => 'Магазин', 'note' => 'товары, рубрики и заказы'],
                ['image' => $asset('admin-classifieds.png'), 'title' => 'Доска', 'note' => 'категории, проверка и жалобы'],
                ['image' => $asset('admin-seo-stats.png'), 'title' => 'SEO и статистика', 'note' => 'просмотры по дням, источники и цели'],
                ['image' => $asset('shop-catalog.png'), 'title' => 'Витрина магазина', 'note' => 'каталог с промо-ценами и остатками'],
            ],
            'note' => 'Снимки лежат в public/assets/cms/ и используются только на тестовой странице.',
        ]),
        cmsLandingSection('start', [
            'kind' => 'steps',
            'badge' => 'Старт',
            'title' => 'От установки до первой страницы',
            'lead_text' => 'Веб-установщик собирает параметры базы и создаёт администратора. Дальше — тема, блоки и приложения.',
            'items' => [
                ['title' => 'Установите', 'text' => 'Веб-установщик проверит окружение, запишет config.php с правами 600, создаст администратора и замок install.lock.'],
                ['title' => 'Выберите тему', 'text' => 'Встроенная тема, themes/school или themes/landing. Тема меняет оформление, а не только значение в базе.'],
                ['title' => 'Соберите страницу', 'text' => 'Блоки, ширина, макет, SEO и предпросмотр черновика по временной ссылке.'],
                ['title' => 'Подключите разделы', 'text' => 'Новости, магазин, доска, SEO и курсы устанавливаются и обновляются из админки.'],
            ],
        ]),
        cmsLandingSection('komplekt', [
            'kind' => 'table',
            'badge' => 'Комплект',
            'title' => 'Коротко о том, что внутри',
            'lead_text' => 'Сводка по ядру, конструктору, темам и приложениям.',
            'items' => [
                ['title' => 'Ядро', 'text' => 'Маршруты, роли администратора и редактора, сессии, CSRF, шаблоны, журнал, установка и обновления', 'note' => 'PHP + MySQL'],
                ['title' => 'Конструктор страниц', 'text' => '31 вид блоков ядра и вклады приложений; ширина standard, wide, full и custom', 'note' => 'до 40 секций'],
                ['title' => 'Темы и макеты', 'text' => 'Менеджер тем, установка из ZIP, скриншоты, 9 макетов и оформление палитры', 'note' => 'school · landing'],
                ['title' => 'Редакция', 'text' => 'История ревизий, автосохранение, блокировки, согласование, комментарии, задачи и планировщик', 'note' => 'RELEASE 2.2'],
                ['title' => 'Конструктор контента', 'text' => 'Свои типы записей, 10 типов полей, повторы, условия, таксономия и коллекции', 'note' => 'RELEASE 2.3'],
                ['title' => 'Приложения', 'text' => 'Новости, интернет-магазин, доска объявлений, SEO-аналитика и курсы с упражнениями', 'note' => '5 разделов'],
                ['title' => 'API и безопасность', 'text' => 'Публичное чтение и запись по ключам, защита от подбора, баны адресов и режим техобслуживания', 'note' => '/api/v1'],
            ],
            'note' => 'Полные списки — в README.md и каталоге docs/.',
        ]),
        cmsLandingSection('faq', [
            'kind' => 'faq',
            'badge' => 'Вопросы',
            'title' => 'Что чаще спрашивают',
            'lead_text' => 'Короткие ответы о зависимостях, блоках, темах, данных и безопасности.',
            'items' => [
                ['title' => 'Нужен ли Composer?', 'text' => 'Нет. Ядро и приложения не требуют Composer-зависимостей: выкладка — это файлы плюс SQL-миграции, а миграции применяются по журналу.'],
                ['title' => 'Можно ли добавить свой блок?', 'text' => 'Да. Вид можно добавить в ядро или приложением через фильтр pages_block_<kind>; тема может перекрыть шаблон секции своим файлом.'],
                ['title' => 'Чем тема отличается от макета?', 'text' => 'Тема меняет оформление сайта целиком, а макет задаёт обвязку конкретной страницы: шапку, подвал, сайдбар или лендинг без них.'],
                ['title' => 'Как перенести сайт с другого портала?', 'text' => 'Скрипт scripts/import-portal.php переносит аккаунты, курсы, меню, страницы и заявки. По умолчанию он только проверяет данные, запись — с флагом --write.'],
                ['title' => 'Есть ли API?', 'text' => 'Да, /api/v1/pages и /api/v1/types отдают опубликованные страницы и записи. Запись идёт по отзываемому ключу из /admin/api-keys.'],
                ['title' => 'Что с SEO и статистикой?', 'text' => 'Метаданные, канонический адрес, Open Graph, Schema.org, sitemap.xml, robots.txt и собственный счётчик посещений без cookie.'],
                ['title' => 'Как ограничить доступ к сайту?', 'text' => 'Роли администратора и редактора, защита от подбора пароля, баны адресов, журнал действий и режим техобслуживания со статусом 503.'],
                ['title' => 'Подходит ли для магазина и редакции?', 'text' => 'Да. В комплекте магазин с каталогом, корзиной, купонами и заказами, а также ревизии, согласование, комментарии, задачи и отложенная публикация.'],
            ],
        ]),
        cmsLandingSection('dalshe', [
            'kind' => 'cta',
            'badge' => 'Дальше',
            'title' => 'Посмотрите NovaCMS в деле',
            'lead_text' => 'Откройте страницу со всеми видами блоков или войдите в админку dev-стенда. Обе страницы доступны без установки чего-либо ещё.',
            'buttons' => [
                ['label' => 'Все виды блоков', 'href' => '/test-vse-bloki', 'blank' => ''],
                ['label' => 'Войти в админку', 'href' => '/login', 'blank' => ''],
            ],
        ]),
    ];
}

$sections = cmsLandingSections($asset);

if (!$write) {
    echo 'План: /' . $slug . ' — блоков ' . count($sections) . "\n";
    foreach ($sections as $section) {
        echo '  ' . $section['anchor'] . ' — ' . $section['kind'] . ' — ' . $section['title'] . "\n";
    }
    echo "Добавьте --write, чтобы создать страницу.\n";
    exit(0);
}

$pageValues = [
    'title' => 'NovaCMS — сайт, магазин и редакция в одной CMS на PHP',
    'slug' => $slug,
    'description' => 'Тестовая страница о NovaCMS на теме «Лендинг»: возможности, экраны и факты из README.',
    'status' => PAGES_STATUS_PUBLISHED,
    'noindex' => '1',
    'layout' => 'landing',
];

$page = findPage($slug);

if ($page === null) {
    $created = createPage($pageValues);

    if (!$created['ok']) {
        fwrite(STDERR, 'Отказ: ' . $created['error'] . "\n");
        exit(1);
    }

    $page = pageById($created['id']);
} else {
    $updated = updatePage((string) $page['id'], $pageValues);

    if (!$updated['ok']) {
        fwrite(STDERR, 'Отказ: ' . $updated['error'] . "\n");
        exit(1);
    }

    run('DELETE FROM ' . t('page_section') . ' WHERE page_id = ?', [(string) $page['id']]);
}

$pageId = (string) $page['id'];
$createdCount = 0;

foreach ($sections as $section) {
    $result = createSection($pageId, $section);

    if (($result['ok'] ?? false) !== true) {
        fwrite(STDERR, 'Отказ: блок «' . $section['anchor'] . '» — ' . (string) ($result['error'] ?? '') . "\n");
        exit(1);
    }

    $createdCount++;
}

pageSeoSave($pageId, [
    'seo_title' => 'NovaCMS — CMS на PHP без Composer: сайт, магазин и редакция',
    'h1' => 'Сайт, магазин и редакция — в одной CMS на PHP',
    'seo_description' => 'NovaCMS: ядро, приложения и конструктор страниц на PHP и MySQL. 31 вид блоков, 5 встроенных разделов, темы, макеты, SEO и API без Composer-зависимостей.',
    'canonical' => '/' . $slug,
    'robots' => 'noindex, nofollow',
    'og_title' => 'NovaCMS — сайт, магазин и редакция в одной CMS',
    'og_description' => 'Ядро, приложения и конструктор страниц на PHP и MySQL. Без Composer-зависимостей.',
    'og_image' => $asset('home.png'),
    'schema_mode' => 'auto',
]);

$activeTheme = (string) getOption('active_theme');

if ($activeTheme !== 'landing') {
    echo 'Внимание: активна тема «' . $activeTheme . '», а страница рассчитана на «landing».' . "\n";
}

echo 'Готово: /' . $slug . ' — ' . $createdCount . " блоков.\n";
