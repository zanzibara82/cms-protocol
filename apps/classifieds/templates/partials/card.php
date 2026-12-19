<?php

declare(strict_types=1);

/**
 * Карточка объявления: картинка, цена, заголовок, место и дата. Вид «список» кладёт
 * картинку слева, «сетка» — сверху.
 *
 * @var array<string, mixed> $listing
 * @var string $view grid или list
 */
$view = isset($view) && is_string($view) ? $view : 'grid';
$href = '/classifieds/' . rawurlencode((string) $listing['slug']);
$price = classifiedsPriceLabel(
    $listing['price'] === null ? null : (float) $listing['price'],
    (int) $listing['negotiable'] === 1
);
$date = formatRuDate(fromDb((string) $listing['created_at']));
$list = $view === 'list';
$featuredUntil = fromDb((string) ($listing['featured_until'] ?? ''));
$featured = $featuredUntil !== null && $featuredUntil > nowUtc();
$vehicleLine = classifiedsVehicleCardLine($listing);
$conditionLabel = classifiedsVehicleConditionLabel(isset($listing['condition_type']) ? (string) $listing['condition_type'] : null);
$isSalon = (string) ($listing['seller_type'] ?? 'PRIVATE') === 'SALON';
$salonName = trim((string) ($listing['salon_name'] ?? ''));
?>
<article class="<?= e($list ? 'flex h-full gap-4 rounded-xl border border-ink/10 bg-white p-3' : 'flex h-full flex-col overflow-hidden rounded-xl border border-ink/10 bg-white') ?>">
    <a class="block min-h-[44px] <?= e($list ? 'w-32 shrink-0 overflow-hidden rounded-lg bg-cream sm:w-48' : 'aspect-[4/3] bg-cream') ?>" href="<?= e($href) ?>">
        <?php if ((string) ($listing['image'] ?? '') !== ''): ?>
            <img class="h-full w-full object-cover" src="<?= e((string) $listing['image']) ?>" alt="" loading="lazy">
        <?php else: ?>
            <span class="flex h-full items-center justify-center text-sm text-ink/70">Без фото</span>
        <?php endif; ?>
    </a>
    <div class="<?= e($list ? 'flex flex-1 flex-col gap-1 py-1' : 'flex flex-1 flex-col gap-1 p-4') ?>">
        <p class="text-lg font-semibold tabular-nums"><?= e($price) ?></p>
        <h3 class="font-medium">
            <a class="inline-flex min-h-[44px] items-center underline-offset-4 hover:underline" href="<?= e($href) ?>"><?= e((string) $listing['title']) ?></a>
        </h3>
        <?php if ($vehicleLine !== ''): ?>
            <p class="text-sm text-ink/70"><?= e($vehicleLine) ?></p>
        <?php endif; ?>
        <?php if ($featured || $conditionLabel !== '' || $isSalon || (int) ($listing['exchange'] ?? 0) === 1): ?>
            <p class="flex flex-wrap gap-1.5 text-xs font-medium">
                <?php if ($featured): ?><span class="rounded bg-accent/20 px-2 py-0.5">Выделено</span><?php endif; ?>
                <?php if ($conditionLabel !== ''): ?><span class="rounded bg-ink/10 px-2 py-0.5"><?= e($conditionLabel) ?></span><?php endif; ?>
                <?php if ($isSalon): ?><span class="rounded bg-cream px-2 py-0.5"><?= e($salonName !== '' ? 'Автосалон: ' . $salonName : 'Автосалон') ?></span><?php endif; ?>
                <?php if ((int) ($listing['exchange'] ?? 0) === 1): ?><span class="rounded bg-cream px-2 py-0.5">Обмен</span><?php endif; ?>
            </p>
        <?php endif; ?>
        <p class="mt-auto flex flex-wrap gap-x-3 text-sm text-ink/70">
            <?php if ((string) ($listing['location'] ?? '') !== ''): ?>
                <span><?= e((string) $listing['location']) ?></span>
            <?php endif; ?>
            <?php if ($date !== ''): ?>
                <span><?= e($date) ?></span>
            <?php endif; ?>
        </p>
    </div>
</article>
