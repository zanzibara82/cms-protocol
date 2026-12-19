<?php

declare(strict_types=1);

/** @var array<string, mixed> $section */

// Промо-блок: код, срок действия и кнопка. Строка items несёт промокод в title, ISO-дату
// окончания в text и подпись в note. Живой счётчик правит внешний скрипт — CSP запрещает inline JS.
$promoRows = pagesItemsOf($section['items'] ?? null);
$first = $promoRows[0] ?? [];
$code = trim((string) ($first['title'] ?? ''));
$endsAt = trim((string) ($first['text'] ?? ''));
$codeNote = trim((string) ($first['note'] ?? ''));
$buttons = pagesButtonsOf($section['buttons'] ?? null);
$anchor = (string) $section['anchor'];
$note = trim((string) ($section['note'] ?? ''));
$image = trim((string) ($section['image'] ?? ''));

$remaining = '';
if ($endsAt !== '') {
    $ends = parseFormDateTime($endsAt);
    $now = nowUtc();
    if ($ends === null) {
        $remaining = 'Срок указан неверно';
    } elseif ($ends->getTimestamp() <= $now->getTimestamp()) {
        $remaining = 'Акция завершилась';
    } else {
        $seconds = $ends->getTimestamp() - $now->getTimestamp();
        $days = intdiv($seconds, 86400);
        $hours = intdiv($seconds % 86400, 3600);
        $minutes = intdiv($seconds % 3600, 60);
        $remaining = 'Осталось ' . $days . ' д. ' . $hours . ' ч. ' . $minutes . ' мин.';
    }
}

if ($endsAt !== '') {
    pagesHeadFragment('<script src="/assets/js/promo-countdown.js" defer></script>');
}
?>
<?php if ($code !== '' || $remaining !== '' || $buttons !== []): ?>
    <section class="py-12"<?php if ($anchor !== ''): ?> id="<?= e($anchor) ?>"<?php endif; ?>>
        <?= partial('partials/section-open', ['section' => $section]) ?>
            <?= partial('sections/head', ['section' => $section, 'tag' => 'h2']) ?>
            <div class="mt-8 grid gap-6 sm:grid-cols-2">
                <div class="rounded-xl border border-accent/30 bg-accent/10 p-6">
                    <?php if ($code !== ''): ?>
                        <p class="text-sm font-semibold uppercase tracking-wide text-accent">Промокод</p>
                        <p class="mt-2 text-3xl font-bold tracking-wide"><?= textHtml($code) ?></p>
                    <?php endif; ?>
                    <?php if ($codeNote !== ''): ?>
                        <p class="mt-2 text-ink/70"><?= textHtml($codeNote) ?></p>
                    <?php endif; ?>
                    <?php if ($endsAt !== ''): ?>
                        <p class="mt-4 text-lg font-semibold" data-promo-countdown data-ends-at="<?= e($endsAt) ?>"><?= textHtml($remaining) ?></p>
                    <?php endif; ?>
                    <?php if ($buttons !== []): ?>
                        <div class="mt-6 flex flex-wrap gap-3">
                            <?php foreach ($buttons as $button): ?>
                                <a class="inline-flex min-h-[44px] items-center rounded-lg bg-ink px-4 py-2 text-sm font-medium text-cream hover:opacity-90" href="<?= e((string) $button['href']) ?>"<?php if (!empty($button['blank'])): ?> target="_blank" rel="noopener noreferrer"<?php endif; ?>><?= textHtml((string) $button['label']) ?></a>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>
                <?php if ($image !== ''): ?>
                    <div class="rounded-xl border border-ink/10 bg-cream p-4">
                        <img class="w-full rounded-lg object-cover" src="<?= e($image) ?>" alt="<?= e((string) ($section['image_alt'] ?? '')) ?>">
                    </div>
                <?php endif; ?>
            </div>
            <?php if ($note !== ''): ?>
                <p class="mt-6 text-sm text-ink/70"><?= textHtml($note) ?></p>
            <?php endif; ?>
        </div>
    </section>
<?php endif; ?>
