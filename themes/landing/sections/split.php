<?php

declare(strict_types=1);

/** @var array<string, mixed> $section */

// Текст с картинкой в теме «Лендинг»: слева заголовок, список преимуществ и кнопки, справа —
// скриншот в аккуратной рамке браузера. Без картинки блок остаётся одной колонкой.
$items = pagesItemsOf($section['items'] ?? null);
$buttons = pagesButtonsOf($section['buttons'] ?? null);
$anchor = (string) $section['anchor'];
$note = trim((string) $section['note']);
$image = trim((string) $section['image']);
$imageAlt = trim((string) $section['image_alt']);
$gridClass = $image !== '' ? 'grid items-center gap-12 lg:grid-cols-2 lg:gap-14' : '';
$primaryButton = 'inline-flex min-h-[44px] items-center justify-center rounded-full bg-ink px-6 py-3 font-semibold text-cream transition hover:-translate-y-0.5 hover:bg-ink/90';
$secondaryButton = 'inline-flex min-h-[44px] items-center justify-center rounded-full border border-ink/20 px-6 py-3 font-semibold text-ink transition hover:-translate-y-0.5 hover:bg-ink/5';
$badge = trim((string) $section['badge']);
$title = trim((string) $section['title']);
$paragraphs = pagesParagraphs((string) $section['lead_text']);
?>
<section class="relative w-full overflow-hidden bg-cream py-20 sm:py-28"<?php if ($anchor !== ''): ?> id="<?= e($anchor) ?>"<?php endif; ?>>
    <?= partial('partials/section-open', ['section' => $section]) ?>
        <div class="<?= e($gridClass) ?>">
            <div>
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
                    <p class="mt-5 max-w-2xl text-lg leading-relaxed text-ink/70"><?= textHtml($paragraph) ?></p>
                <?php endforeach; ?>
                <?php if ($items !== []): ?>
                    <ul class="mt-8 space-y-4">
                        <?php foreach ($items as $row): ?>
                            <?php
                            $itemTitle = trim((string) ($row['title'] ?? ''));
                            $itemText = trim((string) ($row['text'] ?? ''));

                            if ($itemTitle === '' && $itemText === '') {
                                continue;
                            }
                            ?>
                            <li class="flex gap-3.5">
                                <span class="mt-1 flex size-6 flex-none items-center justify-center rounded-full bg-accent text-cream shadow-sm" aria-hidden="true">
                                    <svg class="size-3.5" viewBox="0 0 24 24" fill="none"><path d="m5 12.5 4.2 4.2L19 7" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round"></path></svg>
                                </span>
                                <div>
                                    <?php if ($itemTitle !== ''): ?>
                                        <p class="font-bold tracking-tight"><?= textHtml($itemTitle) ?></p>
                                    <?php endif; ?>
                                    <?php if ($itemText !== ''): ?>
                                        <p class="mt-1 leading-relaxed text-ink/70"><?= textHtml($itemText) ?></p>
                                    <?php endif; ?>
                                </div>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                <?php endif; ?>
                <?php if ($buttons !== []): ?>
                    <div class="mt-8 flex flex-wrap gap-3">
                        <?php foreach ($buttons as $index => $button): ?>
                            <?php $buttonClass = $index === 0 ? $primaryButton : $secondaryButton; ?>
                            <a class="<?= e($buttonClass) ?>" href="<?= e($button['href']) ?>"<?php if ($button['blank']): ?> target="_blank" rel="noopener noreferrer"<?php endif; ?>><?= textHtml($button['label']) ?></a>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
                <?php if ($note !== ''): ?>
                    <p class="mt-6 text-sm leading-relaxed text-ink/65"><?= textHtml($note) ?></p>
                <?php endif; ?>
            </div>
            <?php if ($image !== ''): ?>
                <div class="relative">
                    <div class="absolute -inset-4 rounded-[2.25rem] bg-accent/10 blur-2xl" aria-hidden="true"></div>
                    <div class="relative overflow-hidden rounded-3xl border border-ink/10 bg-paper p-2 shadow-2xl shadow-ink/10">
                        <div class="flex items-center gap-2 px-3 py-2.5">
                            <span class="size-2.5 rounded-full bg-bad/60" aria-hidden="true"></span>
                            <span class="size-2.5 rounded-full bg-accent/60" aria-hidden="true"></span>
                            <span class="size-2.5 rounded-full bg-good/60" aria-hidden="true"></span>
                            <span class="ml-2 hidden h-6 flex-1 rounded-full border border-ink/10 bg-cream sm:block" aria-hidden="true"></span>
                        </div>
                        <img class="block w-full rounded-2xl border border-ink/5" src="<?= e($image) ?>" alt="<?= e($imageAlt) ?>">
                    </div>
                </div>
            <?php endif; ?>
        </div>
    </div>
</section>
