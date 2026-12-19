<?php

declare(strict_types=1);

// Каркас темы «Лендинг». Главное отличие от встроенного: `main` не ограничен по ширине и не
// добавляет боковых и вертикальных полей — секции сами ставят контейнеры, а полноширинные
// подложки (картинка, видео, цветная полоса) доходят до самых краёв экрана. Это касается и
// главной: coreHome() не передаёт макет, поэтому оболочка остаётся `w-full` при любом из них.
//
// Шапка и подвал, как и в других темах, управляются флагами pageLayoutPlan(): макеты `landing`
// и `blank` снимают обвязку, остальные оставляют её по описанию ядра.
//
// Страницы приложений и служебные экраны (новости, магазин, доска, вход, ошибки) рассчитаны
// на контейнер встроенного каркаса: у секций страниц он свой в каждом шаблоне, а у этих
// шаблонов своего контейнера нет. Поэтому для них внутри `main` печатается ограничитель
// ширины — иначе в теме «Лендинг» они прилипают к левому краю экрана.
/** @var string $title */
/** @var string $description */
/** @var string $content */
/** @var string $head */
/** @var string $footer */
/** @var bool $noindex */
/** @var string $robots */
/** @var bool $chrome сайтовая обвязка: установщик рисует каркас без шапки и подвала */
/** @var string $layout макет страницы */

$plan = pageLayoutPlan($layout ?? PAGE_LAYOUT_DEFAULT);
$showHeader = $chrome && $plan['header'];
$showFooter = $chrome && $plan['footer'];
$variant = (string) ($themeLayoutVariant ?? '');
$templateName = (string) ($template ?? '');
$ownContainerTemplates = ['page', 'home', 'content-type', 'content-entry'];
$wrapContent = !$plan['blank'] && !in_array($templateName, $ownContainerTemplates, true);
// Установщик рисует каркас до появления таблиц опций: чтение оформления уронило бы экран
// шага 1 в 500, поэтому там всегда цвет по умолчанию (та же защита, что у siteFaviconHref()).
$themeColor = !defined('SETUP_FLOW') && function_exists('designSystemCurrent')
    ? (string) (designSystemCurrent()['colors']['paper'] ?? '#fdf6ec')
    : '#fdf6ec';
?>
<!doctype html>
<html lang="<?= e(localizationCurrent()) ?>">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="<?= e($themeColor) ?>">
    <title><?= e($title) ?></title>
    <?php if ($description !== ''): ?>
        <meta name="description" content="<?= e($description) ?>">
    <?php endif; ?>
    <?php if ($noindex || $robots !== ''): ?>
        <meta name="robots" content="<?= e($robots !== '' ? $robots : 'noindex, nofollow') ?>">
    <?php endif; ?>
    <link rel="stylesheet" href="/assets/app.css">
    <link rel="icon" href="<?= e(siteFaviconHref()) ?>" type="image/png">
    <?php if ($chrome): ?>
        <link rel="alternate" type="application/rss+xml" title="RSS" href="/feed.xml">
        <link rel="alternate" type="application/atom+xml" title="Atom" href="/feed.atom">
    <?php endif; ?>
    <?= $head /* @safe html */ ?>
</head>
<body class="min-h-screen bg-paper text-ink antialiased"<?php if ($variant === 'landing'): ?> data-theme-layout="landing"<?php endif; ?>>
<a class="sr-only focus:not-sr-only focus:absolute focus:z-50 focus:bg-white focus:px-4 focus:py-2" href="#main"><?= e(loc('skip', 'К содержимому')) ?></a>
<?php if ($showHeader): ?><?= partial('partials/header') /* @safe html */ ?><?php endif; ?>
<main id="main" class="w-full">
    <?php if ($wrapContent): ?>
        <div class="mx-auto w-full max-w-5xl px-4 py-8 sm:px-6">
            <?= $content /* @safe html */ ?>
        </div>
    <?php else: ?>
        <?= $content /* @safe html */ ?>
    <?php endif; ?>
</main>
<?php if ($showFooter): ?><?= partial('partials/footer') /* @safe html */ ?><?php endif; ?>
<?= $footer /* @safe html */ ?>
</body>
</html>
