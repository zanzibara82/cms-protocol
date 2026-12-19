<?php

declare(strict_types=1);

/** @var array<string, mixed> $section */

// Первый экран лендинга: подложка на всю ширину секции, поверх неё тёмный градиент и светлый
// текст. Картинка лежит absolute-слоем, поэтому не зависит от ширины контентного контейнера и
// не получает боковых полей. Контейнер содержимого берётся из partial('partials/section-open'):
// ширина секции остаётся за человеком. Заголовок h1 один на страницу и принадлежит первому экрану.
$paragraphs = pagesParagraphs((string) $section['lead_text']);
$buttons = pagesButtonsOf($section['buttons'] ?? null);
$anchor = (string) $section['anchor'];
$badge = trim((string) $section['badge']);
$title = trim((string) $section['title']);
$note = trim((string) $section['note']);
$image = trim((string) $section['image']);
$hasContent = $badge !== '' || $title !== '' || $paragraphs !== [] || $note !== '' || $buttons !== [];
$primaryButton = 'inline-flex min-h-[44px] items-center justify-center rounded-lg bg-cream px-5 py-2.5 font-semibold text-ink hover:bg-cream/90';
$secondaryButton = 'inline-flex min-h-[44px] items-center justify-center rounded-lg border border-cream/40 bg-ink/20 px-5 py-2.5 font-semibold text-cream hover:bg-cream/10';
?>
<?php if ($hasContent || $image !== ''): ?>
    <section class="relative flex min-h-svh w-full items-center overflow-hidden bg-ink py-20 text-cream sm:py-28"<?php if ($anchor !== ''): ?> id="<?= e($anchor) ?>"<?php endif; ?>>
        <?php if ($image !== ''): ?>
            <img class="absolute inset-0 size-full object-cover" src="<?= e($image) ?>" alt="<?= e((string) $section['image_alt']) ?>">
            <div class="absolute inset-0 bg-linear-to-r from-ink/90 via-ink/75 to-ink/40"></div>
        <?php else: ?>
            <div class="pointer-events-none absolute -left-32 top-10 h-96 w-96 rounded-full bg-accent/25 blur-3xl" aria-hidden="true"></div>
            <div class="pointer-events-none absolute -right-24 bottom-0 h-96 w-96 rounded-full bg-cream/10 blur-3xl" aria-hidden="true"></div>
        <?php endif; ?>
        <div class="relative w-full">
            <?= partial('partials/section-open', ['section' => $section]) ?>
                <?php if ($badge !== ''): ?>
                    <p class="text-sm font-semibold uppercase tracking-wide text-cream/80"><?= textHtml($badge) ?></p>
                <?php endif; ?>
                <?php if ($title !== ''): ?>
                    <h1 class="mt-3 max-w-4xl text-4xl font-bold leading-tight sm:text-5xl lg:text-6xl"><?= textHtml($title) ?></h1>
                <?php endif; ?>
                <?php foreach ($paragraphs as $paragraph): ?>
                    <p class="mt-5 max-w-2xl text-lg text-cream/85"><?= textHtml($paragraph) ?></p>
                <?php endforeach; ?>
                <?php if ($note !== ''): ?>
                    <p class="mt-4 text-sm text-cream/70"><?= textHtml($note) ?></p>
                <?php endif; ?>
                <?php if ($buttons !== []): ?>
                    <div class="mt-8 flex flex-wrap gap-3">
                        <?php foreach ($buttons as $index => $button): ?>
                            <?php $buttonClass = $index === 0 ? $primaryButton : $secondaryButton; ?>
                            <a class="<?= e($buttonClass) ?>" href="<?= e($button['href']) ?>"<?php if ($button['blank']): ?> target="_blank" rel="noopener noreferrer"<?php endif; ?>><?= textHtml($button['label']) ?></a>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </section>
<?php endif; ?>
