<?php

declare(strict_types=1);

/** @var array<string, mixed> $section */

// Призыв к действию в теме «Лендинг»: тёмная полноширинная полоса с мягким акцентом.
// Первая кнопка кремовая, остальные — контурные; обе несут зону нажатия 44 px.
$buttons = pagesButtonsOf($section['buttons'] ?? null);
$anchor = (string) $section['anchor'];
$primaryButton = 'inline-flex min-h-[44px] items-center justify-center rounded-full bg-cream px-6 py-3 font-semibold text-ink hover:bg-cream/90';
$secondaryButton = 'inline-flex min-h-[44px] items-center justify-center rounded-full border border-cream/40 px-6 py-3 font-semibold text-cream hover:bg-cream/10';
?>
<section class="relative w-full overflow-hidden bg-ink py-20 text-cream sm:py-28"<?php if ($anchor !== ''): ?> id="<?= e($anchor) ?>"<?php endif; ?>>
    <div class="pointer-events-none absolute -left-24 top-0 h-72 w-72 rounded-full bg-accent/20 blur-3xl" aria-hidden="true"></div>
    <div class="pointer-events-none absolute -right-24 bottom-0 h-72 w-72 rounded-full bg-cream/10 blur-3xl" aria-hidden="true"></div>
    <div class="relative">
        <?= partial('partials/section-open', ['section' => $section, 'align' => 'text-center']) ?>
            <?php if ((string) $section['badge'] !== ''): ?>
                <p class="text-sm font-semibold uppercase tracking-widest text-cream/60"><?= textHtml((string) $section['badge']) ?></p>
            <?php endif; ?>
            <?php if ((string) $section['title'] !== ''): ?>
                <h2 class="mt-3 text-3xl font-bold leading-tight sm:text-4xl lg:text-5xl"><?= textHtml((string) $section['title']) ?></h2>
            <?php endif; ?>
            <?php foreach (pagesParagraphs((string) $section['lead_text']) as $paragraph): ?>
                <p class="mx-auto mt-5 max-w-2xl text-lg leading-relaxed text-cream/75"><?= textHtml($paragraph) ?></p>
            <?php endforeach; ?>
            <?php if ($buttons !== []): ?>
                <div class="mt-8 flex flex-wrap justify-center gap-3">
                    <?php foreach ($buttons as $index => $button): ?>
                        <?php $buttonClass = $index === 0 ? $primaryButton : $secondaryButton; ?>
                        <a class="<?= e($buttonClass) ?>" href="<?= e($button['href']) ?>"<?php if ($button['blank']): ?> target="_blank" rel="noopener noreferrer"<?php endif; ?>><?= textHtml($button['label']) ?></a>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>
</section>
