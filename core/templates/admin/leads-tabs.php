<?php

declare(strict_types=1);

/** Вкладки раздела «Заявки»: обращения с форм и согласия на обработку данных. */

/** @var string $active leads|consents */

$link = static function (string $href, string $label, bool $current): string {
    $class = $current
        ? 'inline-flex min-h-[44px] items-center rounded-lg bg-ink px-3 py-2 text-sm font-medium text-cream'
        : 'inline-flex min-h-[44px] items-center rounded-lg px-3 py-2 text-sm font-medium text-ink/70 hover:bg-ink/5';

    return '<li><a class="' . $class . '" href="' . e($href) . '"'
        . ($current ? ' aria-current="page"' : '') . '>' . e($label) . '</a></li>';
};

$content = '<nav aria-label="Вкладки заявок"><ul class="flex flex-wrap gap-2">'
    . $link('/admin/leads', 'Заявки', $active === 'leads')
    . $link('/admin/consents', 'Согласия', $active === 'consents')
    . '</ul></nav>';

/* @safe html */ echo $content;
