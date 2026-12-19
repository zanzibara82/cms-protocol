<?php

declare(strict_types=1);

/** @var array<string, mixed> $section */

// Полоса-обращение в теме «Лендинг»: светлая подложка на всю ширину, текст по центру.
// Примечание печатается отдельной плашкой — короткие факты и условия читаются сразу.
$anchor = (string) $section['anchor'];
$badge = trim((string) $section['badge']);
$title = trim((string) $section['title']);
$paragraphs = pagesParagraphs((string) $section['lead_text']);
$note = trim((string) $section['note']);
?>
<section class="w-full bg-cream py-16 sm:py-24"<?php if ($anchor !== ''): ?> id="<?= e($anchor) ?>"<?php endif; ?>>
    <?= partial('partials/section-open', ['section' => $section, 'align' => 'text-center']) ?>
        <?php if ($badge !== ''): ?>
            <p class="text-sm font-semibold uppercase tracking-widest text-ink/70"><?= textHtml($badge) ?></p>
        <?php endif; ?>
        <?php if ($title !== ''): ?>
            <h2 class="mt-3 text-3xl font-bold leading-tight tracking-tight sm:text-4xl lg:text-5xl"><?= textHtml($title) ?></h2>
        <?php endif; ?>
        <?php foreach ($paragraphs as $paragraph): ?>
            <p class="mx-auto mt-5 max-w-3xl text-lg leading-relaxed text-ink/70"><?= textHtml($paragraph) ?></p>
        <?php endforeach; ?>
        <?php if ($note !== ''): ?>
            <p class="mt-7 inline-block rounded-full border border-ink/10 bg-paper px-5 py-2.5 text-sm font-semibold text-ink/75"><?= textHtml($note) ?></p>
        <?php endif; ?>
    </div>
</section>
