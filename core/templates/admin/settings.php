<?php

declare(strict_types=1);

/** @var string $notice */
/** @var string $alertTitle */
/** @var string $alertReason */
/** @var array<string, string> $values */
/** @var string $tab */
/** @var array{model: string, base_url: string, has_key: bool, key_hint: string} $aiSettings */

// Настройки шапки и подвала: текст и логотип каждого места. Одна форма на оба блока — экран
// показывает их как одно целое, и сохраняются они одной транзакцией. Класс min-h-[44px] стоит
// литералом в каждом атрибуте class (страж TapTargetTest читает классы значения атрибута).
$input = 'mt-1.5 w-full rounded-lg border border-ink/20 bg-white px-3 py-2 text-sm';

/** Поле картинки: тот же партиал, что и в конструкторе страниц, — иконка внутри строки пути. */
$logoField = static function (
    string $key,
    string $fileKey,
    string $label,
    string $hint = 'Путь на сайте или файл: jpg, png, webp до 5 МБ. Пусто — логотипа нет.'
) use ($values): string {
    return partial('partials/file-picker', [
        'name' => $key,
        'fileKey' => $fileKey,
        'value' => (string) ($values[$key] ?? ''),
        'label' => e($label),
        'hint' => e($hint),
        'maxLength' => 200,
        'buttonTitle' => 'Выбрать картинку с компьютера',
        'layout' => 'side',
    ]);
};

/** Текстовое поле: обычная строка для шапки, многострочное — для подписи подвала. */
$textField = static function (string $key, string $label, string $hint, bool $multiline = false, string $aiPrompt = '') use ($input, $values): string {
    $value = (string) ($values[$key] ?? '');
    $max = (string) SITE_SETTINGS_FIELDS[$key]['max'];
    $control = $multiline
        ? '<textarea class="min-h-[44px] ' . e($input) . '" name="' . e($key) . '" maxlength="' . e($max) . '" rows="3">' . e($value) . '</textarea>'
        : '<input class="min-h-[44px] ' . e($input) . '" type="text" name="' . e($key) . '" maxlength="' . e($max) . '" value="' . e($value) . '">';

    if ($aiPrompt !== '') {
        $control = '<div class="flex items-start gap-2">' . $control
            . partial('partials/ai-button', ['field' => $key, 'prompt' => $aiPrompt]) . '</div>';
    }

    return '<label class="block text-sm"><span class="font-medium">' . e($label) . '</span>'
        . $control
        . '<span class="mt-1.5 block text-ink/70">' . e($hint) . '</span></label>';
};

$selectField = static function (string $key, string $label, string $hint, array $options) use ($input, $values): string {
    $value = (string) ($values[$key] ?? '');
    $control = '<select class="min-h-[44px] ' . e($input) . '" name="' . e($key) . '">';

    foreach ($options as $slug => $title) {
        $control .= '<option value="' . e((string) $slug) . '"' . ((string) $slug === $value ? ' selected' : '') . '>' . e((string) $title) . '</option>';
    }

    $control .= '</select>';

    return '<label class="block text-sm"><span class="font-medium">' . e($label) . '</span>'
        . $control
        . '<span class="mt-1.5 block text-ink/70">' . e($hint) . '</span></label>';
};

$header = '<section class="space-y-4 rounded-lg border border-ink/10 bg-white p-4">'
    . '<h2 class="font-semibold">Шапка сайта</h2>'
    . '<p class="text-sm text-ink/70">Логотип и название печатаются в верхней полосе каждой страницы.</p>'
    . $selectField('header_variant', 'Вид шапки', 'Минималистичная оставляет знак сайта и вход: пункты меню остаются в подвале.', headerVariantOptions())
    . $logoField('header_logo', 'header_logo_file', 'Логотип шапки')
    . $textField(
        'header_text',
        'Текст шапки',
        'Печатается рядом с логотипом. Пусто — только знак сайта.',
        false,
        'Придумайте короткую подпись сайта до 60 символов. Верните только подпись.'
    )
    . adminCheckbox('header_search', 'Поиск по материалам в шапке', '1', ($values['header_search'] ?? '') === '1')
    . adminCheckbox('header_cart', 'Ссылка на корзину в шапке', '1', ($values['header_cart'] ?? '') === '1')
    . '</section>';

$footer = '<section class="space-y-4 rounded-lg border border-ink/10 bg-white p-4">'
    . '<h2 class="font-semibold">Подвал сайта</h2>'
    . '<p class="text-sm text-ink/70">Логотип и подпись печатаются в нижней полосе каждой страницы.</p>'
    . $selectField('footer_variant', 'Вид подвала', 'Число колонок меню. Пустые колонки не печатаются.', footerVariantOptions())
    . $logoField('footer_logo', 'footer_logo_file', 'Логотип подвала')
    . $textField(
        'footer_text',
        'Текст подвала',
        'Подпись сайта под колонками меню.',
        true,
        'Напишите одно предложение-описание сайта для подвала, до 120 символов.'
    )
    . $textField(
        'footer_copyright',
        'Копирайт подвала',
        'Строка в самом низу подвала. Пусто — строки нет.',
        false,
        'Напишите короткую дружелюбную строку копирайта, до 80 символов.'
    )
    . '</section>';

// Значок вкладки браузера: свой файл или встроенный, если поле пустое.
$favicon = '<section class="space-y-4 rounded-lg border border-ink/10 bg-white p-4">'
    . '<h2 class="font-semibold">Значок сайта</h2>'
    . '<p class="text-sm text-ink/70">Картинка во вкладке браузера и в закладках. Пусто — встроенный значок.</p>'
    . $logoField(
        'favicon',
        'favicon_file',
        'Фавикон',
        'Путь на сайте или файл: jpg, png, webp до 5 МБ. Пусто — встроенный значок сайта.'
    )
    . '</section>';

// Языки переводят только служебные подписи полос: контент остаётся таким, как его написали
// редакторы. Сам переключатель появляется на сайте, когда элемент «Языки» отмечен на /admin/menu.
$languages = '<section class="space-y-4 rounded-lg border border-ink/10 bg-white p-4">'
    . '<h2 class="font-semibold">Языки сайта</h2>'
    . '<p class="text-sm text-ink/70">Список задаёт языки переключателя и язык служебных подписей — «К содержимому», «Вход», поиск. Тексты страниц не переводятся.</p>'
    . $textField('site_languages', 'Список языков', 'Одна строка на язык: «ru | Русский». Код — две строчные буквы, можно с областью: en_US. Пустой список возвращает русский и английский.', true)
    . '</section>';

// Индексирование: общий флажок закрывает сайт от поисковых роботов — meta robots и robots.txt.
$indexing = '<section class="space-y-4 rounded-lg border border-ink/10 bg-white p-4">'
    . '<h2 class="font-semibold">Индексирование сайта</h2>'
    . '<p class="text-sm text-ink/70">С включённым флажком все публичные страницы получают '
    . '<code>noindex, nofollow</code>, а robots.txt запрещает обход всего сайта. Карта сайта из него убирается.</p>'
    . adminCheckbox('site_noindex', 'Не индексировать сайт', '1', ($values['site_noindex'] ?? '') === '1')
    . '</section>';

// Регистрация посетителей: флажок включает иконку человека в шапке и форму на /register.
$registration = '<section class="space-y-4 rounded-lg border border-ink/10 bg-white p-4">'
    . '<h2 class="font-semibold">Регистрация посетителей</h2>'
    . '<p class="text-sm text-ink/70">Когда флажок включён, посетитель видит в шапке иконку человека '
    . 'и может завести аккаунт. Новый аккаунт получает право только входа на сайт — в админку он не попадает.</p>'
    . adminCheckbox('registration_enabled', 'Добавить регистрацию', '1', ($values['registration_enabled'] ?? '') === '1')
    . '</section>';

// Режим техобслуживания: флажок и текст заглушки в одной форме с шапкой и подвалом — включение
// режима это тоже настройка сайта, а не отдельное действие. Публичная часть при включённом
// флажке отдаёт заглушку (503, noindex, no-store), а вход и админка остаются открытыми: иначе
// режим нечем снять.
$maintenance = '<section class="space-y-4 rounded-lg border border-ink/10 bg-white p-4">'
    . '<h2 class="font-semibold">Техобслуживание</h2>'
    . '<p class="text-sm text-ink/70">Пока флажок включён, посетители видят заглушку, а вход и админка остаются открытыми — режим снимается здесь же.</p>'
    . adminCheckbox('maintenance_mode', 'Включить режим техобслуживания', '1', ($values['maintenance_mode'] ?? '') === '1')
    . $textField(
        'maintenance_text',
        'Текст заглушки',
        'Объяснение для посетителя. Пусто — запасной текст «Скоро вернёмся…».',
        true,
        'Напишите вежливое объяснение, что сайт временно недоступен и скоро вернётся, до 200 символов.'
    )
    . '</section>';

$siteForm = '<form class="space-y-4" method="post" action="/admin/settings" enctype="multipart/form-data">' . csrfField()
    . $header
    . $footer
    . $favicon
    . $languages
    . $indexing
    . $registration
    . $maintenance
    . '<button class="inline-flex min-h-[44px] items-center rounded-lg bg-ink px-4 py-2 text-sm font-medium text-cream hover:opacity-90" type="submit">Сохранить настройки</button>'
    . '</form>';

// Вкладка «ИИ»: отдельная форма, потому что ключ модели не должен ехать в общей форме сайта.
$aiForm = '<form class="space-y-4" method="post" action="/admin/settings">' . csrfField()
    . '<input type="hidden" name="op" value="save-ai">'
    . partial('admin/settings-ai', ['aiSettings' => $aiSettings])
    . '</form>';

$tabs = partial('admin/settings-tabs', ['active' => $tab]);

// Отказ: заголовок из словаря уведомлений, причина — из сессионного flash (admin/alert).
$alert = partial('admin/alert', ['title' => $alertTitle, 'reason' => $alertReason]);

$cacheForm = '<form class="mt-4" method="post" action="/admin/cache/clear">' . csrfField()
    . '<input type="hidden" name="back" value="/admin/settings">'
    . '<button class="inline-flex min-h-[44px] items-center rounded-lg border border-ink/20 px-3 py-1.5 text-sm hover:bg-ink/5" type="submit">Сбросить общий кеш</button>'
    . '<span class="mt-1.5 block text-ink/70">Обновляет пути шаблонов, настройки тем и опции — примените после правки файлов темы на сервере.</span>'
    . '</form>';

/* @safe html */ echo adminShell('Настройки', $alert . $tabs . ($tab === 'ai' ? $aiForm : $siteForm) . $cacheForm, $notice);
