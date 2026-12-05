<?php

declare(strict_types=1);

$user = function_exists('currentUser') ? currentUser() : null;
// Текст и логотип шапки правятся на /admin/settings; пустая опция — знак сайта без подписи.
$headerLogo = function_exists('siteSettingValue') ? siteSettingValue('header_logo') : '';
$headerText = function_exists('siteSettingValue') ? siteSettingValue('header_text') : (string) configValue('SITE_NAME', 'Школа');

// Вариант шапки — набор флагов, а не отдельный шаблон: полоса одна, меняется раскладка и состав.
// Значение пришло из опции, поэтому проверяется правилом headerPlan(), а не доверяется как есть.
$headerVariant = function_exists('siteSettingValue') ? siteSettingValue('header_variant') : HEADER_VARIANT_DEFAULT;
$plan = function_exists('headerPlan')
    ? headerPlan($headerVariant)
    : ['variant' => 'standard', 'menu' => true, 'centered' => false, 'top' => false];

$centered = $plan['centered'];
$top = $plan['top'];
// Верхняя полоса: подпись сайта мелким кеглем над шапкой. Пустой текст полосу не рисует —
// иначе шапка обрастала бы пустой рамкой на свежем сайте.
$topline = function_exists('siteSettingValue') ? siteSettingValue('footer_copyright') : '';
$sticky = function_exists('siteSettingValue') && siteSettingValue('menu_sticky') === '1';
$headerClass = 'border-b border-ink/10 bg-cream' . ($sticky ? ' sticky top-0 z-30' : '');

// Состав полосы задаётся на /admin/menu. Элементы раздела показываются только если он установлен.
$elements = function_exists('siteBarElements') ? siteBarElements('header') : SITE_BAR_DEFAULTS['header'];
$showMenu = $plan['menu'] && in_array('menu', $elements, true);
$showSearch = in_array('search', $elements, true)
    && function_exists('isAppActive') && isAppActive('news');
$showCart = in_array('cart', $elements, true)
    && function_exists('isAppActive') && isAppActive('commerce');

// Строка шапки: состав и раскладка зависят от варианта, но собирается всё через партиалы.
// Прямые переменные с разметкой здесь не печатаются — страж экранирования разрешает под
// пометкой только агрегаторы и вызовы partial().
$rowClass = 'mx-auto flex w-full max-w-5xl flex-wrap items-center gap-3 px-4 py-3 sm:px-6' . ($centered ? ' justify-center' : '');
?>
<header class="<?= e($headerClass) ?>">
    <?php if ($top && $topline !== ''): ?>
        <div class="border-b border-ink/10 bg-ink/5">
            <div class="mx-auto w-full max-w-5xl px-4 py-1 text-xs text-ink/70 sm:px-6"><?= e($topline) ?></div>
        </div>
    <?php endif; ?>
    <div class="<?= e($rowClass) ?>">
        <?php foreach ($elements as $element): ?>
            <?php if ($element === 'brand'): ?>
                <?= partial('partials/header-brand', ['logo' => $headerLogo, 'text' => $headerText]) /* @safe html */ ?>
            <?php elseif ($element === 'search' && $showSearch): ?>
                <div class="w-full sm:w-auto sm:flex-1"><?= partial('partials/header-search') /* @safe html */ ?></div>
            <?php elseif ($element === 'cart' && $showCart): ?>
                <?= partial('partials/header-cart') /* @safe html */ ?>
            <?php elseif ($element === 'menu' && $showMenu): ?>
                <div class="<?= e($centered ? 'w-full' : '') ?>"><?= partial('partials/header-menu', ['centered' => $centered]) /* @safe html */ ?></div>
            <?php elseif ($element === 'account'): ?>
                <?= partial('partials/header-account', ['centered' => $centered]) /* @safe html */ ?>
            <?php elseif ($element === 'links'): ?>
                <?= partial('partials/bar-links', ['classes' => 'ml-auto']) /* @safe html */ ?>
            <?php elseif ($element === 'languages'): ?>
                <?= partial('partials/bar-languages', ['classes' => 'ml-auto']) /* @safe html */ ?>
            <?php endif; ?>
        <?php endforeach; ?>
    </div>
</header>
