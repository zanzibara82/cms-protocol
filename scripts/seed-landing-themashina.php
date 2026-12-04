<?php

declare(strict_types=1);

// Тестовая страница-лендинг по образцу https://themashina.ru/ — для проверки конструктора на
// реальной « długой» структуре: первый экран, преимущества, условия, сервисы, аудитория, шаги,
// каталог, отзывы, вопросы и пресса. Картинки сохранены локально в public/assets/demo/themashina,
// потому что CSP запрещает чужие хосты.
//
// По умолчанию печатает план; --write создаёт или обновляет страницу /test-themashina.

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
$slug = 'test-themashina';
$asset = static fn (string $name): string => '/assets/demo/themashina/' . $name;
$app = 'https://themashina.onelink.me/AW64?pid=website';

/**
 * @param array<string, mixed> $values
 * @return array<string, mixed>
 */
function landingSection(string $anchor, array $values): array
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
        'width' => 'standard',
        'visible' => true,
    ], $values);
}

/**
 * @return list<array<string, mixed>>
 */
function landingSections(callable $asset, string $app): array
{
    return [
        landingSection('header', [
            'kind' => 'hero',
            'badge' => 'Скидка 5000 рублей на первый платеж по промокоду NEW5000',
            'title' => 'Новый автомобиль по подписке каждый год',
            'lead_text' => 'Берите автомобиль в аренду, оплачивайте помесячно и становитесь его владельцем по завершении срока.',
            'note' => 'Никаких залогов, комиссий и скрытых платежей.',
            'image' => $asset('iphone-hero-04.png'),
            'image_alt' => 'Экран выбора автомобиля в приложении',
            'buttons' => [
                ['label' => 'Скачать приложение', 'href' => $app, 'blank' => '1'],
                ['label' => 'Выбрать авто', 'href' => '#bestsellers', 'blank' => ''],
            ],
        ]),
        landingSection('promo', [
            'kind' => 'promo',
            'badge' => 'Скидка 5000 рублей',
            'title' => 'Промокод на первый платеж',
            'lead_text' => 'Введите код NEW5000 при оформлении подписки в приложении.',
            'note' => 'Предложение действует ограниченное время.',
            'image' => $asset('iphone-hero-04.png'),
            'image_alt' => 'Экран выбора автомобиля в приложении',
            'items' => [
                ['title' => 'NEW5000', 'text' => '2027-01-01T00:00', 'note' => 'Скидка 5000 рублей на первый платеж'],
            ],
            'buttons' => [['label' => 'Скачать приложение', 'href' => $app, 'blank' => '1']],
        ]),
        landingSection('site-nav', [
            'kind' => 'page_nav',
            'badge' => 'Навигация',
            'title' => 'Что в подписке',
            'lead_text' => 'Переходите к нужному разделу — полоса остаётся на экране при прокрутке.',
        ]),
        landingSection('subscription', [
            'kind' => 'cards',
            'badge' => 'Что в подписке',
            'title' => 'Полная страховка и забота об автомобиле',
            'lead_text' => 'Подписка включает всё, без чего трудно обойтись.',
            'items' => [
                ['image' => $asset('insurance-mini_1insurance-mini.png'), 'title' => 'Полная страховка', 'text' => 'Без франшизы и подводных камней.', 'note' => ''],
                ['image' => $asset('comfort-mini_1comfort-mini.png'), 'title' => 'Удобство каршеринга', 'text' => 'Без его недостатков.', 'note' => ''],
                ['image' => $asset('washing-mini_1washing-mini.png'), 'title' => 'Обслуживание', 'text' => 'Мойки, шиномонтаж, эвакуатор, помощь на дороге.', 'note' => ''],
            ],
        ]),
        landingSection('rent', [
            'kind' => 'band',
            'badge' => 'New',
            'title' => 'Аренда с выкупом',
            'lead_text' => 'Берите автомобиль в аренду, оплачивайте помесячно и становитесь его владельцем по завершении срока.',
            'note' => 'Подписка — это ваш личный автомобиль.',
            'image' => $asset('keys.png'),
            'image_alt' => 'Ключи от автомобиля',
            'buttons' => [['label' => 'Скачать приложение', 'href' => $app, 'blank' => '1']],
        ]),
        landingSection('personal', [
            'kind' => 'split',
            'badge' => 'Подписка — это',
            'title' => 'Ваш личный автомобиль, на котором ездите только вы',
            'lead_text' => 'Не вмешиваемся в ваш стиль управления и не ограничиваем географию.',
            'note' => 'Поддержка в чате 24/7, чтобы ни о чём не беспокоиться.',
            'image' => $asset('speed.png'),
            'image_alt' => 'Спидометр и машина',
            'items' => [
                ['title' => 'На комфортной скорости', 'text' => 'Не вмешиваемся в стиль управления, даже если вы превышаете.'],
                ['title' => 'По всей территории России', 'text' => 'Только предупредите!'],
                ['title' => 'Можно вписать до 5 человек', 'text' => 'Сможет ездить вся семья.'],
                ['title' => 'Или отказаться в любой момент', 'text' => 'Нет драконовских штрафов.'],
                ['title' => 'Поддержка в чате 24/7', 'text' => 'Чтобы ни о чём не беспокоиться.'],
            ],
            'buttons' => [['label' => 'Скачать приложение', 'href' => $app, 'blank' => '1']],
        ]),
        landingSection('insurance', [
            'kind' => 'band',
            'badge' => 'Страхование',
            'title' => 'КАСКО без франшизы и расширенное ОСАГО до 1 250 000 рублей',
            'lead_text' => 'Страховая покроет любые расходы, если с авто что-то случится по вашей вине, и до 1 250 000 рублей ущерба пострадавшей стороне.',
            'image' => $asset('casco.png'),
            'image_alt' => 'Застрахованная машина',
        ]),
        landingSection('services', [
            'kind' => 'cards',
            'badge' => 'Помимо автомобиля',
            'title' => 'Что входит в подписку',
            'lead_text' => 'Регулярное обслуживание и помощь на дороге уже включены.',
            'items' => [
                ['image' => $asset('tires.png'), 'title' => 'Сезонная смена резины', 'text' => 'Напомним и запишем на шиномонтаж в удобное время.', 'note' => 'для всех автомобилей'],
                ['image' => $asset('service.png'), 'title' => 'Регулярное ТО', 'text' => 'Сами запишем автомобиль или съездим вместо вас.', 'note' => 'для всех автомобилей'],
                ['image' => $asset('accident.png'), 'title' => 'Урегулирование ДТП', 'text' => 'Поможем вызвать ГИБДД, скорую и аварийного комиссара.', 'note' => 'бесплатно'],
                ['image' => $asset('sos.png'), 'title' => 'Помощь на дороге', 'text' => 'Прокололи колесо или сел аккумулятор — приедем и поможем.', 'note' => 'бесплатно'],
                ['image' => $asset('fuel.png'), 'title' => 'Доставка топлива в бак', 'text' => 'Если до заправки далеко.', 'note' => 'платите только за бензин'],
                ['image' => $asset('tow-truck.png'), 'title' => 'Эвакуатор', 'text' => 'Надеемся, не понадобится ни разу. Но если что — мы рядом.', 'note' => 'бесплатно'],
                ['image' => $asset('washing.png'), 'title' => 'Комплексная мойка', 'text' => 'Выбирайте удобную мойку на карте и приезжайте.', 'note' => '1 раз в месяц бесплатно'],
                ['image' => $asset('driver.png'), 'title' => 'Водитель-консьерж', 'text' => 'Привезти авто в аэропорт или отвезти на сервис.', 'note' => 'по запросу'],
                ['image' => $asset('additional.png'), 'title' => 'Подменное авто', 'text' => 'Если машине нужен серьезный ремонт — дадим другую.', 'note' => 'для всех автомобилей'],
            ],
        ]),
        landingSection('clients', [
            'kind' => 'cards',
            'badge' => 'Если узнали себя',
            'title' => 'Кому подойдет',
            'lead_text' => 'Причин взять авто по подписке — масса.',
            'items' => [
                ['image' => $asset('clients-1.png'), 'title' => 'Тем, кто ценит комфорт', 'text' => 'Гибкость, свобода от обязательств, скорость и сервис 24/7.', 'note' => ''],
                ['image' => $asset('clients-2.png'), 'title' => 'Когда нужна вторая машина', 'text' => 'Нужен второй автомобиль в семью, но не хочется переплачивать.', 'note' => ''],
                ['image' => $asset('clients-3.png'), 'title' => 'Или «рабочая лошадка»', 'text' => 'Утилитарная машина на каждый день.', 'note' => ''],
                ['image' => $asset('clients-4.png'), 'title' => 'Кто пользуется в сезон', 'text' => 'На дачу или путешествия.', 'note' => ''],
                ['image' => $asset('clients-5.png'), 'title' => 'Юридическим лицам', 'text' => 'Гибкая альтернатива лизингу.', 'note' => ''],
                ['image' => $asset('clients-6.png'), 'title' => 'Самозанятым', 'text' => 'Автомобиль необходим, но все деньги в обороте.', 'note' => ''],
                ['image' => $asset('clients-7.png'), 'title' => 'Кто еще не определился', 'text' => 'Хотят понять, имеет ли смысл вкладываться в свой автомобиль.', 'note' => ''],
                ['image' => $asset('clients-8.png'), 'title' => 'Каждому', 'text' => 'Просто скачайте приложение и начните пользоваться.', 'note' => ''],
            ],
        ]),
        landingSection('steps', [
            'kind' => 'steps',
            'badge' => 'Для получения своего авто',
            'title' => 'Пять простых шагов',
            'lead_text' => 'Все через приложение: никакого ожидания, звонков и документов по почте.',
            'items' => [
                ['image' => $asset('step1.png'), 'title' => 'Скачайте приложение', 'text' => 'Никакого ожидания и отправки документов по почте.'],
                ['image' => $asset('step2-v2.png'), 'title' => 'Выберите автомобиль', 'text' => 'Все машины уже в наличии. Доставим быстрее всех.'],
                ['image' => $asset('step3.png'), 'title' => 'Пройдите проверку', 'text' => 'Мгновенная проверка документов, в среднем 4 минуты.'],
                ['image' => $asset('step4.png'), 'title' => 'Оплатите первый месяц', 'text' => 'Только подписка, без залогов и комиссий.'],
                ['image' => $asset('step5-v2.png'), 'title' => 'Получите автомобиль', 'text' => 'Привезем в любую точку Москвы и в 50 км от МКАД.'],
            ],
        ]),
        landingSection('coverage', [
            'kind' => 'coverage_map',
            'badge' => 'По всей территории России',
            'title' => 'География подписки',
            'lead_text' => 'Только предупредите — и мы привезём автомобиль.',
            'image' => $asset('geo.png'),
            'image_alt' => 'Машина и карта России',
            'items' => [
                ['title' => 'Москва', 'text' => 'В любую точку города', 'note' => ''],
                ['title' => '50 км от МКАД', 'text' => 'Без дополнительных условий', 'note' => ''],
                ['title' => 'Регионы', 'text' => 'По предварительной заявке', 'note' => ''],
            ],
            'buttons' => [['label' => 'Скачать приложение', 'href' => $app, 'blank' => '1']],
        ]),
        landingSection('popular-news', [
            'kind' => 'popular_entries',
            'anchor' => '',
            'badge' => 'Живые данные',
            'title' => 'Что читают чаще всего',
            'lead_text' => 'Подборка строится из опубликованных материалов раздела «Новости».',
            'settings' => ['source' => 'news', 'limit' => '3'],
        ]),
        landingSection('bestsellers', [
            'kind' => 'cards_slider',
            'badge' => 'Лидеры в подписке',
            'title' => 'Наши клиенты выбирают чаще всего',
            'lead_text' => 'Больше автомобилей, цен и характеристик — в приложении.',
            'items' => [
                ['image' => $asset('best-1.png'), 'title' => 'Haval Jolion', 'text' => 'Универсальное решение. Бензин · Автомат · Полный привод.', 'href' => $app, 'note' => 'new'],
                ['image' => $asset('best-2.png'), 'title' => 'Geely Monjaro', 'text' => 'Надёжно и стильно. Бензин · Автомат · Полный привод.', 'href' => $app, 'note' => 'new'],
                ['image' => $asset('best-3.png'), 'title' => 'Jetour Dashing', 'text' => 'Доступные технологии. Бензин · Автомат · Передний привод.', 'href' => $app, 'note' => 'new'],
                ['image' => $asset('best-4.png'), 'title' => 'Li L7', 'text' => 'Новый люкс. Бензин · Автомат · Полный привод.', 'href' => $app, 'note' => 'new'],
                ['image' => $asset('best-6.png'), 'title' => 'Omoda C7', 'text' => 'Модно и технологично. Бензин · Автомат · Полный привод.', 'href' => $app, 'note' => 'new'],
            ],
        ]),
        landingSection('reviews', [
            'kind' => 'review',
            'badge' => 'Мы не покупаем отзывы',
            'title' => 'Честное мнение в магазинах приложений',
            'lead_text' => 'Смотрите оценки прямо в App Store и Google Play.',
            'items' => [
                ['image' => $asset('apple.png'), 'title' => 'App Store — 4.6', 'text' => 'Оценка пользователей приложения The Mashina.', 'note' => ''],
                ['image' => $asset('google-play.png'), 'title' => 'Google Play — 4.6', 'text' => 'Оценка пользователей приложения The Mashina.', 'note' => ''],
            ],
        ]),
        landingSection('faq', [
            'kind' => 'faq',
            'badge' => 'Если что-то осталось непонятным',
            'title' => 'Чаще всего нас спрашивают',
            'items' => [
                ['title' => 'Есть требования к возрасту и стажу?', 'text' => 'Да, не моложе 21 года и стаж вождения не менее двух лет.'],
                ['title' => 'Что если я хочу автомобиль, которого у вас нет?', 'text' => 'В приложении можно оформить предзаказ, а особенный автомобиль обсудить с нами.'],
                ['title' => 'Работаете ли вы с юридическими лицами?', 'text' => 'Да.'],
                ['title' => 'Сколько пробега включено в подписку?', 'text' => 'Максимальный пробег на год — 30 000 км, далее включится перепробег.'],
                ['title' => 'В чем выгода?', 'text' => 'В подписку входят страховка, ТО, мойка, помощь на дороге и поддержка 24/7.'],
                ['title' => 'Можно ли отказаться раньше срока?', 'text' => 'Да, за небольшой динамический платеж; чем дольше ездите, тем он дешевле.'],
                ['title' => 'Какие документы нужны?', 'text' => 'Паспорт, водительское удостоверение и лицо. Среднее время проверки — 4 минуты.'],
                ['title' => 'Как быстро можно получить автомобиль?', 'text' => 'В 70% случаев — за 2–3 рабочих дня.'],
                ['title' => 'Что не входит в ежемесячный платеж?', 'text' => 'Парковка и бензин.'],
                ['title' => 'Если оформил подписку на год, плачу сразу?', 'text' => 'Нет, вы платите каждый месяц и пользуетесь авто весь год.'],
            ],
        ]),
        landingSection('download', [
            'kind' => 'band',
            'badge' => 'Осталось попробовать',
            'title' => 'Выбирайте машину для себя и пользуйтесь',
            'lead_text' => 'Скачайте приложение и начните пользоваться уже сегодня.',
            'note' => 'Доступно в App Store, Google Play и RuStore.',
            'image' => $asset('iphone-download-v2.png'),
            'image_alt' => 'Телефон с приложением',
            'buttons' => [['label' => 'Скачать приложение', 'href' => $app, 'blank' => '1']],
        ]),
        landingSection('press', [
            'kind' => 'press_carousel',
            'badge' => 'Если хотите узнать больше',
            'title' => 'Про нас пишут',
            'lead_text' => 'Публикации в деловых и автомобильных изданиях — листайте карусель.',
            'items' => [
                ['image' => $asset('logo-vedomosti.png'), 'title' => 'Ведомости', 'text' => 'Подписочные сервисы развиваются бурно.', 'href' => 'https://www.vedomosti.ru/', 'note' => ''],
                ['image' => $asset('logo-kommersant.png'), 'title' => 'Коммерсантъ', 'text' => 'Гибкость и свобода от обязательств.', 'href' => 'https://www.kommersant.ru/', 'note' => ''],
                ['image' => $asset('logo-rbk.svg'), 'title' => 'РБК', 'text' => 'Без первого взноса и переплаты за страховку.', 'href' => 'https://www.rbc.ru/', 'note' => ''],
                ['image' => $asset('logo-vc_1logo-vc.png'), 'title' => 'vc.ru', 'text' => 'Покупная машина — потерянные деньги.', 'href' => 'https://vc.ru/', 'note' => ''],
                ['image' => $asset('logo-moskvich_1logo-moskvich.png'), 'title' => 'Москвич Mag', 'text' => 'Автомобиль привозят за пару дней.', 'href' => 'https://moskvichmag.ru/', 'note' => ''],
                ['image' => $asset('logo-kp.png'), 'title' => 'Комсомольская правда', 'text' => 'Избавление от лишних хлопот.', 'href' => 'https://www.kp.ru/', 'note' => ''],
            ],
        ]),
    ];
}

$sections = landingSections($asset, $app);

if (!$write) {
    echo 'План: /' . $slug . ' — блоков ' . count($sections) . "\n";
    foreach ($sections as $section) {
        echo '  ' . $section['anchor'] . ' — ' . $section['kind'] . ' — ' . $section['title'] . "\n";
    }
    echo "Добавьте --write, чтобы создать страницу.\n";
    exit(0);
}

$page = findPage($slug);

if ($page === null) {
    $created = createPage([
        'title' => 'Новый автомобиль по подписке — тест лендинга',
        'slug' => $slug,
        'description' => 'Тестовая копия структуры лендинга themashina.ru на конструкторе NovaCMS.',
        'status' => PAGES_STATUS_PUBLISHED,
        'noindex' => '1',
        'layout' => 'landing',
    ]);

    if (!$created['ok']) {
        fwrite(STDERR, 'Отказ: ' . $created['error'] . "\n");
        exit(1);
    }
    $page = pageById($created['id']);
} else {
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
    'seo_title' => 'Новый автомобиль по подписке каждый год',
    'h1' => 'Новый автомобиль по подписке каждый год',
    'seo_description' => 'Подписка на автомобиль: страховка, обслуживание и помощь на дороге включены.',
    'canonical' => '/' . $slug,
    'robots' => 'index, follow',
    'og_title' => 'Новый автомобиль по подписке каждый год',
    'og_description' => 'Скачайте приложение и выберите автомобиль.',
    'og_image' => $asset('iphone-hero-04.png'),
    'schema_mode' => 'auto',
]);

echo 'Готово: /' . $slug . ' — ' . $createdCount . " блоков.\n";
