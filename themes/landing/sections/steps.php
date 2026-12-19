<?php

declare(strict_types=1);

/** @var array<string, mixed> $section */

// Шаги в теме «Лендинг»: горизонтальная сетка карточек с крупным номером. Четыре шага
// раскладываются в четыре колонки, остальные наборы — в три, с переносом на новых строках.
$items = array_values(array_filter(
    pagesItemsOf($section['items'] ?? null),
    static fn (array $row): bool => trim((string) ($row['title'] ?? '')) !== ''
));
$anchor = (string) $section['anchor'];
$note = trim((string) $section['note']);
$gridClass = count($items) === 4
    ? 'mt-10 grid gap-6 sm:grid-cols-2 lg:grid-cols-4'
    : 'mt-10 grid gap-6 sm:grid-cols-2 lg:grid-cols-3';
?>
<section class="w-full bg-cream py-16 sm:py-24"<?php if ($anchor !== ''): ?> id="<?= e($anchor) ?>"<?php endif; ?>>
    <?= partial('partials/section-open', ['section' => $section]) ?>
        <?= partial('sections/head', ['section' => $section, 'tag' => 'h2']) ?>
        <?php if ($items !== []): ?>
            <ol class="<?= e($gridClass) ?>">
                <?php foreach ($items as $index => $row): ?>
                    <?php $image = trim((string) ($row['image'] ?? '')); ?>
                    <li class="rounded-3xl border border-ink/10 bg-paper p-6 shadow-sm">
                        <?php if ($image !== ''): ?>
                            <img class="mb-5 aspect-[16/10] w-full rounded-2xl object-cover" src="<?= e($image) ?>" alt="<?= e((string) $row['title']) ?>">
                        <?php endif; ?>
                        <span class="flex h-10 w-10 items-center justify-center rounded-full bg-ink text-base font-bold text-cream"><?= textHtml((string) ($index + 1)) ?></span>
                        <h3 class="mt-4 text-lg font-bold"><?= textHtml((string) $row['title']) ?></h3>
                        <?php if (trim((string) ($row['text'] ?? '')) !== ''): ?>
                            <p class="mt-2 leading-relaxed text-ink/70"><?= textHtml((string) $row['text']) ?></p>
                        <?php endif; ?>
                    </li>
                <?php endforeach; ?>
            </ol>
        <?php endif; ?>
        <?php if ($note !== ''): ?>
            <p class="mt-6 text-sm text-ink/70"><?= textHtml($note) ?></p>
        <?php endif; ?>
    </div>
</section>
