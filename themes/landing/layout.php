<?php

declare(strict_types=1);

// Каркас темы «Лендинг». Главное отличие от встроенного: `main` не ограничен по ширине и не
// добавляет боковых и вертикальных полей — секции сами ставят контейнеры, а полноширинные
// подложки (картинка, видео, цветная полоса) доходят до самых краёв экрана. Это касается и
// главной: coreHome() не передаёт макет, поэтому оболочка остаётся `w-full` при любом из них.
//
// Шапка и подвал, как и в других темах, управляются флагами pageLayoutPlan(): макеты `landing`
// и `blank` снимают обвязку, остальные оставляют её по описанию ядра.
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
?>
<!doctype html>
<html lang="<?= e(localizationCurrent()) ?>">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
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
    <?= $content /* @safe html */ ?>
</main>
<?php if ($showFooter): ?><?= partial('partials/footer') /* @safe html */ ?><?php endif; ?>
<?= $footer /* @safe html */ ?>
</body>
</html>
