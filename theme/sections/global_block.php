<?php

declare(strict_types=1);

/** @var array<string, mixed> $block */
/** @var array<string, string> $head */

// Глобальный блок на странице-конструкторе: та же секция с контейнером, что у остальных видов,
// а внутри — шапка секции (badge/title/lead/note из $head), общая разметка глобального блока
// и примечание секции. Слаг блока приходит в $block.
$anchor = trim((string) ($head['anchor'] ?? ''));
$note = trim((string) ($head['note'] ?? ''));
$section = [
    'anchor' => $anchor,
    'badge' => (string) ($head['badge'] ?? ''),
    'title' => (string) ($head['title'] ?? ''),
    'lead_text' => (string) ($head['lead'] ?? ''),
    'note' => $note,
    'width' => 'standard',
];
?>
<section class="py-12"<?php if ($anchor !== ''): ?> id="<?= e($anchor) ?>"<?php endif; ?>>
    <div class="mx-auto max-w-5xl px-4 sm:px-6">
        <?= partial('sections/head', ['section' => $section, 'tag' => 'h2']) ?>
        <div class="mt-6">
            <?= partial('content/global-block', ['block' => $block]) /* @safe html */ ?>
        </div>
        <?php if ($note !== ''): ?>
            <p class="mt-6 text-sm text-ink/70"><?= textHtml($note) ?></p>
        <?php endif; ?>
    </div>
</section>
