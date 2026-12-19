<?php

declare(strict_types=1);

/** @var array<string, string> $head */
/** @var list<array<string, mixed>> $cards */

// Лента новостей на странице-конструкторе: тот же каркас секции, что у остальных видов
// (section + контейнер + общая шапка), и та же карточка ленты, что у раздела «Новости».
// Заголовок, якорь, плашка, лид и примечание приходят из общей шапки секции: пустые поля
// не печатаются общим partial('sections/head').
$anchor = trim((string) ($head['anchor'] ?? ''));
$section = [
    'anchor' => $anchor,
    'badge' => (string) ($head['badge'] ?? ''),
    'title' => (string) ($head['title'] ?? ''),
    'lead_text' => (string) ($head['lead'] ?? ''),
    'note' => (string) ($head['note'] ?? ''),
    'width' => 'standard',
];
?>
<section class="py-12"<?php if ($anchor !== ''): ?> id="<?= e($anchor) ?>"<?php endif; ?>>
    <div class="mx-auto max-w-5xl px-4 sm:px-6">
        <?= partial('sections/head', ['section' => $section, 'tag' => 'h2']) ?>
        <div class="mt-8 grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
            <?php foreach ($cards as $card): ?>
                <?= partial('news/partials/card', ['card' => $card]) /* @safe html */ ?>
            <?php endforeach; ?>
        </div>
        <?php if (($head['note'] ?? '') !== ''): ?>
            <p class="mt-6 text-sm text-ink/70"><?= textHtml((string) $head['note']) ?></p>
        <?php endif; ?>
    </div>
</section>
