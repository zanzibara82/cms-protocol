<?php

declare(strict_types=1);

/** @var array<string, mixed> $section */

// Шаги в теме «Лендинг»: горизонтальная сетка карточек с крупным номером. Номер считается
// на лету, поэтому пропуск пустой строки не оставляет дыру в нумерации.
$items = array_values(array_filter(
    pagesItemsOf($section['items'] ?? null),
    static fn (array $row): bool => trim((string) ($row['title'] ?? '')) !== ''
));
$anchor = (string) $section['anchor'];
$note = trim((string) $section['note']);
$gridClass = count($items) === 4
    ? 'mt-10 grid gap-6 sm:grid-cols-2 lg:grid-cols-4'
    : 'mt-10 grid gap-6 sm:grid-cols-2 lg:grid-cols-3';
$badge = trim((string) $section['badge']);
$title = trim((string) $section['title']);
$paragraphs = pagesParagraphs((string) $section['lead_text']);
?>
<section class="relative w-full overflow-hidden bg-cream py-20 sm:py-28"<?php if ($anchor !== ''): ?> id="<?= e($anchor) ?>"<?php endif; ?>>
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
            <ol class="<?= e($gridClass) ?>">
                <?php foreach ($items as $index => $row): ?>
                    <?php $image = trim((string) ($row['image'] ?? '')); ?>
                    <li class="group relative flex flex-col overflow-hidden rounded-3xl border border-ink/10 bg-paper p-6 shadow-sm transition duration-300 hover:-translate-y-1 hover:border-accent/25 hover:shadow-lg sm:p-7">
                        <div class="pointer-events-none absolute right-5 top-4 text-6xl font-black leading-none tracking-tighter text-ink/[0.05]" aria-hidden="true"><?= e(str_pad((string) ($index + 1), 2, '0', STR_PAD_LEFT)) ?></div>
                        <?php if ($image !== ''): ?>
                            <img class="relative mb-5 aspect-[16/10] w-full rounded-2xl object-cover" src="<?= e($image) ?>" alt="<?= e((string) $row['title']) ?>">
                        <?php endif; ?>
                        <span class="relative flex h-10 w-10 items-center justify-center rounded-full bg-ink text-base font-bold text-cream"><?= textHtml((string) ($index + 1)) ?></span>
                        <h3 class="relative mt-5 text-lg font-bold tracking-tight"><?= textHtml((string) $row['title']) ?></h3>
                        <?php if (trim((string) ($row['text'] ?? '')) !== ''): ?>
                            <p class="relative mt-2.5 leading-relaxed text-ink/70"><?= textHtml((string) $row['text']) ?></p>
                        <?php endif; ?>
                    </li>
                <?php endforeach; ?>
            </ol>
        <?php endif; ?>
        <?php if ($note !== ''): ?>
            <p class="mt-6 text-sm leading-relaxed text-ink/65"><?= textHtml($note) ?></p>
        <?php endif; ?>
    </div>
</section>
