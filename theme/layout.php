<?php

declare(strict_types=1);

/** @var string $title */
/** @var string $description */
/** @var string $content */
/** @var string $head */
/** @var string $footer */
/** @var bool $noindex */
/** @var string $robots */
/** @var bool $chrome сайтовая обвязка: установщик рисует каркас без шапки и подвала */
/** @var string $layout макет страницы: default, landing, blank, no-header, no-footer, wide, sidebar-* */

// Макет управляет обвязкой: шапка, подвал и боковые панели — флаги описания, а не имена макетов
// в шаблоне. Новый макет добавляется строкой в перечень (core/page-layout.php), каркас не меняется.
// $chrome = false (установщик) сильнее макета: у установщика нет ни меню, ни настроек сайта.
$plan = pageLayoutPlan($layout ?? PAGE_LAYOUT_DEFAULT);
$showHeader = $chrome && $plan['header'];
$showFooter = $chrome && $plan['footer'];
$sidebar = $plan['sidebar'];
// Боковая панель печатается только если тема объявила поддержку: у темы без partials/sidebar
// пустой aside был бы дырой в вёрстке. Встроенная тема поддерживает её всегда.
$hasSidebar = $sidebar !== 'none' && (!function_exists('themeSupports') || themeSupports('sidebar'));
// Установщик рисует каркас до появления таблиц опций: чтение оформления уронило бы экран
// шага 1 в 500, поэтому там всегда цвет по умолчанию (та же защита, что у siteFaviconHref()).
$themeColor = !defined('SETUP_FLOW') && function_exists('designSystemCurrent')
    ? (string) (designSystemCurrent()['colors']['paper'] ?? '#fdf6ec')
    : '#fdf6ec';

// Сетка и контейнер каркаса. Классы живут здесь, в теме, а не в ядре: сборка стилей читает
// только каталоги разметки, и класс, написанный в core/, не попал бы в артефакт.
$shell = match (true) {
    $plan['blank'] => 'w-full',
    $plan['layout'] === 'wide' => 'mx-auto w-full max-w-6xl px-4 py-8 sm:px-6',
    $hasSidebar => 'mx-auto grid w-full max-w-5xl gap-6 px-4 py-8 sm:px-6 lg:grid-cols-[16rem_minmax(0,1fr)]',
    default => 'mx-auto w-full max-w-5xl px-4 py-8 sm:px-6',
};

// Сайдбар — не отдельный вид контента, а колонка каркаса: его наполняет меню раздела, если оно
// есть. Пустая колонка не печатается: страница без навигации не обрастает пустой рамкой.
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
<body class="min-h-screen bg-paper text-ink antialiased">
<a class="sr-only focus:not-sr-only focus:absolute focus:z-50 focus:bg-white focus:px-4 focus:py-2" href="#main"><?= e(loc('skip', 'К содержимому')) ?></a>
<?php if ($showHeader): ?><?= partial('partials/header') /* @safe html */ ?><?php endif; ?>
<main id="main" class="<?= e($shell) ?>">
    <?php if ($hasSidebar): ?>
        <?php if ($sidebar === 'left' || $sidebar === 'both'): ?>
            <aside class="min-w-0"><?= partial('partials/sidebar') /* @safe html */ ?></aside>
        <?php endif; ?>
        <div class="min-w-0"><?= $content /* @safe html */ ?></div>
        <?php if ($sidebar === 'right' || $sidebar === 'both'): ?>
            <aside class="min-w-0"><?= partial('partials/sidebar') /* @safe html */ ?></aside>
        <?php endif; ?>
    <?php else: ?>
        <?= $content /* @safe html */ ?>
    <?php endif; ?>
</main>
<?php if ($showFooter): ?><?= partial('partials/footer') /* @safe html */ ?><?php endif; ?>
<?= $footer /* @safe html */ ?>
</body>
</html>
