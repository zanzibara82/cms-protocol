<?php

declare(strict_types=1);

/** @var array<string, mixed> $section */
/** @var string $align выравнивание содержимого (text-center у полосы и призыва) */

// Открывающий контейнер секции по её ширине. В теме лендинга «во всю ширину» — это край экрана
// без ограничителя, но с читаемыми боковыми полями: контейнер держит только содержимое, а
// подложка и медиа печатаются на самом <section>, поэтому картинка или видео остаются
// бесшовными и не получают боковых отступов.
$plan = sectionWidthPlan($section['width'] ?? null, $section['width_custom'] ?? null);
$width = $plan['width'];
$custom = $plan['custom'];
$alignClass = trim((string) ($align ?? ''));

$class = match ($width) {
    'wide' => 'mx-auto max-w-7xl px-4 sm:px-6',
    'full' => 'w-full px-4 sm:px-6 lg:px-10',
    'custom' => 'mx-auto px-4 sm:px-6',
    default => 'mx-auto max-w-5xl px-4 sm:px-6',
};

if ($alignClass !== '') {
    $class .= ' ' . $alignClass;
}

// Своя ширина — единственная, у которой есть значение от человека: предел уже подрезан правилом.
$style = $width === 'custom' ? 'max-width: ' . $custom . 'px' : '';
?>
<div class="<?= e($class) ?>"<?php if ($style !== ''): ?> style="<?= e($style) ?>"<?php endif; ?>>
