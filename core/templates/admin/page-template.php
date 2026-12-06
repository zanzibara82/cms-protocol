<?php

declare(strict_types=1);

/**
 * Вкладка «Шаблон» редактора страницы: сохранить текущую страницу как шаблон Studio
 * и применить сохранённый шаблон к ней же. Обе формы уходят в общий обработчик
 * /admin/templates, но возвращают сюда, чтобы человек остался в своём редакторе.
 *
 * @var string $pageId
 * @var string $pageTitle
 * @var string $pageDescription
 * @var string $currentLayout
 * @var list<array{id: string, title: string, description: string, sections: int}> $studioTemplates
 * @var string $back
 */

$input = 'mt-1.5 w-full rounded-lg border border-ink/20 bg-white px-3 py-2 text-sm';

$layoutOptions = '';
foreach (PAGE_LAYOUTS as $layout) {
    $selected = $layout === $currentLayout ? ' selected' : '';
    $layoutOptions .= '<option value="' . e($layout) . '"' . $selected . '>' . e(PAGE_LAYOUT_NAMES[$layout]) . '</option>';
}

$templateOptions = '';
foreach ($studioTemplates as $studio) {
    $templateOptions .= '<option value="' . e($studio['id']) . '">' . e($studio['title'])
        . ' (' . e((string) $studio['sections']) . ' блоков)</option>';
}

// Сохранение меняет каталог шаблонов — только администратор. Применение — то же право,
// что у конструктора: редактор может поставить готовый набор блоков на свою страницу.
$canManage = function_exists('roleGrantsManage') && roleGrantsManage(currentUser());
$saveForm = '';
if ($canManage) {
    $saveForm = '<form class="space-y-3 rounded-lg border border-ink/10 p-3" method="post" action="/admin/templates">' . csrfField()
        . '<input type="hidden" name="op" value="studio-save">'
        . '<input type="hidden" name="source_page" value="' . e($pageId) . '">'
        . '<input type="hidden" name="back" value="' . e($back) . '">'
        . '<h3 class="text-base font-semibold">Сохранить как шаблон</h3>'
        . '<label class="block text-sm"><span class="block font-medium">Название</span>'
        . '<input class="min-h-[44px] ' . e($input) . '" type="text" name="studio_title" value="' . e($pageTitle) . '" required maxlength="190"></label>'
        . '<label class="block text-sm"><span class="block font-medium">Адрес шаблона</span>'
        . '<input class="min-h-[44px] ' . e($input) . '" type="text" name="studio_slug" maxlength="80">'
        . '<span class="mt-1.5 block text-ink/60">Пусто — собрать из названия.</span></label>'
        . '<label class="block text-sm"><span class="block font-medium">Описание</span>'
        . '<textarea class="min-h-[44px] ' . e($input) . '" name="studio_description" rows="2" maxlength="500">' . e($pageDescription) . '</textarea></label>'
        . '<label class="block text-sm"><span class="block font-medium">Макет (справочно)</span>'
        . '<select class="min-h-[44px] ' . e($input) . '" name="studio_layout">' . $layoutOptions . '</select></label>'
        . '<button class="inline-flex min-h-[44px] items-center rounded-lg bg-ink px-3 py-1.5 text-sm text-cream hover:opacity-90" type="submit">Сохранить шаблон</button>'
        . '</form>';
}

$applyForm = '';
if ($studioTemplates !== []) {
    $applyForm = '<form class="space-y-3 rounded-lg border border-ink/10 p-3" method="post" action="/admin/templates">' . csrfField()
        . '<input type="hidden" name="op" value="studio-apply">'
        . '<input type="hidden" name="page" value="' . e($pageId) . '">'
        . '<input type="hidden" name="back" value="' . e($back) . '">'
        . '<h3 class="text-base font-semibold">Применить шаблон к этой странице</h3>'
        . '<label class="block text-sm"><span class="block font-medium">Шаблон</span>'
        . '<select class="min-h-[44px] ' . e($input) . '" name="studio_template" required>' . $templateOptions . '</select></label>'
        . '<label class="flex items-center gap-2 text-sm"><input class="min-h-[44px] h-5 w-5 shrink-0" type="checkbox" name="replace" value="1">'
        . '<span>Заменить содержимое. Прежние блоки уйдут в корзину.</span></label>'
        . '<button class="inline-flex min-h-[44px] items-center rounded-lg bg-ink px-3 py-1.5 text-sm text-cream hover:opacity-90" type="submit">Применить шаблон</button>'
        . '</form>';
}

$content = '<section class="rounded-lg border border-ink/10 bg-white p-4">'
    . '<h2 class="text-base font-semibold">Шаблон страницы</h2>'
    . '<p class="mt-1 text-sm text-ink/70">Сохраните текущие блоки как шаблон или поставьте на эту страницу готовый набор. '
    . 'Порядок блоков в сохранённом шаблоне можно менять на экране шаблонов.</p>'
    . '<div class="mt-3 grid gap-3 lg:grid-cols-2">' . $saveForm . $applyForm . '</div>'
    . ($canManage ? '' : '<p class="mt-3 text-sm text-ink/60">Сохранять шаблоны может только администратор.</p>')
    . '<p class="mt-3"><a class="inline-flex min-h-[44px] items-center rounded-lg border border-ink/20 px-3 py-1.5 text-sm hover:bg-ink/5" href="/admin/templates">Каталог шаблонов</a></p>'
    . '</section>';

/* @safe html */ echo $content;
