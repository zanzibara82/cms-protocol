<?php

declare(strict_types=1);

/** @var array<string, mixed> $section */

// Карусель карточек: та же горизонтальная прокрутка со snap-точками, что у «Карусели», но внутри
// карточки есть заголовок, текст и необязательная ссылка. Подходит для каталога авто и прессы.
$cards = [];

foreach (pagesItemsOf($section['items'] ?? null) as $row) {
    $title = trim((string) ($row['title'] ?? ''));
    $image = trim((string) ($row['image'] ?? ''));
    $text = trim((string) ($row['text'] ?? ''));
    $href = trim((string) ($row['href'] ?? ''));

    if ($title === '' && $image === '') {
        continue;
    }

    $cards[] = [
        'title' => $title,
        'image' => $image,
        'text' => $text,
        'href' => $href,
        'note' => trim((string) ($row['note'] ?? '')),
    ];
}

$anchor = (string) $section['anchor'];
$note = trim((string) ($section['note'] ?? ''));
$autoplay = (string) (($section['settings']['autoplay'] ?? '')) === '1';
if ($cards !== [] && $autoplay) {
    pagesHeadFragment('<script src="/assets/js/carousel.js" defer></script>');
}
?>
<?php if ($cards !== []): ?>
    <section class="py-12"<?php if ($anchor !== ''): ?> id="<?= e($anchor) ?>"<?php endif; ?>>
        <?= partial('partials/section-open', ['section' => $section]) ?>
            <?= partial('sections/head', ['section' => $section, 'tag' => 'h2']) ?>
            <div class="mt-8" data-carousel<?php if ($autoplay): ?> data-carousel-autoplay="1"<?php endif; ?>>
            <div class="relative no-scrollbar flex snap-x snap-mandatory gap-4 overflow-x-auto pb-4" data-carousel-track role="region" aria-label="Карточки">
                <?php foreach ($cards as $card): ?>
                    <article class="w-4/5 shrink-0 snap-center rounded-xl border border-ink/10 bg-cream p-6 sm:w-1/2 lg:w-1/3">
                        <?php if ($card['image'] !== ''): ?>
                            <img class="mb-4 h-40 w-full rounded-lg object-cover" src="<?= e($card['image']) ?>" alt="<?= e($card['title']) ?>">
                        <?php endif; ?>
                        <?php if ($card['title'] !== ''): ?>
                            <?php if ($card['href'] !== ''): ?>
                                <h3 class="text-lg font-bold"><a class="inline-flex min-h-[44px] items-center hover:underline" href="<?= e($card['href']) ?>"><?= textHtml($card['title']) ?></a></h3>
                            <?php else: ?>
                                <h3 class="text-lg font-bold"><?= textHtml($card['title']) ?></h3>
                            <?php endif; ?>
                        <?php endif; ?>
                        <?php if ($card['text'] !== ''): ?>
                            <p class="mt-2 text-ink/70"><?= textHtml($card['text']) ?></p>
                        <?php endif; ?>
                        <?php if ($card['note'] !== ''): ?>
                            <p class="mt-3 text-sm font-semibold uppercase tracking-wide text-accent"><?= textHtml($card['note']) ?></p>
                        <?php endif; ?>
                    </article>
                <?php endforeach; ?>
            </div>
            </div>
            <?php if ($note !== ''): ?>
                <p class="mt-6 text-sm text-ink/70"><?= textHtml($note) ?></p>
            <?php endif; ?>
        </div>
    </section>
<?php endif; ?>
