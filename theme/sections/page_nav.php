<?php

declare(strict_types=1);

/** @var array<string, mixed> $section */

// Навигация по разделам текущей страницы. Пункты собираются из секций с якорем и заголовком,
// поэтому не нужно поддерживать отдельный справочник: порядок тот же, что и на странице.
$links = [];
foreach (pageSections((string) ($section['page_id'] ?? ''), true) as $row) {
    $kind = (string) ($row['kind'] ?? '');
    $anchor = (string) ($row['anchor'] ?? '');
    $title = trim((string) ($row['title'] ?? ''));

    if ($kind === 'page_nav' || $title === '' || preg_match('/^[a-z0-9-]+$/', $anchor) !== 1) {
        continue;
    }

    $links[] = ['anchor' => $anchor, 'title' => $title];
}

$anchor = (string) $section['anchor'];
?>
<?php if ($links !== []): ?>
    <section class="py-4"<?php if ($anchor !== ''): ?> id="<?= e($anchor) ?>"<?php endif; ?>>
        <nav class="sticky top-4 z-20 rounded-lg border border-ink/10 bg-cream p-3" aria-label="Навигация по странице">
            <?= partial('sections/head', ['section' => $section, 'tag' => 'h2']) ?>
            <ul class="mt-2 flex flex-wrap gap-2">
                <?php foreach ($links as $link): ?>
                    <li>
                        <a class="inline-flex min-h-[44px] items-center rounded-lg border border-ink/10 px-3 text-sm hover:bg-ink/5" href="#<?= e($link['anchor']) ?>"><?= textHtml($link['title']) ?></a>
                    </li>
                <?php endforeach; ?>
            </ul>
        </nav>
    </section>
<?php endif; ?>
