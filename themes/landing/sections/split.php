<?php

declare(strict_types=1);

/** @var array<string, mixed> $section */

// Текст и картинка в теме «Лендинг»: на широком экране две колонки с крупным скриншотом
// в рамке, на узком — картинка уходит под текст. Пункты списка отмечены аккуратным маркером.
$items = pagesItemsOf($section['items'] ?? null);
$buttons = pagesButtonsOf($section['buttons'] ?? null);
$anchor = (string) $section['anchor'];
$note = trim((string) $section['note']);
$image = trim((string) $section['image']);
$imageAlt = trim((string) $section['image_alt']);
$gridClass = $image !== '' ? 'grid items-center gap-10 lg:grid-cols-2' : '';
$primaryButton = 'inline-flex min-h-[44px] items-center justify-center rounded-full bg-ink px-5 py-2.5 font-semibold text-cream hover:bg-ink/90';
$secondaryButton = 'inline-flex min-h-[44px] items-center justify-center rounded-full border border-ink/20 px-5 py-2.5 font-semibold text-ink hover:bg-ink/5';
?>
<section class="w-full bg-cream py-16 sm:py-24"<?php if ($anchor !== ''): ?> id="<?= e($anchor) ?>"<?php endif; ?>>
    <?= partial('partials/section-open', ['section' => $section]) ?>
        <div class="<?= e($gridClass) ?>">
            <div>
                <?= partial('sections/head', ['section' => $section, 'tag' => 'h2']) ?>
                <?php if ($items !== []): ?>
                    <ul class="mt-7 space-y-4">
                        <?php foreach ($items as $row): ?>
                            <?php
                            $itemTitle = trim((string) ($row['title'] ?? ''));
                            $itemText = trim((string) ($row['text'] ?? ''));

                            if ($itemTitle === '' && $itemText === '') {
                                continue;
                            }
                            ?>
                            <li class="flex gap-3">
                                <span class="mt-1 flex h-6 w-6 flex-none items-center justify-center rounded-full bg-accent/15 text-xs font-bold text-ink" aria-hidden="true">✓</span>
                                <div>
                                    <?php if ($itemTitle !== ''): ?>
                                        <p class="font-semibold"><?= textHtml($itemTitle) ?></p>
                                    <?php endif; ?>
                                    <?php if ($itemText !== ''): ?>
                                        <p class="mt-1 text-ink/70"><?= textHtml($itemText) ?></p>
                                    <?php endif; ?>
                                </div>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                <?php endif; ?>
                <?php if ($buttons !== []): ?>
                    <div class="mt-7 flex flex-wrap gap-3">
                        <?php foreach ($buttons as $index => $button): ?>
                            <?php $buttonClass = $index === 0 ? $primaryButton : $secondaryButton; ?>
                            <a class="<?= e($buttonClass) ?>" href="<?= e($button['href']) ?>"<?php if ($button['blank']): ?> target="_blank" rel="noopener noreferrer"<?php endif; ?>><?= textHtml($button['label']) ?></a>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
                <?php if ($note !== ''): ?>
                    <p class="mt-6 text-sm text-ink/70"><?= textHtml($note) ?></p>
                <?php endif; ?>
            </div>
            <?php if ($image !== ''): ?>
                <div class="relative">
                    <div class="absolute -inset-2 rounded-3xl bg-accent/10 blur-2xl" aria-hidden="true"></div>
                    <div class="relative overflow-hidden rounded-3xl border border-ink/10 bg-paper p-2 shadow-xl">
                        <img class="block w-full rounded-2xl" src="<?= e($image) ?>" alt="<?= e($imageAlt) ?>">
                    </div>
                </div>
            <?php endif; ?>
        </div>
    </div>
</section>
