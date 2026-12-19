<?php

declare(strict_types=1);

/** @var array<string, mixed> $section */

// Карта покрытия: локальная картинка и список регионов/условий. Внешние карты под CSP не грузятся,
// поэтому Destination задаётся файлом сайта, а точки — обычными строками items.
$regions = [];
foreach (pagesItemsOf($section['items'] ?? null) as $row) {
    $title = trim((string) ($row['title'] ?? ''));
    if ($title === '') {
        continue;
    }
    $regions[] = [
        'title' => $title,
        'text' => trim((string) ($row['text'] ?? '')),
        'note' => trim((string) ($row['note'] ?? '')),
    ];
}

$image = trim((string) ($section['image'] ?? ''));
$buttons = pagesButtonsOf($section['buttons'] ?? null);
$anchor = (string) $section['anchor'];
$note = trim((string) ($section['note'] ?? ''));
?>
<?php if ($regions !== [] || $image !== ''): ?>
    <section class="py-12"<?php if ($anchor !== ''): ?> id="<?= e($anchor) ?>"<?php endif; ?>>
        <?= partial('partials/section-open', ['section' => $section]) ?>
            <?= partial('sections/head', ['section' => $section, 'tag' => 'h2']) ?>
            <div class="mt-8 grid gap-6 sm:grid-cols-2">
                <?php if ($image !== ''): ?>
                    <div class="rounded-xl border border-ink/10 bg-cream p-4">
                        <img class="w-full rounded-lg object-cover" src="<?= e($image) ?>" alt="<?= e((string) ($section['image_alt'] ?? '')) ?>">
                    </div>
                <?php endif; ?>
                <div>
                    <?php if ($regions !== []): ?>
                        <ul class="grid gap-3 sm:grid-cols-2">
                            <?php foreach ($regions as $region): ?>
                                <li class="rounded-lg border border-ink/10 bg-cream p-4">
                                    <h3 class="font-semibold"><?= textHtml($region['title']) ?></h3>
                                    <?php if ($region['text'] !== ''): ?>
                                        <p class="mt-1 text-ink/80"><?= textHtml($region['text']) ?></p>
                                    <?php endif; ?>
                                    <?php if ($region['note'] !== ''): ?>
                                        <p class="mt-2 text-sm text-ink/70"><?= textHtml($region['note']) ?></p>
                                    <?php endif; ?>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                    <?php endif; ?>
                    <?php if ($buttons !== []): ?>
                        <div class="mt-6 flex flex-wrap gap-3">
                            <?php foreach ($buttons as $button): ?>
                                <a class="inline-flex min-h-[44px] items-center rounded-lg bg-ink px-4 py-2 text-sm font-medium text-cream hover:opacity-90" href="<?= e((string) $button['href']) ?>"<?php if (!empty($button['blank'])): ?> target="_blank" rel="noopener noreferrer"<?php endif; ?>><?= textHtml((string) $button['label']) ?></a>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
            <?php if ($note !== ''): ?>
                <p class="mt-6 text-sm text-ink/70"><?= textHtml($note) ?></p>
            <?php endif; ?>
        </div>
    </section>
<?php endif; ?>
