<?php

declare(strict_types=1);

/**
 * Вкладка SEO контентной страницы. Отдельная форма рядом с формой полей страницы: вложенные
 * формы недопустимы, поэтому у вкладки свой op, CSRF и кнопка сохранения.
 *
 * @var array<string, string> $seo
 * @var string $target
 * @var int $version
 * @var string $pageTitle
 * @var string $pageDescription
 */

$input = 'mt-1.5 w-full rounded-lg border border-ink/20 bg-white px-3 py-2 text-sm';
// Подсказки и примеры берутся из настроек сайта: захардкоженный «Далее» и адрес
// «далее.ру» сбивал с толку — название и адрес правятся в настройках сайта.
$siteName = trim((string) configValue('SITE_NAME', 'Сайт'));
$siteUrl = rtrim((string) configValue('SITE_URL', ''), '/');
$previewTitle = trim((string) ($seo['seo_title'] ?? '')) !== '' ? (string) $seo['seo_title'] : $pageTitle;
$previewDescription = trim((string) ($seo['seo_description'] ?? '')) !== '' ? (string) $seo['seo_description'] : $pageDescription;
$robots = (string) ($seo['robots'] ?? '');
$indexAllowed = !str_starts_with($robots, 'noindex');
$followAllowed = !str_ends_with($robots, 'nofollow');

$schemaOptions = '';
foreach (PAGE_SEO_SCHEMA_MODES as $mode => $label) {
    $selected = ($seo['schema_mode'] ?? 'auto') === $mode ? ' selected' : '';
    $schemaOptions .= '<option value="' . e($mode) . '"' . $selected . '>' . e($label) . '</option>';
}

$content = '<section class="rounded-lg border border-ink/10 bg-white p-4">'
    . '<h2 class="font-semibold">SEO</h2>'
    . '<p class="mt-2 text-sm text-ink/70">Пустые поля автоматически заполняются из заголовка и содержания страницы.</p>'
    . '<form class="mt-4 space-y-4" method="post" action="' . e($target) . '" enctype="multipart/form-data">'
    . csrfField()
    . '<input type="hidden" name="op" value="save-page-seo">'
    . '<input type="hidden" name="expected_version" value="' . e((string) $version) . '">'
    . '<input type="hidden" name="idempotency_key" value="">'
    . '<div class="grid gap-3 sm:grid-cols-2">'
    . '<label class="block text-sm"><span class="block font-medium">SEO Title</span>'
    . '<div class="flex items-start gap-2">'
    . '<input class="min-h-[44px] ' . e($input) . '" type="text" name="seo_title"'
    . ' maxlength="' . e((string) PAGE_SEO_MAX['seo_title']) . '" value="' . e((string) ($seo['seo_title'] ?? '')) . '">'
    . partial('partials/ai-button', ['field' => 'seo_title', 'prompt' => 'Напишите SEO-заголовок страницы до 60 символов, с ключевой фразой в начале. Верните только заголовок.'])
    . '</div>'
    . '<span class="mt-1.5 block text-ink/70">Название сайта: «' . e($siteName)
    . '». Заголовок печатается как есть — добавьте название вручную, если оно нужно.</span></label>'
    . '<label class="block text-sm"><span class="block font-medium">H1</span>'
    . '<div class="flex items-start gap-2">'
    . '<input class="min-h-[44px] ' . e($input) . '" type="text" name="seo_h1"'
    . ' maxlength="' . e((string) PAGE_SEO_MAX['h1']) . '" value="' . e((string) ($seo['h1'] ?? '')) . '">'
    . partial('partials/ai-button', ['field' => 'seo_h1', 'prompt' => 'Напишите один понятный заголовок H1 для страницы, до 70 символов. Верните только заголовок.'])
    . '</div>'
    . '<span class="mt-1.5 block text-ink/70">Если не заполнено, используется заголовок страницы. На страницах с «Большим первым экраном» заголовок печатает его блок.</span></label>'
    . '</div>'
    . '<label class="block text-sm"><span class="block font-medium">Meta Description</span>'
    . '<div class="flex items-start gap-2">'
    . '<textarea class="min-h-[44px] ' . e($input) . '" name="seo_description" rows="3"'
    . ' maxlength="' . e((string) PAGE_SEO_MAX['seo_description']) . '">' . e((string) ($seo['seo_description'] ?? '')) . '</textarea>'
    . partial('partials/ai-button', ['field' => 'seo_description', 'prompt' => 'Напишите мета-описание страницы 140–160 символов с ключевой фразой. Верните только описание.'])
    . '</div>'
    . '<span class="mt-1.5 block text-ink/70">Рекомендуемая длина — 140–160 символов.</span></label>'
    . '<label class="block text-sm"><span class="block font-medium">Canonical URL</span>'
    . '<input class="min-h-[44px] ' . e($input) . '" type="text" name="seo_canonical"'
    . ' maxlength="' . e((string) PAGE_SEO_MAX['canonical']) . '" value="' . e((string) ($seo['canonical'] ?? '')) . '"'
    . ' placeholder="' . e($siteUrl . '/') . '">'
    . '<span class="mt-1.5 block text-ink/70">Оставьте пустым, чтобы использовать постоянный URL страницы. Только адрес на домене сайта.</span></label>'
    . '<div class="grid gap-3 sm:grid-cols-2">'
    . adminCheckbox('seo_index', 'Разрешить индексацию', '1', $indexAllowed)
    . adminCheckbox('seo_follow', 'Разрешить переход по ссылкам', '1', $followAllowed)
    . '</div>'
    . '<p class="text-sm text-ink/70">Выключение индексации добавит noindex; выключение переходов — nofollow. '
    . 'Черновик остаётся скрытым независимо от флажков.</p>'
    . '<div class="grid gap-3 sm:grid-cols-2">'
    . '<label class="block text-sm"><span class="block font-medium">Open Graph Title</span>'
    . '<div class="flex items-start gap-2">'
    . '<input class="min-h-[44px] ' . e($input) . '" type="text" name="og_title"'
    . ' maxlength="' . e((string) PAGE_SEO_MAX['og_title']) . '" value="' . e((string) ($seo['og_title'] ?? '')) . '">'
    . partial('partials/ai-button', ['field' => 'og_title', 'prompt' => 'Напишите короткий заголовок для соцсетей, до 60 символов. Верните только заголовок.'])
    . '</div>'
    . '<span class="mt-1.5 block text-ink/70">Если не заполнено, используется SEO Title.</span></label>'
    . '<label class="block text-sm"><span class="block font-medium">Open Graph Description</span>'
    . '<div class="flex items-start gap-2">'
    . '<textarea class="min-h-[44px] ' . e($input) . '" name="og_description" rows="3"'
    . ' maxlength="' . e((string) PAGE_SEO_MAX['og_description']) . '">' . e((string) ($seo['og_description'] ?? '')) . '</textarea>'
    . partial('partials/ai-button', ['field' => 'og_description', 'prompt' => 'Напишите описание для карточки в соцсетях, до 120 символов. Верните только описание.'])
    . '</div>'
    . '<span class="mt-1.5 block text-ink/70">Если не заполнено, используется Meta Description.</span></label>'
    . '</div>'
    . '<div class="space-y-2"><span class="block text-sm font-medium">Open Graph Изображение</span>'
    . partial('partials/file-picker', [
        'name' => 'og_image',
        'fileKey' => 'og_image_file',
        'value' => (string) ($seo['og_image'] ?? ''),
        'label' => 'Картинка для соцсетей',
        'hint' => 'Рекомендуемый размер — 1200×630.',
        'accept' => 'image/jpeg,image/png,image/webp',
        'buttonTitle' => 'Выбрать картинку для соцсетей',
    ])
    . '</div>'
    . '<div class="rounded-lg border border-ink/10 bg-cream p-3">'
    . '<p class="text-xs font-medium uppercase tracking-wide text-ink/70">Предпросмотр Title</p>'
    . '<p class="mt-1 text-sm font-medium">' . e($previewTitle) . '</p>'
    . '<p class="mt-1 text-sm text-ink/70">' . e($previewDescription) . '</p>'
    . '</div>'
    . '<label class="block text-sm"><span class="block font-medium">Schema.org</span>'
    . '<select class="min-h-[44px] ' . e($input) . '" name="seo_schema">' . $schemaOptions . '</select></label>'
    . '<button class="inline-flex min-h-[44px] items-center rounded-lg bg-ink px-4 text-sm font-medium text-cream hover:opacity-90" type="submit">Сохранить SEO</button>'
    . '</form></section>';

/* @safe html */ echo $content;
