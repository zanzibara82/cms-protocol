<?php

declare(strict_types=1);

/** @var array<string, mixed> $section */

// Карточки темы «Лендинг»: крупная сетка преимуществ с крупным порядковым номером, короткой
// подписью-категорией и мягким подъёмом при наведении. Карточка со ссылкой делает заголовок
// кликабельным, остальные остаются обычными статьями.
$items = pagesItemsOf($section['items'] ?? null);
$anchor = (string) $section['anchor'];
$counter = 0;
?>
<section class="relative w-full overflow-hidden bg-paper py-20 sm:py-28"<?php if ($anchor !== ''): ?> id="<?= e($anchor) ?>"<?php endif; ?>>
    <?= partial('partials/section-open', ['section' => $section]) ?>
        <?= partial('sections/head', ['section' => $section, 'tag' => 'h2']) ?>
        <?php if ($items !== []): ?>
            <div class="mt-12 grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
                <?php foreach ($items as $row): ?>
                    <?php
                    $title = trim((string) ($row['title'] ?? ''));
                    $text = trim((string) ($row['text'] ?? ''));
                    $note = trim((string) ($row['note'] ?? ''));
                    $href = trim((string) ($row['href'] ?? ''));
                    $image = trim((string) ($row['image'] ?? ''));

                    if ($title === '' && $text === '' && $image === '') {
                        continue;
                    }

                    $counter++;
                    ?>
                    <article class="group relative flex flex-col overflow-hidden rounded-3xl border border-ink/10 bg-cream p-6 shadow-sm transition duration-300 hover:-translate-y-1 hover:border-accent/30 hover:shadow-xl hover:shadow-ink/5 sm:p-7">
                        <div class="pointer-events-none absolute -right-16 -top-16 size-40 rounded-full bg-accent/0 blur-2xl transition duration-300 group-hover:bg-accent/15" aria-hidden="true"></div>
                        <?php if ($image !== ''): ?>
                            <img class="relative mb-6 aspect-[16/10] w-full rounded-2xl object-cover" src="<?= e($image) ?>" alt="" aria-hidden="true">
                        <?php endif; ?>
                        <div class="relative flex items-start justify-between gap-4">
                            <?php if ($note !== ''): ?>
                                <p class="inline-flex w-fit rounded-full bg-accent/10 px-3 py-1 text-[11px] font-bold uppercase tracking-[0.16em] text-accent"><?= textHtml($note) ?></p>
                            <?php else: ?>
                                <span></span>
                            <?php endif; ?>
                            <span class="text-3xl font-black leading-none tracking-tighter text-ink/10 transition group-hover:text-accent/25" aria-hidden="true"><?= e(str_pad((string) $counter, 2, '0', STR_PAD_LEFT)) ?></span>
                        </div>
                        <?php if ($title !== ''): ?>
                            <?php if ($href !== ''): ?>
                                <a class="relative mt-4 inline-flex min-h-[44px] items-center text-xl font-bold leading-snug tracking-tight transition group-hover:text-accent" href="<?= e($href) ?>"><?= textHtml($title) ?></a>
                            <?php else: ?>
                                <h3 class="relative mt-4 text-xl font-bold leading-snug tracking-tight"><?= textHtml($title) ?></h3>
                            <?php endif; ?>
                        <?php endif; ?>
                        <?php if ($text !== ''): ?>
                            <p class="relative mt-2.5 leading-relaxed text-ink/70"><?= textHtml($text) ?></p>
                        <?php endif; ?>
                    </article>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</section>
