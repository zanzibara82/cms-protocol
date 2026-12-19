<?php

declare(strict_types=1);

/** @var array<string, mixed> $section */

// Карточки в теме «Лендинг»: крупная сетка с мягкими плашками на всю ширину секции.
// Подпись строки становится надзаголовком карточки, а картинка — необязательной обложкой.
$items = pagesItemsOf($section['items'] ?? null);
$anchor = (string) $section['anchor'];
?>
<section class="w-full bg-paper py-16 sm:py-24"<?php if ($anchor !== ''): ?> id="<?= e($anchor) ?>"<?php endif; ?>>
    <?= partial('partials/section-open', ['section' => $section]) ?>
        <?= partial('sections/head', ['section' => $section, 'tag' => 'h2']) ?>
        <?php if ($items !== []): ?>
            <div class="mt-10 grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
                <?php foreach ($items as $row): ?>
                    <?php
                    $title = trim((string) ($row['title'] ?? ''));
                    $text = trim((string) ($row['text'] ?? ''));
                    $note = trim((string) ($row['note'] ?? ''));
                    $href = trim((string) ($row['href'] ?? ''));
                    $image = trim((string) ($row['image'] ?? ''));
                    ?>
                    <article class="flex flex-col rounded-3xl border border-ink/10 bg-cream p-6 shadow-sm transition hover:border-accent/30 hover:shadow-md">
                        <?php if ($image !== ''): ?>
                            <img class="mb-5 aspect-[16/10] w-full rounded-2xl object-cover" src="<?= e($image) ?>" alt="" aria-hidden="true">
                        <?php endif; ?>
                        <?php if ($note !== ''): ?>
                            <p class="text-xs font-semibold uppercase tracking-widest text-ink/70"><?= textHtml($note) ?></p>
                        <?php endif; ?>
                        <?php if ($title !== ''): ?>
                            <?php if ($href !== ''): ?>
                                <a class="mt-3 inline-flex min-h-[44px] items-center text-xl font-bold leading-snug hover:text-accent" href="<?= e($href) ?>"><?= textHtml($title) ?></a>
                            <?php else: ?>
                                <h3 class="mt-3 text-xl font-bold leading-snug"><?= textHtml($title) ?></h3>
                            <?php endif; ?>
                        <?php endif; ?>
                        <?php if ($text !== ''): ?>
                            <p class="mt-2 leading-relaxed text-ink/70"><?= textHtml($text) ?></p>
                        <?php endif; ?>
                    </article>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</section>
