<?php

declare(strict_types=1);

/** @var array<string, mixed> $section */
/** @var string $tag */

// Общая шапка секций темы «Лендинг»: надзаголовок, заголовок и абзацы лида. Крупнее встроенной,
// чтобы полноширинные блоки читались с большого экрана; пустые поля по-прежнему не печатаются.
$tag = (string) ($tag ?? 'h2');
?>
<?php if ((string) $section['badge'] !== ''): ?>
    <p class="text-sm font-semibold uppercase tracking-widest text-ink/70"><?= textHtml((string) $section['badge']) ?></p>
<?php endif; ?>
<?php if ((string) $section['title'] !== ''): ?>
    <<?= e($tag) ?> class="mt-3 text-3xl font-bold leading-tight tracking-tight sm:text-4xl"><?= textHtml((string) $section['title']) ?></<?= e($tag) ?>>
<?php endif; ?>
<?php foreach (pagesParagraphs((string) $section['lead_text']) as $paragraph): ?>
    <p class="mt-4 max-w-3xl text-lg leading-relaxed text-ink/70"><?= textHtml($paragraph) ?></p>
<?php endforeach; ?>
