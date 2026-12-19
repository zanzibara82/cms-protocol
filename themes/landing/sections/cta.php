<?php

declare(strict_types=1);

/** @var array<string, mixed> $section */

// Призыв к действию в теме «Лендинг»: тёмная секция с мягким свечением и двумя кнопками.
// Первая кнопка светлая, вторая — контурная; зона нажатия у обеих не меньше 44 px.
$buttons = pagesButtonsOf($section['buttons'] ?? null);
$anchor = (string) $section['anchor'];
$badge = trim((string) $section['badge']);
$title = trim((string) $section['title']);
$paragraphs = pagesParagraphs((string) $section['lead_text']);
$primaryButton = 'inline-flex min-h-[44px] items-center justify-center rounded-full bg-cream px-6 py-3 font-semibold text-ink shadow-lg shadow-black/20 transition hover:-translate-y-0.5 hover:bg-cream/90';
$secondaryButton = 'inline-flex min-h-[44px] items-center justify-center rounded-full border border-cream/30 bg-cream/5 px-6 py-3 font-semibold text-cream backdrop-blur transition hover:-translate-y-0.5 hover:bg-cream/10';
?>
<section class="relative w-full overflow-hidden bg-ink py-20 text-cream sm:py-28"<?php if ($anchor !== ''): ?> id="<?= e($anchor) ?>"<?php endif; ?>>
    <div class="landing-grid pointer-events-none absolute inset-0" aria-hidden="true"></div>
    <div class="pointer-events-none absolute -left-24 top-0 h-80 w-80 rounded-full bg-accent/25 blur-3xl" aria-hidden="true"></div>
    <div class="pointer-events-none absolute -right-24 bottom-0 h-80 w-80 rounded-full bg-cream/10 blur-3xl" aria-hidden="true"></div>
    <div class="relative">
        <?= partial('partials/section-open', ['section' => $section, 'align' => 'text-center']) ?>
            <?php if ($badge !== ''): ?>
                <p class="inline-flex items-center gap-2 rounded-full border border-cream/15 bg-cream/5 px-4 py-1.5 text-xs font-bold uppercase tracking-[0.18em] text-cream/75">
                    <span class="size-1.5 rounded-full bg-accent" aria-hidden="true"></span>
                    <?= textHtml($badge) ?>
                </p>
            <?php endif; ?>
            <?php if ($title !== ''): ?>
                <h2 class="mx-auto mt-5 max-w-3xl text-3xl font-bold leading-[1.08] tracking-tight sm:text-4xl lg:text-5xl"><?= textHtml($title) ?></h2>
            <?php endif; ?>
            <?php foreach ($paragraphs as $paragraph): ?>
                <p class="mx-auto mt-5 max-w-2xl text-lg leading-relaxed text-cream/75"><?= textHtml($paragraph) ?></p>
            <?php endforeach; ?>
            <?php if ($buttons !== []): ?>
                <div class="mt-9 flex flex-wrap justify-center gap-3">
                    <?php foreach ($buttons as $index => $button): ?>
                        <?php $buttonClass = $index === 0 ? $primaryButton : $secondaryButton; ?>
                        <a class="<?= e($buttonClass) ?>" href="<?= e($button['href']) ?>"<?php if ($button['blank']): ?> target="_blank" rel="noopener noreferrer"<?php endif; ?>><?= textHtml($button['label']) ?></a>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>
</section>
