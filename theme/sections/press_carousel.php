<?php

declare(strict_types=1);

/** @var array<string, mixed> $section */

// Карусель публикаций: логотип, цитата и ссылка на статью. В отличие от «Карусели карточек»,
// листается кнопками «Назад/Вперёд»; прокрутка со snap-точками работает и без скрипта.
$items = [];
foreach (pagesItemsOf($section['items'] ?? null) as $row) {
    $title = trim((string) ($row['title'] ?? ''));
    if ($title === '') {
        continue;
    }
    $items[] = [
        'title' => $title,
        'image' => trim((string) ($row['image'] ?? '')),
        'text' => trim((string) ($row['text'] ?? '')),
        'href' => trim((string) ($row['href'] ?? '')),
    ];
}

$anchor = (string) $section['anchor'];
$note = trim((string) ($section['note'] ?? ''));
$autoplay = (string) (($section['settings']['autoplay'] ?? '')) === '1';

if ($items !== []) {
    pagesHeadFragment('<script src="/assets/js/carousel.js" defer></script>');
}
?>
<?php if ($items !== []): ?>
    <section class="py-12"<?php if ($anchor !== ''): ?> id="<?= e($anchor) ?>"<?php endif; ?>>
        <?= partial('partials/section-open', ['section' => $section]) ?>
            <?= partial('sections/head', ['section' => $section, 'tag' => 'h2']) ?>
            <div class="mt-8" data-carousel<?php if ($autoplay): ?> data-carousel-autoplay="1"<?php endif; ?>>
                <div class="relative no-scrollbar flex snap-x snap-mandatory gap-4 overflow-x-auto pb-4" data-carousel-track>
                    <?php foreach ($items as $item): ?>
                        <article class="w-4/5 shrink-0 snap-center rounded-xl border border-ink/10 bg-cream p-6 sm:w-1/2 lg:w-1/3" data-carousel-item>
                            <?php if ($item['image'] !== ''): ?>
                                <img class="mb-4 h-12 w-24 rounded-lg object-contain" src="<?= e($item['image']) ?>" alt="<?= e($item['title']) ?>">
                            <?php endif; ?>
                            <h3 class="font-semibold">
                                <?php if ($item['href'] !== ''): ?>
                                    <a class="inline-flex min-h-[44px] items-center hover:underline" href="<?= e($item['href']) ?>" target="_blank" rel="noopener noreferrer"><?= textHtml($item['title']) ?></a>
                                <?php else: ?>
                                    <?= textHtml($item['title']) ?>
                                <?php endif; ?>
                            </h3>
                            <?php if ($item['text'] !== ''): ?>
                                <p class="mt-2 text-ink/80"><?= textHtml($item['text']) ?></p>
                            <?php endif; ?>
                        </article>
                    <?php endforeach; ?>
                </div>
                <?php if (!$autoplay): ?>
                    <div class="mt-4 flex gap-3">
                        <button class="inline-flex min-h-[44px] items-center rounded-lg border border-ink/20 px-4 text-sm font-medium hover:bg-ink/5" type="button" data-carousel-prev aria-label="Предыдущая публикация">Назад</button>
                        <button class="inline-flex min-h-[44px] items-center rounded-lg border border-ink/20 px-4 text-sm font-medium hover:bg-ink/5" type="button" data-carousel-next aria-label="Следующая публикация">Вперёд</button>
                    </div>
                <?php endif; ?>
            </div>
            <?php if ($note !== ''): ?>
                <p class="mt-6 text-sm text-ink/70"><?= textHtml($note) ?></p>
            <?php endif; ?>
        </div>
    </section>
<?php endif; ?>
