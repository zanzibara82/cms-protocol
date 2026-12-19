<?php

declare(strict_types=1);

/** @var array<string, mixed> $section */

// Светлая полоса темы «Лендинг»: вступление по центру, текст ограничен читаемой шириной.
// Примечание остаётся отдельной пилюлей под лидом, а фон получает мягкую сетку из CSS.
$anchor = (string) $section['anchor'];
$badge = trim((string) $section['badge']);
$title = trim((string) $section['title']);
$paragraphs = pagesParagraphs((string) $section['lead_text']);
$note = trim((string) $section['note']);
?>
<section class="relative w-full overflow-hidden bg-cream py-20 sm:py-28"<?php if ($anchor !== ''): ?> id="<?= e($anchor) ?>"<?php endif; ?>>
    <div class="landing-soft-grid pointer-events-none absolute inset-0" aria-hidden="true"></div>
    <div class="relative">
        <?= partial('partials/section-open', ['section' => $section, 'align' => 'text-center']) ?>
            <?php if ($badge !== ''): ?>
                <p class="inline-flex items-center gap-2 rounded-full border border-accent/20 bg-accent/10 px-4 py-1.5 text-xs font-bold uppercase tracking-[0.18em] text-accent">
                    <span class="size-1.5 rounded-full bg-accent" aria-hidden="true"></span>
                    <?= textHtml($badge) ?>
                </p>
            <?php endif; ?>
            <?php if ($title !== ''): ?>
                <h2 class="mt-5 text-3xl font-bold leading-[1.08] tracking-tight sm:text-4xl lg:text-5xl"><?= textHtml($title) ?></h2>
            <?php endif; ?>
            <?php foreach ($paragraphs as $paragraph): ?>
                <p class="mx-auto mt-6 max-w-3xl text-lg leading-relaxed text-ink/70"><?= textHtml($paragraph) ?></p>
            <?php endforeach; ?>
            <?php if ($note !== ''): ?>
                <p class="mt-8 inline-flex items-center rounded-full border border-ink/10 bg-paper px-5 py-2.5 text-sm font-semibold text-ink/75 shadow-sm"><?= textHtml($note) ?></p>
            <?php endif; ?>
        </div>
    </div>
</section>
