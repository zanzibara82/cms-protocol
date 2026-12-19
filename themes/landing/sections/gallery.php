<?php

declare(strict_types=1);

/** @var array<string, mixed> $section */

// Галерея в теме «Лендинг»: кадры в рамках браузера. Больше трёх кадров — две колонки,
// до трёх — три; подпись и примечание остаются под изображением.
$frames = [];

foreach (pagesItemsOf($section['items'] ?? null) as $row) {
    $image = trim((string) ($row['image'] ?? ''));

    if ($image === '') {
        continue;
    }

    $frames[] = [
        'image' => $image,
        'title' => trim((string) ($row['title'] ?? '')),
        'note' => trim((string) ($row['note'] ?? '')),
    ];
}

$anchor = (string) $section['anchor'];
$note = trim((string) $section['note']);
$gridClass = count($frames) > 3
    ? 'mt-10 grid gap-6 sm:grid-cols-2'
    : 'mt-10 grid gap-6 sm:grid-cols-2 lg:grid-cols-3';
$badge = trim((string) $section['badge']);
$title = trim((string) $section['title']);
$paragraphs = pagesParagraphs((string) $section['lead_text']);
?>
<?php if ($frames !== []): ?>
    <section class="relative w-full overflow-hidden bg-paper py-20 sm:py-28"<?php if ($anchor !== ''): ?> id="<?= e($anchor) ?>"<?php endif; ?>>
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
            <div class="<?= e($gridClass) ?>">
                <?php foreach ($frames as $frame): ?>
                    <figure class="group overflow-hidden rounded-3xl border border-ink/10 bg-cream shadow-sm transition duration-300 hover:-translate-y-1 hover:border-accent/25 hover:shadow-xl hover:shadow-ink/5">
                        <div class="flex items-center gap-2 border-b border-ink/10 bg-paper px-4 py-3" aria-hidden="true">
                            <span class="size-2.5 rounded-full bg-bad/60"></span>
                            <span class="size-2.5 rounded-full bg-accent/60"></span>
                            <span class="size-2.5 rounded-full bg-good/60"></span>
                            <span class="ml-2 h-5 flex-1 rounded-full border border-ink/10 bg-cream"></span>
                        </div>
                        <div class="overflow-hidden">
                            <img class="aspect-[16/10] w-full object-cover object-top transition duration-500 group-hover:scale-[1.015]" src="<?= e($frame['image']) ?>" alt="<?= e($frame['title']) ?>" loading="lazy">
                        </div>
                        <?php if ($frame['title'] !== '' || $frame['note'] !== ''): ?>
                            <figcaption class="p-5 sm:p-6">
                                <?php if ($frame['title'] !== ''): ?>
                                    <p class="text-lg font-bold tracking-tight"><?= textHtml($frame['title']) ?></p>
                                <?php endif; ?>
                                <?php if ($frame['note'] !== ''): ?>
                                    <p class="mt-1.5 text-sm leading-relaxed text-ink/70"><?= textHtml($frame['note']) ?></p>
                                <?php endif; ?>
                            </figcaption>
                        <?php endif; ?>
                    </figure>
                <?php endforeach; ?>
            </div>
            <?php if ($note !== ''): ?>
                <p class="mt-6 text-sm leading-relaxed text-ink/65"><?= textHtml($note) ?></p>
            <?php endif; ?>
        </div>
    </section>
<?php endif; ?>
