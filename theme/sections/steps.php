<?php

declare(strict_types=1);

/** @var array<string, mixed> $section */

// Шаги: нумерованный список items[{image, title, text}]. Номер ставит цикл, а не человек — при
// перестановке шагов нумерация остаётся верной. Картинка необязательна; вертикальная линия
// соединяет шаги и работает без JavaScript.
$items = array_values(array_filter(
    pagesItemsOf($section['items'] ?? null),
    static fn (array $row): bool => trim((string) ($row['title'] ?? '')) !== ''
));
$anchor = (string) $section['anchor'];
$note = trim((string) ($section['note'] ?? ''));
$last = count($items) - 1;
?>
<section class="py-12"<?php if ($anchor !== ''): ?> id="<?= e($anchor) ?>"<?php endif; ?>>
    <?= partial('partials/section-open', ['section' => $section]) ?>
        <?= partial('sections/head', ['section' => $section, 'tag' => 'h2']) ?>
        <?php if ($items !== []): ?>
            <ol class="mt-8 space-y-6">
                <?php foreach ($items as $index => $row): ?>
                    <?php $image = trim((string) ($row['image'] ?? '')); ?>
                    <li class="flex gap-4">
                        <div class="flex flex-none flex-col items-center">
                            <span class="flex h-8 w-8 items-center justify-center rounded-full bg-ink font-semibold text-cream"><?= textHtml((string) ($index + 1)) ?></span>
                            <?php if ($index < $last): ?>
                                <span class="mt-2 w-px flex-1 bg-ink/10" aria-hidden="true"></span>
                            <?php endif; ?>
                        </div>
                        <div class="min-w-0 flex-1">
                            <?php if ($image !== ''): ?>
                                <img class="mb-4 h-40 w-full rounded-lg object-cover" src="<?= e($image) ?>" alt="<?= e((string) $row['title']) ?>">
                            <?php endif; ?>
                            <h3 class="font-semibold"><?= textHtml((string) $row['title']) ?></h3>
                            <?php if (trim((string) ($row['text'] ?? '')) !== ''): ?>
                                <p class="mt-1 text-ink/80"><?= textHtml((string) $row['text']) ?></p>
                            <?php endif; ?>
                        </div>
                    </li>
                <?php endforeach; ?>
            </ol>
        <?php endif; ?>
        <?php if ($note !== ''): ?>
            <p class="mt-6 text-sm text-ink/70"><?= textHtml($note) ?></p>
        <?php endif; ?>
    </div>
</section>
