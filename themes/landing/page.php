<?php

declare(strict_types=1);

/** @var list<array<string, mixed>> $sections */
/** @var array<string, mixed> $page */
/** @var bool $preview */
/** @var array<string, string> $seo */

// Секции собираются сборкой страницы: известные виды — шаблоны темы или ядра, чужие — вклады
// приложений. На лендинге и пустом макете нет ни хлебных крошек, ни внешнего контейнера: секции
// сами решают, где ограничить текст. На остальных макетах крошки остаются компактной полосой.
$content = pagesSectionsHtml($sections);
$plan = pageLayoutPlan($page['layout'] ?? null);
?>
<?php if (!$plan['blank']): ?>
    <div class="mx-auto w-full max-w-5xl px-4 pt-4 sm:px-6">
        <?= partial('partials/breadcrumbs', ['items' => [ /* @safe html */
            ['label' => 'Главная', 'href' => '/'],
            ['label' => (string) $page['title'], 'href' => ''],
        ]]) ?>
    </div>
<?php endif; ?>
<?php if ($content !== ''): ?><?= $content /* @safe html */ ?><?php endif; ?>
<?php if ($content === ''): ?>
    <section class="w-full py-16">
        <div class="mx-auto max-w-5xl px-4 sm:px-6">
            <?php if ($preview): ?>
                <p class="text-sm font-semibold uppercase tracking-wide text-ink/70">Предпросмотр</p>
            <?php endif; ?>
            <h1 class="text-2xl font-bold sm:text-3xl"><?= e(pageSeoH1($seo ?? [], (string) $page['title'])) ?></h1>
            <p class="mt-3 max-w-2xl text-ink/70">На этой странице пока нет блоков.</p>
        </div>
    </section>
<?php endif; ?>
