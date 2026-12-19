<?php

declare(strict_types=1);

// Каркас админки — библиотека функций, а не шаблон: resolveTemplate() ищет файлы в apps/*/templates,
// theme/ и core/templates, а каталога admin/ в этой цепочке нет. Экраны админки лежат в
// core/templates/admin/ и вызывают adminShell(), поэтому вкладки и уведомление собраны в одном месте.
const ADMIN_CORE_TABS = [
    // Сводка и безопасность — вкладки раздела «Настройки», а не отдельные пункты списка.
    ['href' => '/admin/pages', 'label' => 'Страницы'],
    ['href' => '/admin/editorial', 'label' => 'Редакция'],
    ['href' => '/admin/content', 'label' => 'Контент'],
    ['href' => '/admin/notifications', 'label' => 'Уведомления'],
    ['href' => '/admin/media', 'label' => 'Медиатека'],
    ['href' => '/admin/trash', 'label' => 'Корзина'],
    ['href' => '/admin/search', 'label' => 'Поиск'],
    ['href' => '/admin/apps', 'label' => 'Приложения'],
    ['href' => '/admin/leads', 'label' => 'Заявки'],
    ['href' => '/admin/menu', 'label' => 'Меню'],
    ['href' => '/admin/audit', 'label' => 'Журнал'],
    ['href' => '/admin/settings', 'label' => 'Настройки'],
    ['href' => '/admin/api-keys', 'label' => 'API-ключи'],
    ['href' => '/admin/users', 'label' => 'Пользователи'],
    // Дизайн → Темы и Оформление: реестр тем и палитра активной темы. Вкладки стоят рядом,
    // потому что это один раздел оформления, и человек ищет их вместе.
    ['href' => '/admin/themes', 'label' => 'Темы'],
];

// Вкладки внутри раздела «Темы»: каталог тем, оформление, шаблоны и паттерны — один раздел.
const THEME_SECTION_TABS = [
    '/admin/themes' => 'Темы',
    '/admin/design' => 'Оформление',
    '/admin/templates' => 'Шаблоны',
    '/admin/patterns' => 'Паттерны',
];

// Конструктор страниц подключает один внешний скрипт: CSP запрещает инлайновый код, а кнопка
// сохранения должна работать без перезагрузки на каждое изменение.
const ADMIN_SECTIONS_HEAD = '<script src="/assets/js/admin-sections.js" defer></script>'
    . '<script src="/assets/js/admin-section-dnd.js" defer></script>';
// Сворачиваемые карточки форм и левое меню админки: состояние переживает перезагрузку.
const ADMIN_COLLAPSE_HEAD = '<script src="/assets/js/admin-collapse.js" defer></script>';
// Визуальный редактор больших текстовых полей (новости, контент, блоки страниц, магазин).
const ADMIN_TEXT_EDITOR_HEAD = '<script src="/assets/js/admin-text-editor.js" defer></script>';
// Template Studio: перетаскивание блоков в карточке сохранённого шаблона.
const ADMIN_STUDIO_HEAD = '<script src="/assets/js/admin-studio-dnd.js" defer></script>';
// Иконки генерации текста: запрос уходит на свой сервер, ключ модели в браузер не попадает.
const ADMIN_AI_HEAD = '<script src="/assets/js/admin-ai.js" defer></script>';
// Повторяемые поля записи: кнопка «Добавить строку» работает без инлайнового скрипта.
const ADMIN_CONTENT_REPEAT_HEAD = '<script src="/assets/js/admin-content-repeatable.js" defer></script>';
// Условная видимость полей: скрывает block по значению другого поля без инлайнового кода.
const ADMIN_CONTENT_CONDITIONS_HEAD = '<script src="/assets/js/admin-content-conditions.js" defer></script>';
// Журнал безопасности: окно фиксированной высоты прокручивается к последним записям.
const ADMIN_SECURITY_HEAD = '<script src="/assets/js/admin-security-log.js" defer></script>';
// Редакция: автосохранение полей страницы, локальный черновик, heartbeat блокировки и присутствия.
const ADMIN_EDITORIAL_HEAD = '<script src="/assets/js/admin-editorial.js" defer></script>';
// Поля файла: имя выбранного файла и модальный выбор «с компьютера или из медиатеки».
const FILE_PICKER_HEAD = '<script src="/assets/js/file-picker.js" defer></script>';
const FILE_FIELD_HEAD = '<script src="/assets/js/file-field.js" defer></script>' . FILE_PICKER_HEAD;

/** @return list<array{href: string, label: string}> */
function adminTabs(): array
{
    $tabs = ADMIN_CORE_TABS;

    foreach (appManifests() as $manifest) {
        if (!isAppActive((string) $manifest['id'])) {
            continue;
        }

        foreach ((array) ($manifest['adminNav'] ?? []) as $item) {
            if (!is_array($item)) {
                continue;
            }

            $href = (string) ($item['href'] ?? '');
            $label = (string) ($item['label'] ?? '');
            if ($href === '' || $label === '') {
                continue;
            }

            $tabs[] = ['href' => $href, 'label' => $label];
        }
    }

    // Фильтр admin_nav (спецификация §5.4): раздел добавляет вкладку, не правя ядро.
    // array_values нужен только после фильтра: раздел мог пересобрать массив с пропуском ключей,
    // а экрану обязана вернуться именно последовательность. $tabs — список всегда, повторный вызов
    // на нём PHPStan помечает как недействующий.
    $filtered = applyFilters('admin_nav', $tabs);

    return is_array($filtered) ? array_values($filtered) : $tabs;
}

function adminNotice(?string $text): string
{
    if ($text === null || $text === '') {
        return '';
    }

    return '<p class="mb-4 rounded-lg border border-good/30 bg-good/10 px-4 py-3 text-sm text-good" role="status">'
        . e($text) . '</p>';
}

// Превью картинки в админской форме: человек видит, что стоит в поле, ещё до сохранения.
// Пустой путь ничего не печатает — у новой записи превью появится после выбора файла.
function adminImagePreview(string $src, string $alt = ''): string
{
    $src = trim($src);

    if ($src === '') {
        return '';
    }

    $alt = trim($alt);

    // Обёртка сжимается по картинке: в широкой форме превью не растягивается во всю строку,
    // а остаётся слева под полем — как в карточке блока конструктора.
    return '<div class="mb-2 inline-flex max-w-full overflow-hidden rounded-lg border border-ink/10 bg-cream p-2" data-admin-image-preview>'
        . '<img class="max-h-40 w-auto max-w-full rounded object-contain" src="' . e($src) . '"'
        . ' alt="' . e($alt !== '' ? $alt : 'Текущая картинка') . '" loading="lazy">'
        . '</div>';
}

// Чекбокс админки: видимая рамка 22 px — вдвое меньше прежних 44 px. Зона нажатия остаётся
// 44 px у подписи: input скрыт классом sr-only (страж TapTargetTest пропускает скрытые поля),
// а палец попадает в label. Галочка рисуется SVG и проявляется через peer-checked.
function adminCheckbox(string $name, string $label, string $value = '1', bool $checked = false): string
{
    $box = 'flex h-[22px] w-[22px] shrink-0 items-center justify-center rounded border border-ink/20 '
        . 'bg-white text-transparent peer-checked:bg-ink peer-checked:text-cream '
        . 'peer-focus-visible:ring-2 peer-focus-visible:ring-accent';

    return '<label class="flex min-h-[44px] cursor-pointer items-center gap-2 text-sm">'
        . '<input class="peer sr-only" type="checkbox" name="' . e($name) . '" value="' . e($value) . '"'
        . ($checked ? ' checked' : '') . '>'
        . '<span class="' . e($box) . '" aria-hidden="true">'
        . '<svg width="14" height="14" viewBox="0 0 20 20" fill="none" aria-hidden="true">'
        . '<path d="M4 10.5 8 14.5 16 5.5" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"/>'
        . '</svg></span>'
        . '<span>' . e($label) . '</span>'
        . '</label>';
}

/** Вкладки раздела «Темы» на экранах каталога, оформления, шаблонов и паттернов. */
function themeSectionTabsHtml(string $current): string
{
    $paths = array_keys(THEME_SECTION_TABS);
    if (!in_array($current, $paths, true)) {
        return '';
    }

    $items = '';
    foreach (THEME_SECTION_TABS as $href => $label) {
        $active = $href === $current;
        $class = $active
            ? 'inline-flex min-h-[44px] items-center rounded-lg bg-ink px-3 py-2 text-sm font-medium text-cream'
            : 'inline-flex min-h-[44px] items-center rounded-lg px-3 py-2 text-sm font-medium text-ink/70 hover:bg-ink/5';
        $aria = $active ? ' aria-current="page"' : '';

        $items .= '<li><a class="' . $class . '" href="' . e($href) . '"' . $aria . '>' . e($label) . '</a></li>';
    }

    return '<nav class="mt-4" aria-label="Вкладки раздела тем"><ul class="flex flex-wrap gap-2">' . $items . '</ul></nav>';
}

function adminTabsHtml(string $current): string
{
    // Основные разделы идут в боковом столбце: ссылки и кнопка выхода несут зону нажатия 44 px.
    $items = '';
    foreach (adminTabs() as $tab) {
        $href = (string) $tab['href'];
        $active = $href === $current;
        $class = $active
            ? 'flex min-h-[44px] items-center rounded-lg bg-ink px-3 py-2 text-sm font-medium text-cream'
            : 'flex min-h-[44px] items-center rounded-lg px-3 py-2 text-sm font-medium text-ink/70 hover:bg-ink/5';
        $aria = $active ? ' aria-current="page"' : '';

        $items .= '<li><a class="' . $class . '" href="' . e($href) . '"' . $aria . '>'
            . e((string) $tab['label']) . '</a></li>';
    }

    return '<nav aria-label="Разделы админки"><ul class="flex flex-col gap-1">' . $items . '</ul></nav>';
}

/**
 * Компактная плашка профиля: имя вошедшего и кнопки «Сайт» и «Выйти из админки» на одной линии.
 * На узком экране строка кнопок переносится под имя целиком, но сами кнопки остаются в ряд.
 */
function adminProfileHtml(): string
{
    $user = function_exists('currentUser') ? currentUser() : null;
    $name = is_array($user) ? (string) ($user['name'] ?? $user['email'] ?? '') : '';
    $email = is_array($user) ? (string) ($user['email'] ?? '') : '';
    $avatar = function_exists('userAvatarHref') ? userAvatarHref($user) : '';
    $person = '<svg width="24" height="24" viewBox="0 0 24 24" fill="none" aria-hidden="true">'
        . '<circle cx="12" cy="9" r="3.5" stroke="currentColor" stroke-width="1.6"/>'
        . '<path d="M5 20c0-3.5 3.1-6 7-6s7 2.5 7 6" stroke="currentColor" stroke-width="1.6" stroke-linecap="round"/>'
        . '</svg>';
    $badge = '<span class="inline-flex h-12 w-12 shrink-0 items-center justify-center overflow-hidden rounded-full border border-ink/20 bg-cream text-ink/70">'
        . ($avatar !== ''
            ? '<img class="h-full w-full object-cover" src="' . e($avatar) . '" alt="Аватар" width="48" height="48">'
            : $person)
        . '</span>';

    // Аватар — ссылка на настройки пользователя: само поле загрузки живёт на отдельном экране.
    $profileLink = '<a class="inline-flex min-h-[44px] min-w-[44px] h-12 w-12 shrink-0 items-center justify-center overflow-hidden rounded-full border border-ink/20 hover:border-accent"'
        . ' href="/admin/profile" title="Изменить профиль" aria-label="Изменить профиль">'
        . $badge . '</a>';

    return '<div class="flex max-w-full flex-wrap items-center gap-x-3 gap-y-2 rounded-lg border border-ink/10 bg-white p-3 sm:flex-nowrap">'
        . '<div class="flex min-w-0 items-center gap-3">' . $profileLink
        . '<div class="min-w-0"><p class="text-sm font-medium break-words">' . e($name !== '' ? $name : 'Сотрудник') . '</p>'
        . ($email !== '' ? '<p class="mt-0.5 text-xs break-all text-ink/70">' . e($email) . '</p>' : '')
        . '</div></div>'
        . '<div class="flex flex-nowrap items-center gap-2 sm:ml-auto">'
        . '<a class="inline-flex min-h-[44px] shrink-0 items-center gap-2 whitespace-nowrap rounded-lg border border-ink/20 px-3 py-1.5 text-sm hover:bg-ink/5"'
        . ' href="/" target="_blank" rel="noopener noreferrer" title="Открыть сайт в новом окне" aria-label="Открыть сайт в новом окне">'
        . '<svg width="18" height="18" viewBox="0 0 24 24" fill="none" aria-hidden="true">'
        . '<circle cx="12" cy="12" r="9" stroke="currentColor" stroke-width="1.6"/>'
        . '<path d="M3 12h18M12 3c2.5 2.5 3.8 5.6 3.8 9S14.5 18.5 12 21c-2.5-2.5-3.8-5.6-3.8-9S9.5 5.5 12 3Z"'
        . ' stroke="currentColor" stroke-width="1.6" stroke-linecap="round"/></svg>Сайт</a>'
        . '<form class="shrink-0" method="post" action="/logout">' . csrfField()
        . '<button class="inline-flex min-h-[44px] items-center whitespace-nowrap rounded-lg border border-ink/20 px-3 py-1.5 text-sm hover:bg-ink/5" type="submit">Выйти из админки</button>'
        . '</form></div></div>';
}

/**
 * Сворачиваемая карточка админки в духе секций конструктора страниц: заголовок с подсказкой
 * остаётся в строке summary, тело раскрывается по клику. Состояние запоминает
 * admin-collapse.js по data-collapse-id и адресу экрана; без JavaScript карточка открыта.
 */
function adminCollapseBlock(string $id, string $title, string $body, string $hint = '', bool $open = true): string
{
    $collapseId = trim((string) preg_replace('/[^a-z0-9_-]+/i', '-', $id), '-');
    $hintHtml = $hint !== ''
        ? '<span class="mt-0.5 block text-sm font-normal text-ink/70">' . e($hint) . '</span>'
        : '';

    return '<details class="rounded-lg border border-ink/10 bg-white" data-collapse-id="' . e($collapseId) . '"' . ($open ? ' open' : '') . '>'
        . '<summary class="section-summary flex min-h-[44px] cursor-pointer items-center justify-between gap-3 px-4 py-3">'
        . '<span class="min-w-0"><span class="block font-semibold">' . e($title) . '</span>' . $hintHtml . '</span>'
        . '<svg class="section-chevron h-5 w-5 shrink-0 text-ink/70 transition-transform" viewBox="0 0 20 20" fill="none" aria-hidden="true">'
        . '<path d="m5 7.5 5 5 5-5" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/></svg>'
        . '</summary>'
        . '<div class="border-t border-ink/10 p-4">' . $body . '</div>'
        . '</details>';
}

// Админка печатается внутри каркаса темы, но без сайтовой шапки и подвала: render() снимает
// обвязку для вошедшего сотрудника, навигация живёт в левом столбце, профиль — справа вверху.
function adminShell(string $heading, string $content, ?string $notice = null): string
{
    $nav = adminTabsHtml(requestPath());
    // На узком экране меню разделов свёрнуто, чтобы содержимое страницы открывалось сразу,
    // а не уезжало на несколько экранов вниз под списком из двух десятков ссылок.
    $mobileNav = '<details class="rounded-lg border border-ink/10 bg-white lg:hidden">'
        . '<summary class="section-summary flex min-h-[44px] cursor-pointer items-center justify-between gap-3 px-4 py-3 text-sm font-medium">'
        . 'Разделы админки'
        . '<svg class="section-chevron h-5 w-5 shrink-0 text-ink/70 transition-transform" viewBox="0 0 20 20" fill="none" aria-hidden="true">'
        . '<path d="m5 7.5 5 5 5-5" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/></svg>'
        . '</summary>'
        . '<div class="border-t border-ink/10 p-2">' . $nav . '</div></details>';

    // Кнопка сворачивания меню рисуется только когда её обработает admin-collapse.js: без
    // скрипта она была бы мёртвой, а меню осталось бы открытым.
    $sidebarToggle = '<button class="admin-sidebar-toggle flex min-h-[44px] w-full items-center gap-2 rounded-lg border border-ink/20 bg-white px-3 py-2 text-sm font-medium text-ink/70 hover:bg-ink/5"'
        . ' type="button" hidden data-admin-sidebar-toggle aria-controls="admin-sections-nav" aria-expanded="true"'
        . ' aria-label="Свернуть меню" title="Свернуть меню">'
        . '<svg class="admin-sidebar-toggle-icon h-5 w-5 shrink-0 transition-transform" viewBox="0 0 24 24" fill="none" aria-hidden="true">'
        . '<path d="M14 7l-5 5 5 5" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/>'
        . '</svg>'
        . '<span class="admin-sidebar-label truncate" data-admin-sidebar-label>Свернуть меню</span>'
        . '</button>';

    return '<div class="flex w-full flex-col gap-6 px-2 py-6 sm:px-3 lg:flex-row">'
        . '<aside class="admin-sidebar w-full shrink-0 space-y-3 lg:w-56" data-admin-sidebar>'
        . $mobileNav
        . '<div class="hidden lg:block">' . $sidebarToggle
        . '<div class="admin-sidebar-nav mt-2" id="admin-sections-nav">' . $nav . '</div>'
        . '</div>'
        . '</aside>'
        . '<div class="min-w-0 flex-1 space-y-4">'
        . '<header class="flex flex-wrap items-start justify-between gap-3">'
        . '<h1 class="text-2xl font-bold">' . e($heading) . '</h1>'
        . '<div class="ml-auto max-w-full shrink-0">' . adminProfileHtml() . '</div></header>'
        . adminNotice($notice)
        . themeSectionTabsHtml(requestPath())
        . '<div class="space-y-4">' . $content . '</div>'
        . '</div></div>'
        . ADMIN_COLLAPSE_HEAD;
}
