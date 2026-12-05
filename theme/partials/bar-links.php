<?php

declare(strict_types=1);

/** @var string $classes дополнительные классы контейнера */

$links = function_exists('siteLinks') ? siteLinks() : [];
$classes = (string) ($classes ?? '');
?>
<?php if ($links !== []): ?>
    <ul class="flex flex-wrap gap-3 <?= e($classes) ?>">
        <?php foreach ($links as $link): ?>
            <li>
                <a class="inline-flex min-h-[44px] items-center hover:underline" href="<?= e($link['href']) ?>"<?php if ($link['blank']): ?> target="_blank" rel="noopener noreferrer"<?php endif; ?>><?= e($link['label']) ?></a>
            </li>
        <?php endforeach; ?>
    </ul>
<?php endif; ?>
