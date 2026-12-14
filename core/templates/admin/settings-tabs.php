<?php

declare(strict_types=1);

/**
 * Вкладки раздела «Настройки». Сводка и безопасность живут здесь же, а не в общем списке
 * разделов: это те же настройки сайта, только другие их стороны.
 *
 * @var string $active site|ai|summary|security|profile
 */

$link = static function (string $href, string $label, bool $current): string {
    $class = $current
        ? 'inline-flex min-h-[44px] items-center rounded-lg bg-ink px-3 py-2 text-sm font-medium text-cream'
        : 'inline-flex min-h-[44px] items-center rounded-lg px-3 py-2 text-sm font-medium text-ink/70 hover:bg-ink/5';

    return '<li><a class="' . $class . '" href="' . e($href) . '"'
        . ($current ? ' aria-current="page"' : '') . '>' . e($label) . '</a></li>';
};

$content = '<nav aria-label="Вкладки настроек"><ul class="flex flex-wrap gap-2">'
    . $link('/admin', 'Сводка', $active === 'summary')
    . $link('/admin/settings', 'Сайт', $active === 'site')
    . $link('/admin/settings?tab=ai', 'ИИ', $active === 'ai')
    . $link('/admin/security', 'Безопасность', $active === 'security')
    . $link('/admin/profile', 'Профиль', $active === 'profile')
    . '</ul></nav>';

/* @safe html */ echo $content;
