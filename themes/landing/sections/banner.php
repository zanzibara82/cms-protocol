<?php

declare(strict_types=1);

/** @var array<string, mixed> $section */

// Тёмный баннер темы «Лендинг». Два элемента items — плашки «до/после» для акции; больше
// двух — витрина крупных цифр: число из note печатается большим, текст становится подписью.
$cards = [];

foreach (pagesItemsOf($section['items'] ?? null) as $row) {
    $text = trim((string) ($row['text'] ?? ''));

    if ($text === '') {
        continue;
    }

    $cards[] = [
        'note' => trim((string) ($row['note'] ?? '')),
        'text' => $text,
    ];
}

$buttons = pagesButtonsOf($section['buttons'] ?? null);
$anchor = (string) $section['anchor'];
$badge = trim((string) $section['badge']);
$title = trim((string) $section['title']);
$paragraphs = pagesParagraphs((string) $section['lead_text']);
$note = trim((string) $section['note']);
$image = trim((string) $section['image']);
$hasContent = $badge !== '' || $title !== '' || $paragraphs !== [] || $cards !== []
    || $buttons !== [] || $image !== '';
$primaryButton = 'inline-flex min-h-[44px] items-center justify-center rounded-full bg-cream px-6 py-3 font-semibold text-ink transition hover:-translate-y-0.5 hover:bg-cream/90';
$secondaryButton = 'inline-flex min-h-[44px] items-center justify-center rounded-full border border-cream/30 bg-ink/20 px-6 py-3 font-semibold text-cream transition hover:-translate-y-0.5 hover:bg-cream/10';
$isStats = count($cards) > 2;
$cardsClass = $isStats
    ? 'mt-10 grid gap-4 sm:grid-cols-2 lg:grid-cols-4'
    : 'mt-8 grid gap-4 sm:grid-cols-2';
?>
<?php if ($hasContent): ?>
    <section class="relative w-full overflow-hidden bg-ink py-20 text-cream sm:py-28"<?php if ($anchor !== ''): ?> id="<?= e($anchor) ?>"<?php endif; ?>>
        <?php if ($image !== ''): ?>
            <img class="absolute inset-0 size-full object-cover" src="<?= e($image) ?>" alt="<?= e((string) $section['image_alt']) ?>">
            <div class="absolute inset-0 bg-linear-to-r from-ink/95 via-ink/80 to-ink/50"></div>
        <?php else: ?>
            <div class="landing-grid pointer-events-none absolute inset-0" aria-hidden="true"></div>
            <div class="pointer-events-none absolute -right-24 -top-24 h-96 w-96 rounded-full bg-accent/25 blur-3xl" aria-hidden="true"></div>
            <div class="pointer-events-none absolute -left-24 bottom-0 h-72 w-72 rounded-full bg-cream/10 blur-3xl" aria-hidden="true"></div>
        <?php endif; ?>
        <div class="relative w-full">
            <?= partial('partials/section-open', ['section' => $section]) ?>
                <?php if ($badge !== ''): ?>
                    <p class="inline-flex items-center gap-2 rounded-full border border-cream/15 bg-cream/5 px-4 py-1.5 text-xs font-bold uppercase tracking-[0.18em] text-cream/80">
                        <span class="size-1.5 rounded-full bg-accent" aria-hidden="true"></span>
                        <?= textHtml($badge) ?>
                    </p>
                <?php endif; ?>
                <?php if ($title !== ''): ?>
                    <h2 class="mt-5 max-w-4xl text-3xl font-bold leading-tight tracking-tight sm:text-4xl lg:text-5xl"><?= textHtml($title) ?></h2>
                <?php endif; ?>
                <?php foreach ($paragraphs as $paragraph): ?>
                    <p class="mt-5 max-w-3xl text-lg leading-relaxed text-cream/75"><?= textHtml($paragraph) ?></p>
                <?php endforeach; ?>
                <?php if ($cards !== []): ?>
                    <div class="<?= e($cardsClass) ?>">
                        <?php foreach ($cards as $index => $card): ?>
                            <?php if ($isStats): ?>
                                <div class="group rounded-3xl border border-cream/15 bg-cream/[0.06] p-6 backdrop-blur transition duration-300 hover:-translate-y-1 hover:border-accent/40 hover:bg-cream/[0.09]">
                                    <?php if ($card['note'] !== ''): ?>
                                        <p class="text-4xl font-black tracking-tight text-cream sm:text-5xl"><?= textHtml($card['note']) ?></p>
                                    <?php endif; ?>
                                    <p class="mt-3 leading-relaxed text-cream/70"><?= textHtml($card['text']) ?></p>
                                </div>
                            <?php else: ?>
                                <?php
                                // Плашки «до/после» сохраняют прежний контрастный вид: светлая карточка
                                // на тёмном баннере, первая — с красным акцентом, вторая — с зелёным.
                                $cardShell = 'rounded-2xl border bg-cream p-6 text-ink ' . ($index === 0 ? 'border-bad/30' : 'border-good/40');
                                $labelTone = 'text-xs font-semibold uppercase ' . ($index === 0 ? 'text-bad' : 'text-good');
                                ?>
                                <div class="<?= e($cardShell) ?>">
                                    <?php if ($card['note'] !== ''): ?>
                                        <p class="<?= e($labelTone) ?>"><?= textHtml($card['note']) ?></p>
                                    <?php endif; ?>
                                    <p class="mt-2 text-lg"><?= textHtml($card['text']) ?></p>
                                </div>
                            <?php endif; ?>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
                <?php if ($buttons !== []): ?>
                    <div class="mt-9 flex flex-wrap gap-3">
                        <?php foreach ($buttons as $index => $button): ?>
                            <?php $buttonClass = $index === 0 ? $primaryButton : $secondaryButton; ?>
                            <a class="<?= e($buttonClass) ?>" href="<?= e($button['href']) ?>"<?php if ($button['blank']): ?> target="_blank" rel="noopener noreferrer"<?php endif; ?>><?= textHtml($button['label']) ?></a>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
                <?php if ($note !== ''): ?>
                    <p class="mt-6 text-sm leading-relaxed text-cream/60"><?= textHtml($note) ?></p>
                <?php endif; ?>
            </div>
        </div>
    </section>
<?php endif; ?>
