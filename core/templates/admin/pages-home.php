<?php

declare(strict_types=1);

/** @var string $notice */
/** @var string $alertTitle */
/** @var string $alertReason */
/** @var list<array{kind: string, name: string}> $kinds */
/** @var list<array<string, mixed>> $sections */
/** @var array<string, string> $pageSeo */
/** @var string $tab */
/** @var list<array{code: string, label: string}> $languages */
/** @var string $translationLang */
/** @var array<string, string> $pageTranslation */
/** @var array<string, array<string, string>> $sectionTranslations */
/** @var list<array{id: string, title: string, description: string, sections: int}> $studioTemplates */
/** @var array{label: string, updated_at: string, section: array<string, mixed>}|null $clipboard */
/** @var int $editorialVersion */

// Блоки главной: секции живут с page_id = '' и рисуются на «/» без строки страницы.
$sectionsCard = '<h2 class="sr-only">Блоки страницы</h2>' . partial('admin/pages-sections', ['sections' => $sections, 'target' => '/admin/pages/home', 'kinds' => $kinds, 'version' => $editorialVersion]);

$seoForm = partial('admin/page-seo', [
    'seo' => $pageSeo,
    'target' => '/admin/pages/home',
    'version' => $editorialVersion,
    'pageTitle' => (string) configValue('SITE_NAME', 'Школа'),
    'pageDescription' => 'Новости, курсы и объявления школы английского языка.',
]);

$clipboardCard = '';

if ($clipboard !== null) {
    $clipboardCard = '<section class="rounded-lg border border-ink/10 bg-white p-4">'
        . '<h2 class="font-semibold">Буфер обмена</h2>'
        . '<p class="mt-1.5 text-sm text-ink/70">Скопирована секция «' . e((string) $clipboard['label']) . '» ('
        . e(formatRuDateTime(fromDb((string) $clipboard['updated_at']))) . ').</p>'
        . '<div class="mt-3 flex flex-wrap items-center gap-2">'
        . '<form method="post" action="/admin/pages/home">' . csrfField()
        . '<input type="hidden" name="op" value="paste-section">'
        . '<button class="inline-flex min-h-[44px] items-center rounded-lg border border-ink/20 px-3 py-1.5 text-sm hover:bg-ink/5" type="submit">Вставить секцию на главную</button>'
        . '</form>'
        . '<form method="post" action="/admin/pages/home">' . csrfField()
        . '<input type="hidden" name="op" value="clear-clipboard">'
        . '<button class="inline-flex min-h-[44px] items-center rounded-lg px-3 py-1.5 text-sm text-bad hover:bg-bad/10" type="submit">Отменить копию</button>'
        . '</form>'
        . '</div></section>';
}

$tabs = partial('admin/page-tabs', ['tab' => $tab, 'base' => '/admin/pages/home']);
$templateForm = partial('admin/page-template', [
    'pageId' => PAGES_HOME_ID,
    'pageTitle' => (string) configValue('SITE_NAME', 'Школа'),
    'pageDescription' => 'Новости, курсы и объявления школы английского языка.',
    'currentLayout' => PAGE_LAYOUT_DEFAULT,
    'studioTemplates' => $studioTemplates,
    'back' => '/admin/pages/home',
]);

$translationForm = partial('admin/page-translation', [
    'pageId' => PAGES_HOME_ID,
    'target' => '/admin/pages/home',
    'pageTitle' => (string) configValue('SITE_NAME', 'Школа'),
    'pageDescription' => 'Новости, курсы и объявления школы английского языка.',
    'languages' => $languages,
    'translationLang' => $translationLang,
    'pageTranslation' => $pageTranslation,
    'sectionTranslations' => $sectionTranslations,
    'sections' => $sections,
]);

$body = $clipboardCard . $sectionsCard;
if ($tab === 'seo') {
    $body = $seoForm;
} elseif ($tab === 'translate') {
    $body = $translationForm;
} elseif ($tab === 'template') {
    $body = $templateForm;
}

$alert = partial('admin/alert', ['title' => $alertTitle, 'reason' => $alertReason]);

/* @safe html */ echo adminShell('Блоки главной', $alert . $tabs . $body, $notice);
