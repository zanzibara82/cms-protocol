<?php

declare(strict_types=1);

/** @var string $notice */
/** @var string $alertTitle */
/** @var string $alertReason */
/** @var string $tab */
/** @var list<array<string, mixed>> $headerRows */
/** @var list<array<string, mixed>> $footerRows */
/** @var bool $menuSticky */
/** @var list<string> $barElements */
/** @var string $siteLinksRaw */

// Меню шапки и подвала: две вкладки, в каждой карта своего слота со строками пунктов (правка
// полей) и inline-формами действий (формы нельзя вкладывать друг в друга, образец — секции
// конструктора). Внизу карты — форма добавления пункта со скрытым слотом. Класс min-h-[44px]
// стоит литералом в каждом атрибуте class (страж TapTargetTest читает классы значения атрибута).
// У строки шапки поля «колонка» нет: раздел — подпись только подвала.
$input = 'mt-1.5 w-full rounded-lg border border-ink/20 bg-white px-3 py-2 text-sm';
$tab = $tab === 'footer' ? 'footer' : 'header';

/** Пара «скрытое поле» формы действия. */
$field = static function (string $name, string $value): string {
    return '<input type="hidden" name="' . e($name) . '" value="' . e($value) . '">';
};

/** Ссылка вкладки: активная подсвечена, как вкладки админки. */
$tabLink = static function (string $href, string $label, bool $active): string {
    $class = $active
        ? 'inline-flex min-h-[44px] items-center rounded-lg bg-ink px-3 py-2 text-sm font-medium text-cream'
        : 'inline-flex min-h-[44px] items-center rounded-lg px-3 py-2 text-sm font-medium text-ink/70 hover:bg-ink/5';
    $aria = $active ? ' aria-current="page"' : '';

    return '<li><a class="' . $class . '" href="' . e($href) . '"' . $aria . '>' . e($label) . '</a></li>';
};

$tabsHtml = '<nav aria-label="Вкладки меню"><ul class="flex flex-wrap gap-2">'
    . $tabLink('/admin/menu?tab=header', 'Верхнее меню', $tab === 'header')
    . $tabLink('/admin/menu?tab=footer', 'Меню в футере', $tab === 'footer')
    . '</ul></nav>';

$barSlot = $tab === 'footer' ? 'footer' : 'header';
$elementRows = '';
foreach (SITE_BAR_ELEMENTS[$barSlot] as $elementId => $elementLabel) {
    $always = in_array($elementId, SITE_BAR_REQUIRED[$barSlot], true);
    $elementRows .= adminCheckbox(
        'element[' . $elementId . ']',
        $elementLabel . ($always ? ' — всегда' : ''),
        '1',
        $always || in_array($elementId, $barElements, true)
    );
}

$barForm = '<form class="mt-3 space-y-3 rounded-lg border border-ink/10 p-3" method="post" action="/admin/menu">' . csrfField()
    . '<input type="hidden" name="op" value="save-bar">'
    . '<input type="hidden" name="slot" value="' . e($barSlot) . '">'
    . '<h3 class="text-base font-semibold">Состав полосы</h3>'
    . '<p class="text-sm text-ink/70">Отметьте нужные элементы. Порядок — как в перечне; вход в шапке и копирайт в подвале сохраняются всегда.</p>'
    . '<div class="grid gap-2 sm:grid-cols-2">' . $elementRows . '</div>'
    . '<label class="block text-sm"><span class="block font-medium">Ссылки (языки и другие)</span>'
    . '<textarea class="min-h-[44px] ' . e($input) . '" name="site_links" rows="4" maxlength="2000">' . e($siteLinksRaw) . '</textarea>'
    . '<span class="mt-1.5 block text-ink/60">Одна строка на ссылку: «Подпись | адрес». Внутренний путь, https-адрес, почта или телефон.</span></label>'
    . '<button class="inline-flex min-h-[44px] items-center rounded-lg bg-ink px-3 py-1.5 text-sm text-cream hover:opacity-90" type="submit">Сохранить полосу</button>'
    . '</form>';

/** Кнопка-форма действия: свой op и свои скрытые поля, без вложенных форм. */
$actionForm = static function (string $op, array $hidden, string $label, string $classes) use ($field, $tab): string {
    $fields = '';
    foreach ($hidden as $name => $value) {
        $fields .= $field($name, (string) $value);
    }

    return '<form class="inline" method="post" action="/admin/menu">' . csrfField()
        . '<input type="hidden" name="op" value="' . e($op) . '">' . $field('tab', $tab) . $fields
        . '<button class="inline-flex min-h-[44px] items-center rounded-lg px-3 py-1.5 text-sm ' . e($classes) . '" type="submit">' . e($label) . '</button></form>';
};

/**
 * Строка пункта: форма правки полей (op=save-item, скрытый идентификатор) плюс карточки-действия.
 *
 * @param array<string, mixed> $row
 */
$itemCard = static function (array $row) use ($input, $field, $actionForm, $tab): string {
    $id = (string) $row['id'];
    $visible = (int) $row['visible'] === 1;
    $state = $visible ? '' : '<span class="text-sm text-ink/50">— скрыт</span>';

    $actions = $actionForm('move-item', ['item' => $id, 'dir' => 'up'], 'Выше', 'border border-ink/20 hover:bg-ink/5')
        . ' ' . $actionForm('move-item', ['item' => $id, 'dir' => 'down'], 'Ниже', 'border border-ink/20 hover:bg-ink/5')
        . ' ' . $actionForm('toggle-item', ['item' => $id], $visible ? 'Скрыть' : 'Показать', 'border border-ink/20 hover:bg-ink/5')
        . ' ' . $actionForm('delete-item', ['item' => $id], 'Удалить', 'text-bad hover:bg-bad/10');

    return '<section class="rounded-lg border border-ink/10 bg-white p-4">'
        . '<header class="flex flex-wrap items-baseline justify-between gap-2">'
        . '<h3 class="font-semibold">' . e((string) $row['label']) . $state . '</h3>'
        . '<div class="flex flex-wrap justify-end gap-2">' . $actions . '</div>'
        . '</header>'
        . '<form class="mt-3 space-y-3" method="post" action="/admin/menu">' . csrfField()
        . '<input type="hidden" name="op" value="save-item">' . $field('item', $id) . $field('tab', $tab)
        . '<div class="grid gap-3 sm:grid-cols-2">'
        . '<label class="block text-sm"><span class="block font-medium">Подпись</span>'
        . '<input class="min-h-[44px] ' . e($input) . '" type="text" name="label" value="' . e((string) $row['label']) . '"></label>'
        . '<label class="block text-sm"><span class="block font-medium">Адрес</span>'
        . '<input class="min-h-[44px] ' . e($input) . ' font-mono" type="text" name="href" value="' . e((string) $row['href']) . '">'
        . '<span class="mt-1.5 block text-ink/60">Якорь (#место), раздел сайта (/news), внешняя ссылка, почта или телефон.</span></label>'
        . '</div>'
        . adminCheckbox('blank', 'Открыть в новом окне', '1', (int) $row['blank'] === 1)
        . '<button class="inline-flex min-h-[44px] items-center rounded-lg bg-ink px-3 py-1.5 text-sm text-cream hover:opacity-90" type="submit">Сохранить пункт</button>'
        . '</form>'
        . '</section>';
};

/**
 * Форма добавления пункта: слот приходит скрытым полем карты. У подвала есть поле колонки,
 * у шапки оно не рисуется — нормализатор раздел шапки всё равно уходит молча.
 */
$addForm = static function (string $slot) use ($input, $field, $tab): string {
    $slotName = MENU_SLOT_NAMES[$slot] ?? $slot;
    $sectionField = $slot === 'FOOTER'
        ? '<label class="block text-sm"><span class="block font-medium">Колонка</span>'
            . '<input class="min-h-[44px] ' . e($input) . '" type="text" name="section" value="">'
            . '<span class="mt-1.5 block text-ink/60">Подпись колонки подвала; пусто — запасная «Ссылки».</span></label>'
        : '';

    return '<form class="mt-3 space-y-3 border-t border-ink/10 pt-3" method="post" action="/admin/menu">' . csrfField()
        . '<input type="hidden" name="op" value="create-item">' . $field('slot', $slot) . $field('tab', $tab)
        . '<div class="grid gap-3 sm:grid-cols-3">'
        . '<label class="block text-sm"><span class="block font-medium">Подпись</span>'
        . '<input class="min-h-[44px] ' . e($input) . '" type="text" name="label" required></label>'
        . '<label class="block text-sm"><span class="block font-medium">Адрес</span>'
        . '<input class="min-h-[44px] ' . e($input) . ' font-mono" type="text" name="href" required>'
        . '<span class="mt-1.5 block text-ink/60">Якорь (#место), раздел сайта (/news), внешняя ссылка, почта или телефон.</span></label>'
        . $sectionField
        . '</div>'
        . adminCheckbox('blank', 'Открыть в новом окне')
        . '<button class="inline-flex min-h-[44px] items-center rounded-lg bg-ink px-3 py-1.5 text-sm text-cream hover:opacity-90" type="submit">Добавить пункт</button>'
        . '<span class="text-sm text-ink/60">Новый пункт встанет в конец слота «' . e($slotName) . '».</span>'
        . '</form>';
};

$slot = $tab === 'footer' ? 'FOOTER' : 'HEADER';
$rows = $slot === 'FOOTER' ? $footerRows : $headerRows;
$hint = $slot === 'FOOTER'
    ? 'Пункты подвала группируются в колонки по подписи; пустая подпись — запасная «Ссылки».'
    : 'Пункты шапки печатаются по порядку. Включение раздела не добавляет ссылку само — пункт создаётся этой формой.';

$itemsHtml = '';
foreach ($rows as $row) {
    $itemsHtml .= $itemCard($row);
}

$empty = $rows === [] ? '<p class="text-sm text-ink/60">Пунктов ещё нет — добавьте первый формой ниже.</p>' : '';

$stickyForm = '';
if ($tab === 'header') {
    $stickyForm = '<form class="mt-3 space-y-2 rounded-lg border border-ink/10 p-3" method="post" action="/admin/menu">' . csrfField()
        . '<input type="hidden" name="op" value="save-sticky">'
        . '<h3 class="text-base font-semibold">Поведение полосы</h3>'
        . adminCheckbox('sticky', 'Липкое меню', '1', $menuSticky)
        . '<p class="text-sm text-ink/60">Включённая полоса остаётся на экране при прокрутке.</p>'
        . '<button class="inline-flex min-h-[44px] items-center rounded-lg bg-ink px-3 py-1.5 text-sm text-cream hover:opacity-90" type="submit">Сохранить поведение</button>'
        . '</form>';
}

$cardsHtml = '<section class="rounded-lg border border-ink/10 bg-white p-4">'
    . '<h2 class="font-semibold">' . e($slot === 'FOOTER' ? 'Меню в футере' : 'Верхнее меню') . '</h2>'
    . '<p class="mt-1.5 text-sm text-ink/70">' . e($hint) . '</p>'
    . $barForm
    . $stickyForm
    . $empty
    . $itemsHtml
    . $addForm($slot)
    . '</section>';

// Отказ: заголовок из словаря уведомлений, причина — из сессионного flash (admin/alert).
$alert = partial('admin/alert', ['title' => $alertTitle, 'reason' => $alertReason]);

/* @safe html */ echo adminShell('Меню', $alert . $tabsHtml . $cardsHtml, $notice);
