<?php

declare(strict_types=1);

// Подвал: колонки пунктов читаются из базы (menuFooterSections), текст, логотип и копирайт — из
// настроек шапки/подвала (/admin/settings). Пустое меню день-1 печатает только брендовый ряд:
// колонок нет, заглушка не рисуется.
$footerSections = menuFooterSections();
$footerLogo = function_exists('siteSettingValue') ? siteSettingValue('footer_logo') : '';
$footerText = function_exists('siteSettingValue')
    ? siteSettingValue('footer_text')
    : (string) configValue('SITE_NAME', 'Школа') . ' — новости, курсы и объявления школы.';
$footerCopyright = function_exists('siteSettingValue')
    ? siteSettingValue('footer_copyright')
    : 'Сделано с котом и заботой о языке.';

// Вариант подвала задаёт число колонок меню. Колонки печатаются только для существующих
// разделов: вариант «без колонок» не рисует пустую сетку, а «компактный» не оставляет дыр.
$footerVariant = function_exists('siteSettingValue') ? siteSettingValue('footer_variant') : FOOTER_VARIANT_DEFAULT;
$plan = function_exists('footerPlan') ? footerPlan($footerVariant) : ['variant' => 'standard', 'columns' => 4, 'brand' => true];
$columns = $plan['columns'] > 0 ? array_slice($footerSections, 0, $plan['columns']) : [];
$elements = function_exists('siteBarElements') ? siteBarElements('footer') : SITE_BAR_DEFAULTS['footer'];
$showMenu = in_array('menu', $elements, true) && $columns !== [];
$showBrand = in_array('brand', $elements, true);
$showSearch = in_array('search', $elements, true)
    && function_exists('isAppActive') && isAppActive('news');
$showCart = in_array('cart', $elements, true)
    && function_exists('isAppActive') && isAppActive('commerce');
$showCopyright = in_array('copyright', $elements, true);
?>
<footer class="mt-12 border-t border-ink/10 bg-cream">
    <div class="mx-auto w-full max-w-5xl px-4 py-8 text-sm sm:px-6">
        <?php // Бренд стоит слева от колонок меню: на широком экране — отдельной колонкой, на узком — над меню.?>
        <div class="flex flex-col gap-4 sm:flex-row sm:items-start">
            <?php if ($showBrand): ?>
                <div class="flex shrink-0 flex-col items-start gap-2">
                    <?php if ($footerLogo !== ''): ?>
                        <img class="h-8 w-auto" src="<?= e($footerLogo) ?>" alt="" width="32" height="32">
                    <?php endif; ?>
                    <?php if ($footerText !== ''): ?>
                        <p><?= e($footerText) ?></p>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
            <?php if ($showMenu): ?>
                <div class="flex flex-1 flex-wrap gap-x-4 gap-y-2">
                    <?php foreach ($columns as $section): ?>
                        <div class="space-y-2">
                            <h2 class="font-semibold"><?= e((string) $section['title']) ?></h2>
                            <nav class="flex flex-col">
                                <?php foreach ($section['links'] as $link): ?>
                                    <a class="inline-flex min-h-[44px] items-center hover:underline" href="<?= e((string) $link['href']) ?>"<?php if ((bool) $link['blank']): ?> target="_blank" rel="noopener noreferrer"<?php endif; ?>><?= e((string) $link['label']) ?></a>
                                <?php endforeach; ?>
                            </nav>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
        <div class="mt-4 flex flex-col gap-4 sm:flex-row sm:items-center">
            <?php foreach ($elements as $element): ?>
                <?php if ($element === 'brand') {
                    continue;
                } ?>
                <?php if ($element === 'links'): ?>
                    <?= partial('partials/bar-links', ['classes' => '']) /* @safe html */ ?>
                <?php elseif ($element === 'languages'): ?>
                    <?= partial('partials/bar-languages', ['classes' => '']) /* @safe html */ ?>
                <?php elseif ($element === 'search' && $showSearch): ?>
                    <div class="w-full sm:w-auto sm:flex-1"><?= partial('partials/header-search') /* @safe html */ ?></div>
                <?php elseif ($element === 'cart' && $showCart): ?>
                    <?= partial('partials/header-cart') /* @safe html */ ?>
                <?php endif; ?>
            <?php endforeach; ?>
        </div>
    </div>
    <?php if ($showCopyright && $footerCopyright !== ''): ?>
        <div class="pb-6 text-center text-xs text-ink/70"><?= e($footerCopyright) ?></div>
    <?php endif; ?>
</footer>
