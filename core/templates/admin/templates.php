<?php

declare(strict_types=1);

/** @var string $notice */
/** @var string $alertTitle */
/** @var string $alertReason */
/** @var list<array{key: string, name: string, category: string, categoryName: string, description: string, layout: string, sections: int}> $templates */
/** @var array<string, string> $categories */
/** @var string $category */
/** @var list<array{id: string, title: string, slug: string, sections: int}> $pages */
/** @var list<array{id: string, slug: string, title: string, description: string, layout: string, sections: int}> $studioTemplates */

// Библиотека готовых шаблонов: каталог и форма применения.
//
// Шаблон ставится на выбранную страницу: блоки берутся те же, что у конструктора, поэтому после
// применения человек попадает в обычный редактор и правит текст там же, где всегда.
//
// Замена содержимого — отдельный флажок. По умолчанию шаблон **добавляет** блоки: собранную
// страницу нельзя терять от одного нажатия. Флажок подписан тем, что произойдёт, и предупреждает,
// что прежние блоки уйдут в корзину — оттуда их можно вернуть.

$input = 'mt-1.5 w-full rounded-lg border border-ink/20 bg-white px-3 py-2 text-sm';

// Фильтр по категориям: ссылки, а не форма — состояние живёт в адресе, и ссылку можно сохранить.
$filterLinks = '<a class="inline-flex min-h-[44px] items-center rounded-full border px-3 text-sm '
    . ($category === '' ? 'border-ink bg-ink text-cream' : 'border-ink/20 hover:bg-ink/5') . '" href="/admin/templates">Все</a>';

foreach ($categories as $key => $label) {
    $active = $category === $key;
    $filterLinks .= '<a class="inline-flex min-h-[44px] items-center rounded-full border px-3 text-sm '
        . ($active ? 'border-ink bg-ink text-cream' : 'border-ink/20 hover:bg-ink/5')
        . '" href="/admin/templates?category=' . e(rawurlencode($key)) . '">' . e($label) . '</a>';
}

$cards = '';
foreach ($templates as $template) {
    $cards .= '<article class="flex flex-col rounded-lg border border-ink/10 bg-white p-4">'
        . '<p class="text-xs font-medium uppercase tracking-wide text-ink/70">' . e($template['categoryName']) . '</p>'
        . '<h2 class="mt-1 text-base font-semibold">' . e($template['name']) . '</h2>'
        . '<p class="mt-1 flex-1 text-sm text-ink/70">' . e($template['description']) . '</p>'
        . '<p class="mt-3 text-xs text-ink/70">Блоков: ' . e((string) $template['sections'])
        . ' · макет «' . e($template['layout']) . '» · ключ <code>' . e($template['key']) . '</code></p>'
        . '</article>';
}

if ($cards === '') {
    $cards = '<p class="rounded-lg border border-ink/10 bg-white p-4 text-sm text-ink/70">'
        . 'В этой категории шаблонов нет. Выберите другую или нажмите «Все».</p>';
}

$pageOptions = '';
foreach ($pages as $page) {
    $pageOptions .= '<option value="' . e($page['id']) . '">' . e($page['title']) . ' (/' . e($page['slug'])
        . ', блоков ' . e((string) $page['sections']) . ')</option>';
}

$templateOptions = '';
foreach ($templates as $template) {
    $templateOptions .= '<option value="' . e($template['key']) . '">' . e($template['name']) . '</option>';
}

$applyBlock = '';
if ($pageOptions !== '' && $templateOptions !== '') {
    $applyBlock = '<form class="space-y-3 rounded-lg border border-ink/10 bg-white p-4" method="post" action="/admin/templates">'
        . csrfField()
        . '<input type="hidden" name="op" value="apply">'
        . '<h2 class="text-base font-semibold">Применить шаблон</h2>'
        . '<p class="text-sm text-ink/70">Шаблон ставится на выбранную страницу. Блоки добавляются к существующим, '
        . 'а после применения страница открывается в обычном редакторе.</p>'
        . '<label class="block text-sm" for="template-page"><span class="block font-medium">Страница</span>'
        . '<select class="min-h-[44px] ' . e($input) . '" id="template-page" name="page" required>'
        . $pageOptions . '</select></label>'
        . '<label class="block text-sm" for="template-key"><span class="block font-medium">Шаблон</span>'
        . '<select class="min-h-[44px] ' . e($input) . '" id="template-key" name="template" required>'
        . $templateOptions . '</select></label>'
        . '<label class="flex items-center gap-2 text-sm" for="template-replace">'
        . '<input class="min-h-[44px] h-5 w-5 shrink-0" type="checkbox" id="template-replace" name="replace" value="1">'
        . '<span>Заменить содержимое страницы. Прежние блоки уйдут в корзину — оттуда их можно вернуть.</span></label>'
        . '<button class="inline-flex min-h-[44px] items-center rounded-lg bg-ink px-4 text-sm font-medium text-cream hover:opacity-90" type="submit">Применить шаблон</button>'
        . '</form>';
}

$noteBlock = '<section class="rounded-lg border border-ink/10 bg-white p-4">'
    . '<h2 class="text-base font-semibold">Как это работает</h2>'
    . '<ul class="mt-2 space-y-1 text-sm text-ink/70">'
    . '<li>· Шаблон — набор блоков конструктора: тот же вид, что при ручной сборке, поэтому текст правится в редакторе страницы.</li>'
    . '<li>· Блоки добавляются к существующим. Замена — отдельный флажок и только с подтверждением.</li>'
    . '<li>· Заменённые блоки попадают в корзину: их можно восстановить.</li>'
    . '<li>· Предел — ' . e((string) PAGES_SECTIONS_LIMIT) . ' блоков на страницу; превышение отклоняется до вставки.</li>'
    . '</ul></section>';

$filterBlock = '<nav class="flex flex-wrap gap-2" aria-label="Категории шаблонов">' . $filterLinks . '</nav>';

// Template Studio: свои шаблоны из блоков существующих страниц. Визуальная карточка показывает
// последовательность блоков и ширину каждого — человек видит структуру до применения.
$studioPageOptions = '';
foreach ($pages as $page) {
    $studioPageOptions .= '<option value="' . e($page['id']) . '">' . e($page['title']) . ' (/' . e($page['slug']) . ')</option>';
}
$studioTemplateOptions = '';
$studioDeleteForms = '';
foreach ($studioTemplates as $studio) {
    $studioTemplateOptions .= '<option value="' . e($studio['id']) . '">' . e($studio['title']) . '</option>';
    $studioDeleteForms .= '<form class="inline" method="post" action="/admin/templates">' . csrfField()
        . '<input type="hidden" name="op" value="studio-delete">'
        . '<input type="hidden" name="studio_id" value="' . e($studio['id']) . '">'
        . '<button class="inline-flex min-h-[44px] items-center rounded-lg border border-bad/30 px-3 py-1.5 text-sm text-bad hover:bg-bad/10" type="submit">Удалить «' . e($studio['title']) . '»</button>'
        . '</form>';
}

$studioLayoutOptions = '';
foreach (PAGE_LAYOUTS as $layout) {
    $studioLayoutOptions .= '<option value="' . e($layout) . '">' . e(PAGE_LAYOUT_NAMES[$layout]) . '</option>';
}

// Палитра блоков для сборки макета мышью. Те же виды лежат в селектах формы:
// перетаскивание — быстрый путь, форма под карточкой — запасной способ без JavaScript.
$studioKindOptions = '';
$studioPalette = '';
foreach (pagesKindOptions() as $option) {
    $kind = (string) $option['kind'];
    $name = (string) $option['name'];
    $studioKindOptions .= '<option value="' . e($kind) . '">' . e($name) . '</option>';
    $studioPalette .= '<button class="inline-flex min-h-[44px] cursor-grab items-center rounded-lg border border-ink/20 bg-white px-2 py-1 text-xs hover:bg-ink/5"'
        . ' type="button" draggable="true" data-studio-kind="' . e($kind) . '"'
        . ' aria-label="Перетащить блок «' . e($name) . '» в макет">' . e($name) . '</button>';
}
$studioPaletteBlock = '<div class="rounded-lg border border-accent/30 bg-accent/10 p-3">'
    . '<h3 class="text-sm font-semibold">Палитра блоков: ' . e((string) count(pagesKindOptions())) . '</h3>'
    . '<p class="mt-1 text-sm text-ink/70">Перетащите блок на карточку макета — он встанет перед тем блоком, '
    . 'на который вы его бросили. Без перетаскивания пользуйтесь формой «Добавить блок» под карточкой.</p>'
    . '<div class="mt-2 flex flex-wrap gap-1.5">' . $studioPalette . '</div></div>';

// Перенос шаблона файлом: выгрузка отдаёт JSON, ввоз создаёт новый шаблон. Форма ввоза —
// multipart, потому что файл читает сервер; кнопка выгрузки обычная форма без файла.
$studioExportForms = '';
foreach ($studioTemplates as $studio) {
    $studioExportForms .= '<form class="inline" method="post" action="/admin/templates">' . csrfField()
        . '<input type="hidden" name="op" value="studio-export">'
        . '<input type="hidden" name="studio_id" value="' . e($studio['id']) . '">'
        . '<button class="inline-flex min-h-[44px] items-center rounded-lg border border-ink/20 px-3 py-1.5 text-sm hover:bg-ink/5" type="submit">Выгрузить «' . e($studio['title']) . '»</button>'
        . '</form>';
}

$studioImportForm = '<form class="space-y-3 rounded-lg border border-ink/10 p-3" method="post" action="/admin/templates" enctype="multipart/form-data">' . csrfField()
    . '<input type="hidden" name="op" value="studio-import">'
    . '<h3 class="text-base font-semibold">Ввезти шаблон из файла</h3>'
    . '<p class="text-sm text-ink/70">Файл, выгруженный с другого сайта. Ввоз создаёт новый шаблон — существующие не перезаписываются.</p>'
    . partial('partials/file-picker', [
        'name' => 'template_file',
        'label' => 'Файл шаблона',
        'value' => '',
        'accept' => '.json,application/json',
        'hint' => 'JSON до 256 КБ.',
    ])
    . '<button class="inline-flex min-h-[44px] items-center rounded-lg bg-ink px-4 text-sm font-medium text-cream hover:opacity-90" type="submit">Ввезти шаблон</button>'
    . '</form>';

$studioSaveForm = '';
if ($studioPageOptions !== '') {
    $studioSaveForm = '<form class="space-y-3 rounded-lg border border-ink/10 p-3" method="post" action="/admin/templates">' . csrfField()
        . '<input type="hidden" name="op" value="studio-save">'
        . '<h3 class="text-base font-semibold">Сохранить страницу как шаблон</h3>'
        . '<label class="block text-sm"><span class="block font-medium">Страница-источник</span>'
        . '<select class="min-h-[44px] ' . e($input) . '" name="source_page" required>' . $studioPageOptions . '</select></label>'
        . '<label class="block text-sm"><span class="block font-medium">Название</span>'
        . '<input class="min-h-[44px] ' . e($input) . '" type="text" name="studio_title" required maxlength="190"></label>'
        . '<label class="block text-sm"><span class="block font-medium">Адрес шаблона</span>'
        . '<input class="min-h-[44px] ' . e($input) . '" type="text" name="studio_slug" maxlength="80">'
        . '<span class="mt-1.5 block text-ink/70">Пусто — собрать из названия.</span></label>'
        . '<label class="block text-sm"><span class="block font-medium">Описание</span>'
        . '<textarea class="min-h-[44px] ' . e($input) . '" name="studio_description" rows="2" maxlength="500"></textarea></label>'
        . '<label class="block text-sm"><span class="block font-medium">Макет источника (справочно)</span>'
        . '<select class="min-h-[44px] ' . e($input) . '" name="studio_layout">' . $studioLayoutOptions . '</select>'
        . '<span class="mt-1.5 block text-ink/70">Применение меняет только блоки; макет страницы настраивается в редакторе.</span></label>'
        . '<button class="inline-flex min-h-[44px] items-center rounded-lg bg-ink px-4 text-sm font-medium text-cream hover:opacity-90" type="submit">Сохранить шаблон</button>'
        . '</form>';
}

// Сборка с нуля: не требует страницы-источника. Первый блок задаёт палитра, остальные
// добавляются в карточке — получившийся набор применяется тем же обработчиком studio-apply.
$studioCreateForm = '<form class="space-y-3 rounded-lg border border-ink/10 p-3" method="post" action="/admin/templates">' . csrfField()
    . '<input type="hidden" name="op" value="studio-create">'
    . '<h3 class="text-base font-semibold">Собрать макет с нуля</h3>'
    . '<p class="text-sm text-ink/70">Начните с одного блока из палитры, затем добавляйте остальные прямо в карточке макета.</p>'
    . '<label class="block text-sm"><span class="block font-medium">Первый блок</span>'
    . '<select class="min-h-[44px] ' . e($input) . '" name="studio_kind" required>' . $studioKindOptions . '</select></label>'
    . '<label class="block text-sm"><span class="block font-medium">Название</span>'
    . '<input class="min-h-[44px] ' . e($input) . '" type="text" name="studio_title" required maxlength="190"></label>'
    . '<label class="block text-sm"><span class="block font-medium">Адрес макета</span>'
    . '<input class="min-h-[44px] ' . e($input) . '" type="text" name="studio_slug" maxlength="80">'
    . '<span class="mt-1.5 block text-ink/70">Пусто — собрать из названия.</span></label>'
    . '<label class="block text-sm"><span class="block font-medium">Описание</span>'
    . '<textarea class="min-h-[44px] ' . e($input) . '" name="studio_description" rows="2" maxlength="500"></textarea></label>'
    . '<label class="block text-sm"><span class="block font-medium">Макет страницы</span>'
    . '<select class="min-h-[44px] ' . e($input) . '" name="studio_layout">' . $studioLayoutOptions . '</select></label>'
    . '<button class="inline-flex min-h-[44px] items-center rounded-lg bg-ink px-4 text-sm font-medium text-cream hover:opacity-90" type="submit">Собрать макет</button>'
    . '</form>';

$studioApplyForm = '';
if ($studioPageOptions !== '' && $studioTemplateOptions !== '') {
    $studioApplyForm = '<form class="space-y-3 rounded-lg border border-ink/10 p-3" method="post" action="/admin/templates">' . csrfField()
        . '<input type="hidden" name="op" value="studio-apply">'
        . '<h3 class="text-base font-semibold">Применить шаблон Studio</h3>'
        . '<label class="block text-sm"><span class="block font-medium">Страница</span>'
        . '<select class="min-h-[44px] ' . e($input) . '" name="page" required>' . $studioPageOptions . '</select></label>'
        . '<label class="block text-sm"><span class="block font-medium">Шаблон</span>'
        . '<select class="min-h-[44px] ' . e($input) . '" name="studio_template" required>' . $studioTemplateOptions . '</select></label>'
        . '<label class="flex items-center gap-2 text-sm"><input class="min-h-[44px] h-5 w-5 shrink-0" type="checkbox" name="replace" value="1">'
        . '<span>Заменить содержимое страницы. Прежние блоки уйдут в корзину.</span></label>'
        . '<button class="inline-flex min-h-[44px] items-center rounded-lg bg-ink px-4 text-sm font-medium text-cream hover:opacity-90" type="submit">Применить шаблон</button>'
        . '</form>';
}

// Кнопки «Выше/Ниже» — запасной способ без JavaScript; перетаскивание шлёт ту же операцию
// с двумя позициями. Формы стоят внутри карточки, но не вложены друг в друга.
$studioMoveForm = static function (string $id, int $from, int $to, string $label): string {
    return '<form class="inline" method="post" action="/admin/templates">' . csrfField()
        . '<input type="hidden" name="op" value="studio-move">'
        . '<input type="hidden" name="studio_id" value="' . e($id) . '">'
        . '<input type="hidden" name="from" value="' . e((string) $from) . '">'
        . '<input type="hidden" name="to" value="' . e((string) $to) . '">'
        . '<button class="inline-flex min-h-[44px] items-center rounded-lg border border-ink/20 px-2 text-xs hover:bg-ink/5" type="submit">' . e($label) . '</button>'
        . '</form>';
};

// Добавление и удаление блоков доступны без JavaScript: перетаскивание шлёт те же операции.
$studioAddForm = static function (string $id) use ($input, $studioKindOptions): string {
    return '<form class="mt-3 flex flex-wrap items-end gap-2" method="post" action="/admin/templates">' . csrfField()
        . '<input type="hidden" name="op" value="studio-add">'
        . '<input type="hidden" name="studio_id" value="' . e($id) . '">'
        . '<label class="block text-sm"><span class="block font-medium">Добавить блок</span>'
        . '<select class="min-h-[44px] ' . e($input) . '" name="kind">' . $studioKindOptions . '</select></label>'
        . '<button class="inline-flex min-h-[44px] items-center rounded-lg bg-ink px-3 text-sm font-medium text-cream hover:opacity-90" type="submit">Добавить блок</button>'
        . '</form>';
};
$studioRemoveForm = static function (string $id, int $index): string {
    return '<form class="inline" method="post" action="/admin/templates">' . csrfField()
        . '<input type="hidden" name="op" value="studio-remove">'
        . '<input type="hidden" name="studio_id" value="' . e($id) . '">'
        . '<input type="hidden" name="index" value="' . e((string) $index) . '">'
        . '<button class="inline-flex min-h-[44px] items-center rounded-lg border border-bad/30 px-2 text-xs text-bad hover:bg-bad/10" type="submit">Убрать</button>'
        . '</form>';
};

// Поля блока правятся в свёрнутой форме: строка карточки остаётся короткой, а макет можно
// довести до нужного вида до применения, не заходя в редактор страницы.
$studioEditForm = static function (string $id, int $index, array $section) use ($input): string {
    $width = sectionWidthOf($section['width'] ?? null);
    $widthOptions = '';
    foreach (PAGE_WIDTHS as $option) {
        $widthOptions .= '<option value="' . e($option) . '"' . ($option === $width ? ' selected' : '')
            . '>' . e(PAGE_WIDTH_NAMES[$option]) . '</option>';
    }

    return '<details class="mt-2">'
        . '<summary class="inline-flex min-h-[44px] cursor-pointer items-center text-xs font-medium text-ink/70">Править поля блока</summary>'
        . '<form class="mt-2 grid gap-2 sm:grid-cols-2" method="post" action="/admin/templates">' . csrfField()
        . '<input type="hidden" name="op" value="studio-edit">'
        . '<input type="hidden" name="studio_id" value="' . e($id) . '">'
        . '<input type="hidden" name="index" value="' . e((string) $index) . '">'
        . '<label class="block text-sm"><span class="block font-medium">Заголовок</span>'
        . '<input class="min-h-[44px] ' . e($input) . '" type="text" name="title" maxlength="160" value="' . e((string) ($section['title'] ?? '')) . '"></label>'
        . '<label class="block text-sm"><span class="block font-medium">Подзаголовок</span>'
        . '<input class="min-h-[44px] ' . e($input) . '" type="text" name="badge" maxlength="80" value="' . e((string) ($section['badge'] ?? '')) . '"></label>'
        . '<label class="block text-sm sm:col-span-2"><span class="block font-medium">Текст</span>'
        . '<textarea class="min-h-[44px] ' . e($input) . '" name="lead_text" rows="2" maxlength="1000" data-text-editor="html">' . e((string) ($section['lead_text'] ?? '')) . '</textarea></label>'
        . '<label class="block text-sm"><span class="block font-medium">Подпись</span>'
        . '<input class="min-h-[44px] ' . e($input) . '" type="text" name="note" maxlength="200" value="' . e((string) ($section['note'] ?? '')) . '"></label>'
        . '<label class="block text-sm"><span class="block font-medium">Картинка</span>'
        . '<input class="min-h-[44px] ' . e($input) . '" type="text" name="image" maxlength="200" value="' . e((string) ($section['image'] ?? '')) . '"></label>'
        . '<label class="block text-sm"><span class="block font-medium">Подпись картинки</span>'
        . '<input class="min-h-[44px] ' . e($input) . '" type="text" name="image_alt" maxlength="160" value="' . e((string) ($section['image_alt'] ?? '')) . '"></label>'
        . '<label class="block text-sm"><span class="block font-medium">Ширина</span>'
        . '<select class="min-h-[44px] ' . e($input) . '" name="width">' . $widthOptions . '</select></label>'
        . '<label class="block text-sm"><span class="block font-medium">Своя ширина, px</span>'
        . '<input class="min-h-[44px] ' . e($input) . '" type="number" name="width_custom" min="' . PAGE_CONTAINER_CUSTOM_MIN
        . '" max="' . PAGE_CONTAINER_CUSTOM_MAX . '" value="' . e((string) ($section['width_custom'] ?? 1200)) . '"></label>'
        . '<button class="inline-flex min-h-[44px] items-center rounded-lg bg-ink px-3 text-sm font-medium text-cream hover:opacity-90 sm:col-span-2" type="submit">Сохранить блок</button>'
        . '</form></details>';
};

$studioCards = '';
foreach ($studioTemplates as $studio) {
    $stored = templateStudioFind($studio['id']);
    $sections = $stored['sections'] ?? [];
    $structure = '';
    foreach ($sections as $index => $section) {
        $kind = (string) ($section['kind'] ?? '');
        $name = PAGES_KIND_NAMES[$kind] ?? $kind;
        $width = sectionWidthOf($section['width'] ?? null);
        $structure .= '<li class="border-b border-ink/10 py-2"'
            . ' draggable="true" data-studio-block="' . e($studio['id']) . '" data-studio-from="' . e((string) $index) . '">'
            . '<div class="flex flex-wrap items-center justify-between gap-2">'
            . '<span class="flex min-w-0 items-center gap-2">'
            . '<button class="inline-flex min-h-[44px] min-w-[44px] cursor-grab items-center justify-center rounded-lg border border-ink/20 bg-white hover:bg-ink/5"'
            . ' type="button" draggable="true" data-studio-handle aria-label="Перетащить блок">⋮⋮</button>'
            . '<span class="text-sm">' . e($name) . '</span></span>'
            . '<span class="flex flex-wrap items-center gap-2"><span class="text-xs text-ink/70">' . e(PAGE_WIDTH_NAMES[$width] ?? $width) . '</span>'
            . ($index > 0 ? $studioMoveForm($studio['id'], (int) $index, (int) $index - 1, 'Выше') : '')
            . ($index < count($sections) - 1 ? $studioMoveForm($studio['id'], (int) $index, (int) $index + 1, 'Ниже') : '')
            . (count($sections) > 1 ? $studioRemoveForm($studio['id'], (int) $index) : '')
            . '</span></div>'
            . $studioEditForm($studio['id'], (int) $index, $section)
            . '</li>';
    }

    $studioCards .= '<article class="rounded-lg border border-ink/10 bg-white p-4">'
        . '<h3 class="text-base font-semibold">' . e($studio['title']) . '</h3>'
        . '<p class="mt-1 text-xs text-ink/70">Макет: '
        . e(PAGE_LAYOUT_NAMES[pageLayoutPlan($studio['layout'])['layout']] ?? $studio['layout'])
        . ' · блоков: ' . e((string) $studio['sections']) . '</p>'
        . ($studio['description'] !== '' ? '<p class="mt-1 text-sm text-ink/70">' . e($studio['description']) . '</p>' : '')
        . '<ul class="mt-3" data-studio-target="' . e($studio['id']) . '">' . $structure . '</ul>'
        . $studioAddForm($studio['id']) . '</article>';
}

$studioSection = '<section class="rounded-lg border border-ink/10 bg-white p-4">'
    . '<h2 class="text-base font-semibold">Template Studio</h2>'
    . '<p class="mt-1 text-sm text-ink/70">Соберите макет с нуля из палитры блоков или сохраните готовую страницу как шаблон. '
    . 'Блоки можно перетаскивать, добавлять, убирать и править их поля прямо в карточке — без перехода в редактор страницы.</p>'
    . '<div class="mt-3">' . $studioPaletteBlock . '</div>'
    . '<div class="mt-3 grid gap-3">' . $studioCards . '</div>'
    . '<div class="mt-3 grid gap-3 lg:grid-cols-3">' . $studioCreateForm . $studioSaveForm . $studioApplyForm . '</div>'
    . '<div class="mt-3 grid gap-3 lg:grid-cols-2">' . $studioImportForm . '</div>'
    . ($studioExportForms !== '' ? '<div class="mt-3 flex flex-wrap gap-2">' . $studioExportForms . '</div>' : '')
    . ($studioDeleteForms !== '' ? '<div class="mt-3 flex flex-wrap gap-2">' . $studioDeleteForms . '</div>' : '')
    . '</section>';

$alert = partial('admin/alert', ['title' => $alertTitle, 'reason' => $alertReason]);

$body = $alert
    . $filterBlock
    . '<div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-3">' . $cards . '</div>'
    . $applyBlock
    . $studioSection
    . $noteBlock;

/* @safe html */ echo adminShell('Библиотека шаблонов', $body, $notice);
