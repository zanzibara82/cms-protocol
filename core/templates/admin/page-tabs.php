<?php

declare(strict_types=1);

/** @var string $tab */
/** @var string $base адрес редактора: страница или главная */

// Вкладки редактора страницы — тот же приём, что на экране «Меню»: активная подсвечена,
// адрес вкладки живёт в query, и переключение работает без JavaScript.
$link = static function (string $href, string $label, bool $active): string {
    $class = $active
        ? 'inline-flex min-h-[44px] items-center rounded-lg bg-ink px-3 py-2 text-sm font-medium text-cream'
        : 'inline-flex min-h-[44px] items-center rounded-lg px-3 py-2 text-sm font-medium text-ink/70 hover:bg-ink/5';
    $aria = $active ? ' aria-current="page"' : '';

    return '<li><a class="' . $class . '" href="' . e($href) . '"' . $aria . '>' . e($label) . '</a></li>';
};

$content = '<nav aria-label="Вкладки страницы"><ul class="flex flex-wrap gap-2">'
    . $link($base, 'Страница', $tab === 'content')
    . $link($base . '?tab=seo', 'SEO', $tab === 'seo')
    . $link($base . '?tab=translate', 'Перевод', $tab === 'translate')
    . $link($base . '?tab=template', 'Шаблон', $tab === 'template')
    . '</ul></nav>';

/* @safe html */ echo $content;
