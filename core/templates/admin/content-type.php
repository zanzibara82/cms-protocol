<?php

declare(strict_types=1);

/** @var array<string, mixed>|null $type */
/** @var array<string, string> $values */
/** @var list<array<string, mixed>> $rows */
/** @var list<array<string, mixed>> $types */
/** @var list<array{key: string, title: string, items: int}> $datasets */
/** @var string $notice */
/** @var string $alertTitle */
/** @var string $alertReason */

$input = 'mt-1.5 w-full rounded-lg border border-ink/20 bg-white px-3 py-2 text-sm';
$button = 'inline-flex min-h-[44px] items-center rounded-lg border border-ink/20 bg-white px-3 py-1.5 text-sm hover:bg-ink/5';
$primary = 'inline-flex min-h-[44px] items-center rounded-lg bg-ink px-3 py-1.5 text-sm text-cream hover:opacity-90';
$isNew = $type === null;
$target = $isNew ? '/admin/content/types/new' : '/admin/content/types/' . rawurlencode((string) $type['id']);

// Макет раздела: пустое значение первым — «как на сайте». Иначе тип по умолчанию перебивал бы
// умолчание сайта, и лендинг на всём сайте стал бы невозможен.
$layoutOptions = '';
$layoutValue = (string) ($values['layout'] ?? '');

foreach (PAGE_LAYOUTS as $layoutKey) {
    $layoutOptions .= '<option value="' . e($layoutKey) . '"'
        . ($layoutKey === $layoutValue ? ' selected' : '') . '>'
        . e(PAGE_LAYOUT_NAMES[$layoutKey]) . '</option>';
}

$collectionOptions = '';
$collectionValue = (string) ($values['collection_of'] ?? '');
foreach ($types as $other) {
    $otherId = (string) $other['id'];
    if ($otherId === ($isNew ? '' : (string) $type['id']) || $other['archived_at'] !== null) {
        continue;
    }
    $selected = (string) $other['slug'] === $collectionValue ? ' selected' : '';
    $collectionOptions .= '<option value="' . e((string) $other['slug']) . '"' . $selected . '>'
        . e((string) $other['name']) . '</option>';
}

$fieldRows = '';
foreach ($rows as $index => $row) {
    $kind = (string) ($row['kind'] ?? CONTENT_FIELD_TEXT);
    $kindSelect = '';

    foreach (CONTENT_FIELD_KIND_NAMES as $value => $label) {
        $selected = $value === $kind ? ' selected' : '';
        $kindSelect .= '<option value="' . e($value) . '"' . $selected . '>' . e($label) . '</option>';
    }

    $typeSelect = '';
    $selectedTypes = is_array($row['types'] ?? null) ? $row['types'] : [];

    foreach ($types as $other) {
        $otherId = (string) $other['id'];
        $selected = in_array($otherId, $selectedTypes, true) ? ' selected' : '';
        $typeSelect .= '<option value="' . e($otherId) . '"' . $selected . '>'
            . e((string) $other['name']) . ($other['archived_at'] !== null ? ' (архив)' : '') . '</option>';
    }

    $datasetSelect = '<option value="">— свой список —</option>';
    foreach ($datasets as $dataset) {
        $selected = $dataset['key'] === (string) ($row['dataset'] ?? '') ? ' selected' : '';
        $datasetSelect .= '<option value="' . e($dataset['key']) . '"' . $selected . '>'
            . e($dataset['title']) . ' (' . e((string) $dataset['items']) . ')</option>';
    }

    $conditionOptions = '<option value="">— всегда —</option>';
    foreach ($rows as $candidate) {
        $candidateKey = (string) ($candidate['key'] ?? '');
        if ($candidateKey === '') {
            continue;
        }
        $selected = $candidateKey === (string) ($row['conditionField'] ?? '') ? ' selected' : '';
        $conditionOptions .= '<option value="' . e($candidateKey) . '"' . $selected . '>' . e($candidateKey) . '</option>';
    }

    $original = (string) ($row['original'] ?? '');
    $isExisting = $original !== '';

    $fieldRows .= '<li class="rounded-lg border border-ink/10 bg-cream/40 p-3">'
        . '<input type="hidden" name="field_original[]" value="' . e($original) . '">'
        . '<div class="grid gap-3 md:grid-cols-2">'
        . '<label class="block min-w-0 text-sm"><span class="block font-medium">Подпись поля</span>'
        . '<input class="min-h-[44px] ' . e($input) . '" type="text" name="field_label[]" value="' . e((string) ($row['label'] ?? '')) . '"></label>'
        . '<label class="block min-w-0 text-sm"><span class="block font-medium">Ключ</span>'
        . '<input class="min-h-[44px] ' . e($input) . ' font-mono" type="text" name="field_key[]" value="' . e((string) ($row['key'] ?? '')) . '"'
        . ($isExisting ? ' readonly' : '') . '>'
        . '<span class="mt-1.5 block text-ink/60">' . ($isExisting
            ? 'Ключ существующего поля менять нельзя — по нему сохранены значения.'
            : 'Латинские буквы, цифры и подчёркивание; можно оставить пустым — соберём из подписи.') . '</span></label>'
        . '<label class="block min-w-0 text-sm"><span class="block font-medium">Вид поля</span>'
        . '<select class="min-h-[44px] ' . e($input) . '" name="field_kind[]">' . $kindSelect . '</select></label>'
        . '<label class="block min-w-0 text-sm"><span class="block font-medium">Подсказка</span>'
        . '<input class="min-h-[44px] ' . e($input) . '" type="text" name="field_hint[]" value="' . e((string) ($row['hint'] ?? '')) . '"></label>'
        . '</div>'
        . '<div class="mt-3 grid gap-3 md:grid-cols-2">'
        . '<label class="block min-w-0 text-sm"><span class="block font-medium">Варианты выбора</span>'
        . '<textarea class="min-h-[44px] ' . e($input) . '" rows="4" name="field_options[]">'
        . e((string) ($row['options'] ?? '')) . '</textarea>'
        . '<span class="mt-1.5 block text-ink/60">По одному варианту на строку — только для поля «Выбор из списка».</span></label>'
        . '<label class="block min-w-0 text-sm"><span class="block font-medium">Типы для связи</span>'
        . '<select class="min-h-[44px] ' . e($input) . '" multiple size="4" name="field_types[' . e((string) $index) . '][]">'
        . $typeSelect . '</select>'
        . '<span class="mt-1.5 block text-ink/60">Только для поля «Связь с записью». Без выбора — записи любого активного типа.</span></label>'
        . '<label class="block min-w-0 text-sm"><span class="block font-medium">Ключ в API</span>'
        . '<input class="min-h-[44px] ' . e($input) . ' font-mono" type="text" name="field_api_alias[]"'
        . ' maxlength="64" value="' . e((string) ($row['apiAlias'] ?? '')) . '">'
        . '<span class="mt-1.5 block text-ink/60">Пусто — ключ поля. Только латиница, цифры и подчёркивание.</span></label>'
        . '</div>'
        . '<div class="mt-3 grid gap-3 md:grid-cols-2">'
        . '<label class="block min-w-0 text-sm"><span class="block font-medium">Показывать при значении поля</span>'
        . '<select class="min-h-[44px] ' . e($input) . '" name="field_condition_field[]">' . $conditionOptions . '</select>'
        . '<span class="mt-1.5 block text-ink/60">Пусто — поле показывается всегда.</span></label>'
        . '<label class="block min-w-0 text-sm"><span class="block font-medium">Ожидаемое значение</span>'
        . '<input class="min-h-[44px] ' . e($input) . '" type="text" name="field_condition_value[]"'
        . ' maxlength="190" value="' . e((string) ($row['conditionValue'] ?? '')) . '">'
        . '<span class="mt-1.5 block text-ink/60">Например, «да» для флажка или один из вариантов списка.</span></label>'
        . '</div>'
        . '<div class="mt-3 grid gap-3 md:grid-cols-2">'
        . '<label class="block min-w-0 text-sm"><span class="block font-medium">Группа полей</span>'
        . '<input class="min-h-[44px] ' . e($input) . '" type="text" name="field_group[]"'
        . ' maxlength="120" value="' . e((string) ($row['group'] ?? '')) . '">'
        . '<span class="mt-1.5 block text-ink/60">Поля с одной подписью идут под общим заголовком в форме записи.</span></label>'
        . '<label class="block min-w-0 text-sm"><span class="block font-medium">Глобальный набор</span>'
        . '<select class="min-h-[44px] ' . e($input) . '" name="field_dataset[]">' . $datasetSelect . '</select>'
        . '<span class="mt-1.5 block text-ink/60">Только для поля «Выбор из списка». Свой список вариантов не используется, если выбран набор.</span></label>'
        . '</div>'
        . '<div class="mt-3 flex flex-wrap items-center gap-4">'
        . adminCheckbox('field_required[' . e((string) $index) . ']', 'Обязательное поле', '1', (bool) ($row['required'] ?? false))
        . adminCheckbox('field_repeatable[' . e((string) $index) . ']', 'Несколько значений', '1', (bool) ($row['repeatable'] ?? false))
        . adminCheckbox('field_api_off[' . e((string) $index) . ']', 'Не показывать в API', '1', (bool) ($row['apiOff'] ?? false))
        . adminCheckbox('field_delete[' . e((string) $index) . ']', 'Убрать поле в архив', '1', false)
        . '</div>'
        . '</li>';
}

$fieldsCard = '<section class="rounded-lg border border-ink/10 bg-white p-4">'
    . '<h2 class="font-semibold">Поля типа</h2>'
    . '<p class="mt-1.5 text-sm text-ink/70">Пустая строка не создаёт поле. «Несколько значений» делает поле повторяемым: '
    . 'редактор сможет ввести до ' . CONTENT_REPEAT_ROWS . ' строк — для строк, текста, числа, списка, ссылки и даты. '
    . 'Поле, отмеченное на удаление, уходит в архив: значения и история остаются в базе.</p>'
    . '<ol class="mt-3 space-y-3">' . $fieldRows . '</ol>'
    . '</section>';

$form = '<form class="space-y-4" method="post" action="' . e($target) . '">' . csrfField()
    . '<input type="hidden" name="op" value="save-type">'
    . '<section class="rounded-lg border border-ink/10 bg-white p-4">'
    . '<h2 class="font-semibold">Описание типа</h2>'
    . '<div class="mt-3 grid gap-3 sm:grid-cols-2">'
    . '<label class="block min-w-0 text-sm"><span class="block font-medium">Название</span>'
    . '<input class="min-h-[44px] ' . e($input) . '" type="text" name="name" value="' . e((string) $values['name']) . '" required></label>'
    . '<label class="block min-w-0 text-sm"><span class="block font-medium">Адрес раздела</span>'
    . '<input class="min-h-[44px] ' . e($input) . ' font-mono" type="text" name="slug" value="' . e((string) $values['slug']) . '">'
    . '<span class="mt-1.5 block text-ink/60">Например, «statyi» даст адрес /statyi. Служебные адреса разделов заняты.</span></label>'
    . '</div>'
    . '<label class="mt-3 block text-sm"><span class="block font-medium">Описание</span>'
    . '<input class="min-h-[44px] ' . e($input) . '" type="text" name="description" value="' . e((string) $values['description']) . '"></label>'
    . '<div class="mt-3 grid gap-3 sm:grid-cols-2">'
    . '<label class="block min-w-0 text-sm"><span class="block font-medium">Порядок</span>'
    . '<input class="min-h-[44px] ' . e($input) . '" type="number" name="sort" value="' . e((string) $values['sort']) . '"></label>'
    . '<label class="block min-w-0 text-sm"><span class="block font-medium">Комментарий к версии</span>'
    . '<input class="min-h-[44px] ' . e($input) . '" type="text" name="comment" value=""></label>'
    . '</div>'
    . '<label class="mt-3 block text-sm"><span class="block font-medium">Макет страниц раздела</span>'
    . '<select class="min-h-[44px] ' . e($input) . '" name="layout">'
    . '<option value="">Как на сайте (по умолчанию)</option>'
    . $layoutOptions
    . '</select>'
    . '<span class="mt-1.5 block text-ink/60">Каркас архивной страницы и карточек записей. Пустое значение — обвязка сайта.</span></label>'
    . '<label class="mt-3 block text-sm"><span class="block font-medium">Таксономия: термины раздела</span>'
    . '<textarea class="min-h-[44px] ' . e($input) . '" name="taxonomy_terms" rows="5" maxlength="6000">'
    . e((string) ($values['taxonomy_terms'] ?? '')) . '</textarea>'
    . '<span class="mt-1.5 block text-ink/60">По одному термину на строку: «slug | Подпись». В форме записи они станут checkbox-ами, на публичной странице — фильтром.</span></label>'
    . '<label class="mt-3 block text-sm"><span class="block font-medium">Коллекция: тип дочерних записей</span>'
    . '<select class="min-h-[44px] ' . e($input) . '" name="collection_of">'
    . '<option value="">Не коллекция</option>'
    . $collectionOptions
    . '</select>'
    . '<span class="mt-1.5 block text-ink/60">Записи выбранного типа можно будет собрать внутри записи этого типа.</span></label>'
    . '</section>'
    . $fieldsCard
    . '<div><button class="inline-flex min-h-[44px] items-center rounded-lg bg-ink px-3 py-1.5 text-sm text-cream hover:opacity-90" type="submit">' . ($isNew ? 'Создать тип' : 'Сохранить тип') . '</button></div>'
    . '</form>';

$links = '';
if (!$isNew && $type['archived_at'] === null) {
    $links = '<p><a class="inline-flex min-h-[44px] items-center hover:underline" href="/'
        . e((string) $type['slug']) . '" target="_blank" rel="noopener noreferrer">Открыть публичный раздел</a></p>';
}

$archiveForm = '';
if (!$isNew) {
    $archived = $type['archived_at'] !== null;
    $op = $archived ? 'restore-type' : 'archive-type';
    $label = $archived ? 'Восстановить тип' : 'Убрать тип в архив';
    $archiveForm = '<section class="rounded-lg border border-ink/10 bg-white p-4">'
        . '<form method="post" action="' . e($target) . '">' . csrfField()
        . '<input type="hidden" name="op" value="' . e($op) . '">'
        . '<button class="inline-flex min-h-[44px] items-center rounded-lg border border-ink/20 bg-white px-3 py-1.5 text-sm hover:bg-ink/5" type="submit">' . e($label) . '</button>'
        . '<p class="mt-1.5 text-sm text-ink/60">Архив обратим: записи и их история остаются на месте, публичный адрес закрывается.</p>'
        . '</form></section>';
}

$alert = partial('admin/alert', ['title' => $alertTitle, 'reason' => $alertReason]);

/* @safe html */ echo adminShell($isNew ? 'Новый тип записей' : 'Тип записей', $alert . $links . $form . $archiveForm, $notice);
