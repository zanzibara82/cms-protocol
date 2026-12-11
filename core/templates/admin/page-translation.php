<?php

declare(strict_types=1);

/**
 * Вкладка перевода: тот же текст страницы и блоков, но на выбранном языке. Оригинал печатается
 * подсказкой — человек видит, что именно он переводит. Пустое поле означает «оставить оригинал».
 *
 * @var string $pageId
 * @var string $target адрес редактора: страница или главная
 * @var string $pageTitle
 * @var string $pageDescription
 * @var list<array{code: string, label: string}> $languages
 * @var string $translationLang
 * @var array<string, string> $pageTranslation
 * @var array<string, array<string, string>> $sectionTranslations
 * @var list<array<string, mixed>> $sections
 */

$input = 'mt-1.5 w-full rounded-lg border border-ink/20 bg-white px-3 py-2 text-sm';

$languageLinks = '';
foreach ($languages as $language) {
    $code = (string) $language['code'];
    $active = $code === $translationLang;
    $class = $active
        ? 'inline-flex min-h-[44px] items-center rounded-lg bg-ink px-3 py-2 text-sm font-medium text-cream'
        : 'inline-flex min-h-[44px] items-center rounded-lg px-3 py-2 text-sm font-medium text-ink/70 hover:bg-ink/5';
    $languageLinks .= '<a class="' . $class . '" href="' . e($target . '?tab=translate&lang=' . rawurlencode($code)) . '"'
        . ($active ? ' aria-current="page"' : '') . '>' . e((string) $language['label'])
        . ' <span class="ml-1 text-xs opacity-70">' . e($code) . '</span></a>';
}

// Поле перевода рядом с оригиналом: подсказка не подменяет значение формы.
$field = static function (string $label, string $name, string $original, string $translated, int $max, bool $textarea = false) use ($input): string {
    $control = $textarea
        ? '<textarea class="min-h-[44px] ' . e($input) . '" name="' . e($name) . '" rows="3" maxlength="' . $max . '">' . e($translated) . '</textarea>'
        : '<input class="min-h-[44px] ' . e($input) . '" type="text" name="' . e($name) . '" maxlength="' . $max . '" value="' . e($translated) . '">';

    return '<label class="block text-sm"><span class="block font-medium">' . e($label) . '</span>'
        . $control
        . ($original !== '' ? '<span class="mt-1.5 block text-xs text-ink/60">Оригинал: ' . e(mb_substr($original, 0, 120)) . '</span>' : '')
        . '</label>';
};

$sectionFields = '';
foreach ($sections as $index => $section) {
    $id = (string) ($section['id'] ?? '');
    $kind = (string) ($section['kind'] ?? '');
    $name = PAGES_KIND_NAMES[$kind] ?? $kind;
    $values = $sectionTranslations[$id] ?? [];
    $originalTitle = (string) ($section['title'] ?? '');

    $rows = $field('Заголовок', 'sections[' . $id . '][title]', $originalTitle, (string) ($values['title'] ?? ''), PAGES_FIELDS['sectionTitle']['max'])
        . $field('Подзаголовок', 'sections[' . $id . '][badge]', (string) ($section['badge'] ?? ''), (string) ($values['badge'] ?? ''), PAGES_FIELDS['badge']['max'])
        . $field('Текст', 'sections[' . $id . '][lead_text]', (string) ($section['lead_text'] ?? ''), (string) ($values['lead_text'] ?? ''), PAGES_FIELDS['leadText']['max'], true)
        . $field('Подпись', 'sections[' . $id . '][note]', (string) ($section['note'] ?? ''), (string) ($values['note'] ?? ''), PAGES_FIELDS['note']['max'])
        . $field('Подпись картинки', 'sections[' . $id . '][image_alt]', (string) ($section['image_alt'] ?? ''), (string) ($values['image_alt'] ?? ''), PAGES_FIELDS['imageAlt']['max']);

    $sectionFields .= '<details class="rounded-lg border border-ink/10 bg-white p-3">'
        . '<summary class="inline-flex min-h-[44px] cursor-pointer items-center text-sm font-medium">'
        . 'Блок ' . e((string) ($index + 1)) . ': ' . e($name)
        . ($originalTitle !== '' ? ' — ' . e(mb_substr($originalTitle, 0, 60)) : '')
        . '</summary>'
        . '<div class="mt-3 grid gap-3 sm:grid-cols-2">' . $rows . '</div></details>';
}

$content = '<section class="space-y-4 rounded-lg border border-ink/10 bg-white p-4">'
    . '<h2 class="text-base font-semibold">Перевод страницы</h2>'
    . '<p class="text-sm text-ink/70">Перевод подменяет только текст. Адрес, порядок и видимость блоков остаются общими для всех языков. '
    . 'Пустое поле — показать оригинал.</p>'
    . '<nav aria-label="Языки перевода"><ul class="flex flex-wrap gap-2">' . $languageLinks . '</ul></nav>'
    . '<form class="space-y-3" method="post" action="' . e($target) . '">' . csrfField()
    . '<input type="hidden" name="op" value="save-page-translation">'
    . '<input type="hidden" name="page" value="' . e($pageId) . '">'
    . '<input type="hidden" name="lang" value="' . e($translationLang) . '">'
    . '<div class="grid gap-3 sm:grid-cols-2">'
    . $field('Заголовок страницы', 'title', $pageTitle, (string) ($pageTranslation['title'] ?? ''), PAGES_FIELDS['title']['max'])
    . $field('Описание', 'description', $pageDescription, (string) ($pageTranslation['description'] ?? ''), PAGES_FIELDS['description']['max'])
    . '</div>'
    . '<div class="space-y-2">' . $sectionFields . '</div>'
    . '<button class="inline-flex min-h-[44px] items-center rounded-lg bg-ink px-4 text-sm font-medium text-cream hover:opacity-90" type="submit">Сохранить перевод</button>'
    . '</form></section>';

/* @safe html */ echo $content;
