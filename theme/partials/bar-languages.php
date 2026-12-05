<?php

declare(strict_types=1);

/** @var string $classes дополнительные классы контейнера */

$links = function_exists('localizationSwitchLinks') ? localizationSwitchLinks() : [];
$classes = (string) ($classes ?? '');
?>
<?php if (count($links) > 1): ?>
    <nav class="flex flex-wrap items-center gap-2 <?= e($classes) ?>" aria-label="<?= e(loc('language', 'Язык')) ?>">
        <?php foreach ($links as $link): ?>
            <?php if ($link['current']): ?>
                <span class="inline-flex min-h-[44px] items-center rounded-lg px-2 text-sm font-medium" aria-current="page"><?= e($link['label']) ?></span>
            <?php else: ?>
                <a class="inline-flex min-h-[44px] items-center rounded-lg px-2 text-sm text-ink/70 hover:underline" href="<?= e($link['href']) ?>"><?= e($link['label']) ?></a>
            <?php endif; ?>
        <?php endforeach; ?>
    </nav>
<?php endif; ?>
