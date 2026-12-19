<?php

declare(strict_types=1);

/** @var array<string, mixed> $section */

// Навигация по разделам страницы в теме «Лендинг»: липкая полоса с пилюлями-якорями.
// В меню идёт короткая подпись из badge, если она задана, иначе заголовок секции.
$links = [];

foreach (pageSections((string) ($section['page_id'] ?? ''), true) as $row) {
    $kind = (string) ($row['kind'] ?? '');
    $anchor = (string) ($row['anchor'] ?? '');
    $title = trim((string) ($row['title'] ?? ''));
    $badge = trim((string) ($row['badge'] ?? ''));

    if ($kind === 'page_nav' || $title === '' || preg_match('/^[a-z0-9-]+$/', $anchor) !== 1) {
        continue;
    }

    $links[] = ['anchor' => $anchor, 'title' => $badge !== '' ? $badge : $title];
}

$anchor = (string) $section['anchor'];
$hasHead = trim((string) $section['badge']) !== ''
    || trim((string) $section['title']) !== ''
    || pagesParagraphs((string) $section['lead_text']) !== [];
?>
<?php if ($links !== []): ?>
    <section class="sticky top-0 z-30 w-full border-b border-ink/10 bg-paper/90 shadow-sm shadow-ink/5 backdrop-blur-xl"<?php if ($anchor !== ''): ?> id="<?= e($anchor) ?>"<?php endif; ?>>
        <?= partial('partials/section-open', ['section' => $section]) ?>
            <?php if ($hasHead): ?>
                <?= partial('sections/head', ['section' => $section, 'tag' => 'h2']) ?>
            <?php endif; ?>
            <nav class="relative no-scrollbar flex items-center gap-1 overflow-x-auto py-2.5" aria-label="Навигация по странице">
                <?php foreach ($links as $link): ?>
                    <a class="inline-flex min-h-[44px] flex-none items-center whitespace-nowrap rounded-full px-4 text-sm font-semibold text-ink/65 transition hover:bg-ink/5 hover:text-ink" href="#<?= e($link['anchor']) ?>"><?= textHtml($link['title']) ?></a>
                <?php endforeach; ?>
            </nav>
        </div>
    </section>
<?php endif; ?>
