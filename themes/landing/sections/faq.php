<?php

declare(strict_types=1);

/** @var array<string, mixed> $section */

// Вопросы и ответы в теме «Лендинг»: нативные details/summary для собственного перехода,
// вопросы открываются без скрипта. Разметка FAQPage уезжает в <head> через pagesHeadFragment().
$items = array_values(array_filter(
    pagesItemsOf($section['items'] ?? null),
    static fn (array $row): bool => trim((string) ($row['title'] ?? '')) !== ''
));
$anchor = (string) $section['anchor'];
$badge = trim((string) $section['badge']);
$title = trim((string) $section['title']);
$paragraphs = pagesParagraphs((string) $section['lead_text']);
?>
<section class="relative w-full overflow-hidden bg-cream py-20 sm:py-28"<?php if ($anchor !== ''): ?> id="<?= e($anchor) ?>"<?php endif; ?>>
    <div class="landing-soft-grid pointer-events-none absolute inset-0" aria-hidden="true"></div>
    <div class="relative">
        <?= partial('partials/section-open', ['section' => $section]) ?>
            <div class="max-w-3xl">
                <?php if ($badge !== ''): ?>
                    <p class="inline-flex items-center gap-2 rounded-full border border-accent/20 bg-accent/10 px-4 py-1.5 text-xs font-bold uppercase tracking-[0.18em] text-accent">
                        <span class="size-1.5 rounded-full bg-accent" aria-hidden="true"></span>
                        <?= textHtml($badge) ?>
                    </p>
                <?php endif; ?>
                <?php if ($title !== ''): ?>
                    <h2 class="mt-5 text-3xl font-bold leading-[1.08] tracking-tight sm:text-4xl lg:text-[2.65rem]"><?= textHtml($title) ?></h2>
                <?php endif; ?>
                <?php foreach ($paragraphs as $paragraph): ?>
                    <p class="mt-5 text-lg leading-relaxed text-ink/70"><?= textHtml($paragraph) ?></p>
                <?php endforeach; ?>
            </div>
            <?php if ($items !== []): ?>
                <?php pagesHeadFragment(pagesFaqLd($items)); ?>
                <div class="mt-10 grid gap-3 lg:grid-cols-2 lg:items-start">
                    <?php foreach ($items as $row): ?>
                        <?php $answer = trim((string) ($row['text'] ?? '')); ?>
                        <details class="group rounded-2xl border border-ink/10 bg-paper px-5 transition open:border-accent/30 open:shadow-md open:shadow-ink/5 sm:px-6">
                            <summary class="faq-summary flex min-h-[44px] cursor-pointer items-center justify-between gap-4 py-4 text-left text-base font-bold tracking-tight sm:text-lg">
                                <span><?= textHtml((string) $row['title']) ?></span>
                                <span class="faq-chevron flex size-8 flex-none items-center justify-center rounded-full bg-cream text-xl leading-none text-accent transition" aria-hidden="true">+</span>
                            </summary>
                            <?php if ($answer !== ''): ?>
                                <p class="pb-5 text-sm leading-relaxed text-ink/70 sm:text-base"><?= textHtml($answer) ?></p>
                            <?php endif; ?>
                        </details>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>
</section>
