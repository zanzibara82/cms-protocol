<?php

declare(strict_types=1);

/** @var array<string, mixed> $section */

// Галерея в теме «Лендинг»: кадры в рамках браузера на всю ширину секции. Верх картинки
// остаётся в кадре, а подпись с пояснением живёт под кадром; картинки без адреса отсекаются.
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
// Четыре и больше кадров идут в две колонки: на трёхколоночной сетке подписи админских
// экранов становятся нечитаемыми. Малая галерея остаётся в три колонки, как в ядре.
$gridClass = count($frames) > 3
    ? 'mt-10 grid gap-6 sm:grid-cols-2'
    : 'mt-10 grid gap-6 sm:grid-cols-2 lg:grid-cols-3';
?>
<?php if ($frames !== []): ?>
    <section class="w-full bg-paper py-16 sm:py-24"<?php if ($anchor !== ''): ?> id="<?= e($anchor) ?>"<?php endif; ?>>
        <?= partial('partials/section-open', ['section' => $section]) ?>
            <?= partial('sections/head', ['section' => $section, 'tag' => 'h2']) ?>
            <div class="<?= e($gridClass) ?>">
                <?php foreach ($frames as $frame): ?>
                    <figure class="overflow-hidden rounded-2xl border border-ink/10 bg-cream shadow-sm transition hover:-translate-y-1 hover:shadow-lg">
                        <div class="flex items-center gap-1.5 border-b border-ink/10 bg-paper px-4 py-3" aria-hidden="true">
                            <span class="size-2.5 rounded-full bg-bad/60"></span>
                            <span class="size-2.5 rounded-full bg-accent/60"></span>
                            <span class="size-2.5 rounded-full bg-good/60"></span>
                        </div>
                        <img class="aspect-[16/10] w-full object-cover object-top" src="<?= e($frame['image']) ?>" alt="<?= e($frame['title']) ?>">
                        <?php if ($frame['title'] !== '' || $frame['note'] !== ''): ?>
                            <figcaption class="p-5">
                                <?php if ($frame['title'] !== ''): ?>
                                    <p class="font-semibold"><?= textHtml($frame['title']) ?></p>
                                <?php endif; ?>
                                <?php if ($frame['note'] !== ''): ?>
                                    <p class="mt-1 text-sm text-ink/70"><?= textHtml($frame['note']) ?></p>
                                <?php endif; ?>
                            </figcaption>
                        <?php endif; ?>
                    </figure>
                <?php endforeach; ?>
            </div>
            <?php if ($note !== ''): ?>
                <p class="mt-6 text-sm text-ink/70"><?= textHtml($note) ?></p>
            <?php endif; ?>
        </div>
    </section>
<?php endif; ?>
