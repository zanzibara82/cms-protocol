<?php

declare(strict_types=1);

/** @var array<string, mixed> $section */

// Полоса-обращение: светлая подложка отделяет блок от соседних секций, текст по центру.
// Шапку рисует сам: центрированная вёрстка у общего частичного не предусмотрена.
$anchor = (string) $section['anchor'];
$note = (string) $section['note'];
?>
<section class="bg-ink/5 py-12"<?php if ($anchor !== ''): ?> id="<?= e($anchor) ?>"<?php endif; ?>>
    <?= partial('partials/section-open', ['section' => $section, 'align' => 'text-center']) ?>
        <?php if ((string) $section['badge'] !== ''): ?>
            <p class="text-sm font-semibold uppercase tracking-wide text-ink/70"><?= textHtml((string) $section['badge']) ?></p>
        <?php endif; ?>
        <?php if ((string) $section['title'] !== ''): ?>
            <h2 class="mt-2 text-2xl font-bold sm:text-3xl"><?= textHtml((string) $section['title']) ?></h2>
        <?php endif; ?>
        <?php foreach (pagesParagraphs((string) $section['lead_text']) as $paragraph): ?>
            <p class="mx-auto mt-4 max-w-2xl text-ink/80"><?= textHtml($paragraph) ?></p>
        <?php endforeach; ?>
        <?php if ($note !== ''): ?>
            <p class="mt-6 text-sm text-ink/70"><?= textHtml($note) ?></p>
        <?php endif; ?>
    </div>
</section>
