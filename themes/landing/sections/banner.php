<?php

declare(strict_types=1);

/** @var array<string, mixed> $section */

// Баннер лендинга: картинка на всю ширину секции, поверх неё тёмный градиент — светлый текст
// читается на любом снимке. Карточки «до/после» живут в items: note — надпись («До», «После»),
// text — содержание. Карточка без текста не печатается: пустая плашка ничего не сообщает, как
// и в ядре. Примечание секции — сноска под карточками и кнопками.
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
$primaryButton = 'inline-flex min-h-[44px] items-center justify-center rounded-lg bg-cream px-5 py-2.5 font-semibold text-ink hover:bg-cream/90';
$secondaryButton = 'inline-flex min-h-[44px] items-center justify-center rounded-lg border border-cream/40 bg-ink/20 px-5 py-2.5 font-semibold text-cream hover:bg-cream/10';
// Четыре карточки — это полоса показателей: на широком экране они встают в один ряд.
$cardsClass = count($cards) === 4
    ? 'mt-8 grid gap-4 sm:grid-cols-2 lg:grid-cols-4'
    : 'mt-8 grid gap-4 sm:grid-cols-2';
?>
<?php if ($hasContent): ?>
    <section class="relative w-full overflow-hidden bg-ink py-20 text-cream sm:py-28"<?php if ($anchor !== ''): ?> id="<?= e($anchor) ?>"<?php endif; ?>>
        <?php if ($image !== ''): ?>
            <img class="absolute inset-0 size-full object-cover" src="<?= e($image) ?>" alt="<?= e((string) $section['image_alt']) ?>">
            <div class="absolute inset-0 bg-linear-to-r from-ink/95 via-ink/80 to-ink/50"></div>
        <?php else: ?>
            <div class="pointer-events-none absolute -right-24 -top-24 h-96 w-96 rounded-full bg-accent/20 blur-3xl" aria-hidden="true"></div>
            <div class="pointer-events-none absolute -left-24 bottom-0 h-72 w-72 rounded-full bg-cream/10 blur-3xl" aria-hidden="true"></div>
        <?php endif; ?>
        <div class="relative w-full">
            <?= partial('partials/section-open', ['section' => $section]) ?>
                <?php if ($badge !== ''): ?>
                    <p class="text-sm font-semibold uppercase tracking-wide text-cream/80"><?= textHtml($badge) ?></p>
                <?php endif; ?>
                <?php if ($title !== ''): ?>
                    <h2 class="mt-2 max-w-4xl text-3xl font-bold sm:text-4xl lg:text-5xl"><?= textHtml($title) ?></h2>
                <?php endif; ?>
                <?php foreach ($paragraphs as $paragraph): ?>
                    <p class="mt-4 max-w-3xl text-lg text-cream/85"><?= textHtml($paragraph) ?></p>
                <?php endforeach; ?>
                <?php if ($cards !== []): ?>
                    <div class="<?= e($cardsClass) ?>">
                        <?php foreach ($cards as $index => $card): ?>
                            <?php
                            // Класс плашки собирается в переменную: PHP-блок внутри class читается
                            // стражем стилей именем класса («0», «if»), а e() печатает готовую строку.
                            $cardShell = 'rounded-2xl border bg-cream p-6 text-ink ' . ($index === 0 ? 'border-bad/30' : 'border-good/40');
                            $labelTone = 'text-xs font-semibold uppercase ' . ($index === 0 ? 'text-bad' : 'text-good');
                            ?>
                            <div class="<?= e($cardShell) ?>">
                                <?php if ($card['note'] !== ''): ?>
                                    <p class="<?= e($labelTone) ?>"><?= textHtml($card['note']) ?></p>
                                <?php endif; ?>
                                <p class="mt-2 text-lg"><?= textHtml($card['text']) ?></p>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
                <?php if ($buttons !== []): ?>
                    <div class="mt-8 flex flex-wrap gap-3">
                        <?php foreach ($buttons as $index => $button): ?>
                            <?php $buttonClass = $index === 0 ? $primaryButton : $secondaryButton; ?>
                            <a class="<?= e($buttonClass) ?>" href="<?= e($button['href']) ?>"<?php if ($button['blank']): ?> target="_blank" rel="noopener noreferrer"<?php endif; ?>><?= textHtml($button['label']) ?></a>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
                <?php if ($note !== ''): ?>
                    <p class="mt-6 text-sm text-cream/70"><?= textHtml($note) ?></p>
                <?php endif; ?>
            </div>
        </div>
    </section>
<?php endif; ?>
