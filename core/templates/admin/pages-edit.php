<?php

declare(strict_types=1);

/** @var string $notice */
/** @var string $alertTitle */
/** @var string $alertReason */
/** @var array<string, mixed> $page */
/** @var list<array{kind: string, name: string}> $kinds */
/** @var list<array<string, mixed>> $sections */
/** @var array{label: string, updated_at: string, section: array<string, mixed>}|null $clipboard */
/** @var string $previewLink */
/** @var list<array{id: string, created_at: string, expires_at: string, revoked_at: string}> $previewTokens */
/** @var int $editorialVersion */
/** @var bool $editorialCanEdit */
/** @var array<string, string> $pageSeo */
/** @var string $tab */
/** @var list<array{code: string, label: string}> $languages */
/** @var string $translationLang */
/** @var array<string, string> $pageTranslation */
/** @var array<string, array<string, string>> $sectionTranslations */
/** @var list<array{id: string, title: string, description: string, sections: int}> $studioTemplates */

// Редактор страницы: поля страницы (адрес, статус, noindex) и секции под ними. Удаление —
// отдельная форма: формы не вкладываются друг в друга.
$input = 'mt-1.5 w-full rounded-lg border border-ink/20 bg-white px-3 py-2 text-sm';
$target = '/admin/pages/' . (string) $page['id'];

$statusOptions = '';
foreach (PAGES_STATUSES as $status) {
    $label = $status === PAGES_STATUS_PUBLISHED ? 'Опубликовано' : 'Черновик';
    $selected = (string) $page['status'] === $status ? ' selected' : '';
    $statusOptions .= '<option value="' . e($status) . '"' . $selected . '>' . e($label) . '</option>';
}

// Макет страницы: каркас (шапка, подвал, сайдбар), а не содержимое. Смена макета не трогает
// блоки, адрес и SEO — она меняет только обвязку вокруг того, что уже есть.
$layoutOptions = '';
$currentLayout = pageLayoutPlan($page['layout'] ?? null)['layout'];
foreach (PAGE_LAYOUTS as $layout) {
    $selected = $layout === $currentLayout ? ' selected' : '';
    $layoutOptions .= '<option value="' . e($layout) . '"' . $selected . '>' . e(PAGE_LAYOUT_NAMES[$layout]) . '</option>';
}

// RELEASE 2.2: панель редакции над формой полей. Скрипт admin-editorial.js читает версию,
// держит блокировку и присылает автосохранение; без скрипта форма работает обычным POST.
$editorialPanel = '<section class="rounded-lg border border-ink/10 bg-white p-4" data-editorial-panel'
    . ' data-content-type="page" data-content-id="' . e((string) $page['id']) . '"'
    . ' data-content-version="' . e((string) $editorialVersion) . '"'
    . ' data-autosave-url="/admin/editorial" data-autosave-delay="5000" data-can-edit="' . ($editorialCanEdit ? '1' : '0') . '">'
    . '<div class="flex flex-wrap items-center justify-between gap-2">'
    . '<div><h2 class="font-semibold">Редакция</h2>'
    . '<p class="mt-1 text-sm text-ink/60">Версия ' . e((string) $editorialVersion) . ' · <span data-editorial-lock>проверяем блокировку…</span></p></div>'
    . '<div class="flex flex-wrap items-center gap-2">'
    . '<span class="text-sm text-ink/60" data-editorial-status role="status">Изменений нет</span>'
    . '<a class="inline-flex min-h-[44px] items-center rounded-lg border border-ink/20 px-3 py-1.5 text-sm hover:bg-ink/5" href="/admin/editorial?' . e(http_build_query(['type' => 'page', 'id' => (string) $page['id']])) . '">История и комментарии</a>'
    . '</div></div>'
    . '<div class="mt-3 hidden rounded-lg border border-accent/30 bg-accent/10 p-3 text-sm" data-editorial-draft>'
    . '<p class="font-medium">Найден локальный черновик</p>'
    . '<p class="mt-1 text-ink/70" data-editorial-draft-text></p>'
    . '<div class="mt-2 flex flex-wrap gap-2">'
    . '<button class="inline-flex min-h-[44px] items-center rounded-lg bg-ink px-3 py-1.5 text-sm text-cream hover:opacity-90" type="button" data-editorial-draft-restore>Восстановить</button>'
    . '<button class="inline-flex min-h-[44px] items-center rounded-lg border border-ink/20 px-3 py-1.5 text-sm hover:bg-ink/5" type="button" data-editorial-draft-discard>Отбросить</button>'
    . '</div></div>'
    . '<p class="mt-2 hidden text-sm text-bad" data-editorial-conflict></p>'
    . '</section>';

$pageForm = '<section class="rounded-lg border border-ink/10 bg-white p-4">'
    . '<h2 class="font-semibold">Поля страницы</h2>'
    . '<form class="mt-3 space-y-3" method="post" action="' . e($target) . '" data-editorial-form>' . csrfField()
    . '<input type="hidden" name="op" value="save-page">'
    . '<input type="hidden" name="expected_version" value="' . e((string) $editorialVersion) . '">'
    . '<input type="hidden" name="idempotency_key" value="">'
    . '<div class="grid gap-3 sm:grid-cols-2">'
    . '<label class="block text-sm"><span class="block font-medium">Заголовок</span>'
    . '<div class="flex items-start gap-2">'
    . '<input class="min-h-[44px] ' . e($input) . '" type="text" name="title" value="' . e((string) $page['title']) . '" required>'
    . partial('partials/ai-button', ['field' => 'title', 'prompt' => 'Придумайте понятный заголовок страницы до 80 символов. Верните только заголовок.'])
    . '</div></label>'
    . '<label class="block text-sm"><span class="block font-medium">Адрес</span>'
    . '<input class="min-h-[44px] ' . e($input) . ' font-mono" type="text" name="slug" value="' . e((string) $page['slug']) . '" required>'
    . '<span class="mt-1.5 block text-ink/60">При смене адреса прежний продолжит работать — переезд запишется автоматически.</span></label>'
    . '</div>'
    . '<label class="block text-sm"><span class="block font-medium">Описание</span>'
    . '<div class="flex items-start gap-2">'
    . '<input class="min-h-[44px] ' . e($input) . '" type="text" name="description" value="' . e((string) $page['description']) . '">'
    . partial('partials/ai-button', ['field' => 'description', 'prompt' => 'Напишите короткое описание страницы для поисковиков, 140–160 символов.'])
    . '</div></label>'
    . '<div class="grid gap-3 sm:grid-cols-2">'
    . '<label class="block text-sm"><span class="block font-medium">Статус</span>'
    . '<select class="min-h-[44px] ' . e($input) . '" name="status">' . $statusOptions . '</select></label>'
    . adminCheckbox('noindex', 'Скрыть страницу от поисковиков', '1', (int) $page['noindex'] === 1)
    . '</div>'
    . '<label class="block text-sm"><span class="block font-medium">Макет страницы</span>'
    . '<select class="min-h-[44px] ' . e($input) . '" name="layout">' . $layoutOptions . '</select>'
    . '<span class="mt-1.5 block text-ink/60">Макет меняет только обвязку: блоки, адрес и SEO остаются прежними.</span></label>'
    . '<button class="inline-flex min-h-[44px] items-center rounded-lg bg-ink px-3 py-1.5 text-sm text-cream hover:opacity-90" type="submit">Сохранить страницу</button>'
    . '</form></section>';

$seoForm = partial('admin/page-seo', [
    'seo' => $pageSeo,
    'target' => $target,
    'version' => $editorialVersion,
    'pageTitle' => (string) $page['title'],
    'pageDescription' => (string) $page['description'],
]);

$deleteForm = '<section class="rounded-lg border border-bad/30 bg-white p-4">'
    . '<form class="flex flex-wrap items-center justify-between gap-3" method="post" action="' . e($target) . '">' . csrfField()
    . '<input type="hidden" name="op" value="delete-page">'
    . '<p class="text-sm text-ink/70">Страница уходит в корзину вместе с блоками и историей адресов — восстановить можно оттуда.</p>'
    . '<button class="inline-flex min-h-[44px] items-center rounded-lg px-3 py-1.5 text-sm text-bad hover:bg-bad/10" type="submit">Убрать в корзину</button>'
    . '</form></section>';

// Предпросмотр: сырая ссылка показывается один раз сразу после создания, в базе лежит только
// хеш. Список действующих ссылок позволяет отозвать случайно отправленную.
$previewSection = '<section class="rounded-lg border border-ink/10 bg-white p-4">'
    . '<h2 class="font-semibold">Предпросмотр по ссылке</h2>'
    . '<p class="mt-1.5 text-sm text-ink/70">Ссылка открывает текущий вид страницы без входа и живёт 7 дней. Прав не даёт: изменить страницу по ней нельзя.</p>';

if ($previewLink !== '') {
    $previewSection .= '<div class="mt-3 rounded-lg border border-good/30 bg-good/10 p-3">'
        . '<p class="text-sm font-medium text-good">Ссылка создана — скопируйте её сейчас, потом она не показывается.</p>'
        . '<label class="mt-2 block text-sm"><span class="font-medium">Адрес предпросмотра</span>'
        . '<input class="mt-1.5 min-h-[44px] w-full rounded-lg border border-ink/20 bg-white px-3 py-2 font-mono text-xs" type="text" readonly value="' . e($previewLink) . '"></label>'
        . '<p class="mt-2"><a class="inline-flex min-h-[44px] items-center rounded-lg border border-ink/20 bg-white px-3 py-1.5 text-sm hover:bg-ink/5" href="' . e($previewLink) . '" target="_blank" rel="noopener noreferrer">Открыть предпросмотр</a></p>'
        . '</div>';
}

$previewSection .= '<form class="mt-3" method="post" action="' . e($target) . '">' . csrfField()
    . '<input type="hidden" name="op" value="preview-page">'
    . '<button class="inline-flex min-h-[44px] items-center rounded-lg bg-ink px-3 py-1.5 text-sm text-cream hover:opacity-90" type="submit">Создать ссылку предпросмотра</button>'
    . '</form>';

if ($previewTokens !== []) {
    $tokenRows = '';
    $nowStamp = utcStamp(nowUtc());

    foreach ($previewTokens as $token) {
        $active = (string) $token['revoked_at'] === '' && (string) $token['expires_at'] > $nowStamp;
        $state = (string) $token['revoked_at'] !== ''
            ? 'отозвана'
            : ($active ? 'действует до ' . formatRuDateTime(fromDb((string) $token['expires_at'])) : 'истекла');

        $tokenRows .= '<li class="flex flex-wrap items-center justify-between gap-2 border-b border-ink/10 py-1">'
            . '<span class="text-sm text-ink/70">Создана ' . e(formatRuDateTime(fromDb((string) $token['created_at']))) . ' · ' . e($state) . '</span>';

        if ($active) {
            $tokenRows .= '<form class="inline" method="post" action="' . e($target) . '">' . csrfField()
                . '<input type="hidden" name="op" value="preview-revoke">'
                . '<input type="hidden" name="token" value="' . e((string) $token['id']) . '">'
                . '<button class="inline-flex min-h-[44px] items-center rounded-lg px-3 py-1.5 text-sm text-bad hover:bg-bad/10" type="submit">Отозвать</button>'
                . '</form>';
        }

        $tokenRows .= '</li>';
    }

    $previewSection .= '<div class="mt-3"><h3 class="text-sm font-medium">Созданные ссылки</h3>'
        . '<ul class="mt-1">' . $tokenRows . '</ul></div>';
}

$previewSection .= '</section>';

// Буфер обмена: скопированная секция лежит в базе за пользователем и переживает перезапуск.
// Вставить её можно на любую страницу — форма ведёт на текущий редактор. Отмена копии —
// отдельная форма: две кнопки в одной форме отправили бы одно и то же действие.
$clipboardSection = '';

if ($clipboard !== null) {
    $clipboardSection = '<section class="rounded-lg border border-ink/10 bg-white p-4">'
        . '<h2 class="font-semibold">Буфер обмена</h2>'
        . '<p class="mt-1.5 text-sm text-ink/70">Скопирована секция «' . e((string) $clipboard['label']) . '» ('
        . e(formatRuDateTime(fromDb((string) $clipboard['updated_at']))) . ').</p>'
        . '<div class="mt-3 flex flex-wrap items-center gap-2">'
        . '<form method="post" action="' . e($target) . '">' . csrfField()
        . '<input type="hidden" name="op" value="paste-section">'
        . '<button class="inline-flex min-h-[44px] items-center rounded-lg border border-ink/20 px-3 py-1.5 text-sm hover:bg-ink/5" type="submit">Вставить секцию на эту страницу</button>'
        . '</form>'
        . '<form method="post" action="' . e($target) . '">' . csrfField()
        . '<input type="hidden" name="op" value="clear-clipboard">'
        . '<button class="inline-flex min-h-[44px] items-center rounded-lg px-3 py-1.5 text-sm text-bad hover:bg-bad/10" type="submit">Отменить копию</button>'
        . '</form>'
        . '</div></section>';
}

$sectionsCard = '<section class="rounded-lg border border-ink/10 bg-white p-4">'
    . '<h2 class="font-semibold">Блоки страницы</h2>'
    . '<p class="mt-1.5 text-sm text-ink/70">Порядок на странице — как в этом списке, сверху вниз.</p>'
    . '</section>'
    . partial('admin/pages-sections', ['sections' => $sections, 'target' => $target, 'kinds' => $kinds, 'version' => $editorialVersion]);

$tabs = partial('admin/page-tabs', ['tab' => $tab, 'base' => $target]);
$templateForm = partial('admin/page-template', [
    'pageId' => (string) $page['id'],
    'pageTitle' => (string) $page['title'],
    'pageDescription' => (string) $page['description'],
    'currentLayout' => pageLayoutPlan($page['layout'] ?? null)['layout'],
    'studioTemplates' => $studioTemplates,
    'back' => $target,
]);

$translationForm = partial('admin/page-translation', [
    'pageId' => (string) $page['id'],
    'target' => $target,
    'pageTitle' => (string) $page['title'],
    'pageDescription' => (string) $page['description'],
    'languages' => $languages,
    'translationLang' => $translationLang,
    'pageTranslation' => $pageTranslation,
    'sectionTranslations' => $sectionTranslations,
    'sections' => $sections,
]);

$body = $editorialPanel . $pageForm . $previewSection . $clipboardSection . $sectionsCard . $deleteForm;
if ($tab === 'seo') {
    $body = $seoForm;
} elseif ($tab === 'translate') {
    $body = $translationForm;
} elseif ($tab === 'template') {
    $body = $templateForm;
}

$alert = partial('admin/alert', ['title' => $alertTitle, 'reason' => $alertReason]);

/* @safe html */ echo adminShell('Страница «' . (string) $page['title'] . '»', $alert . $tabs . $body, $notice);
