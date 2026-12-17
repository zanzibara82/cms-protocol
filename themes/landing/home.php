<?php

declare(strict_types=1);

/** @var list<array<string, mixed>> $sections */
/** @var array<string, string> $seo */

// Главная темы «Лендинг»: секции идут полноширинными блоками без внешнего контейнера — их
// собственные подложки и медиа доходят до краёв экрана. Без секций остаётся та же заглушка,
// что у встроенной темы, но с внутренними полями: страница не выглядит обрезанной по краям.
if ($sections === []) {
    ?>
<section class="w-full bg-paper py-20">
    <div class="mx-auto max-w-5xl px-4 sm:px-6">
        <h1 class="text-3xl font-bold sm:text-5xl"><?= e(pageSeoH1($seo ?? [], (string) configValue('SITE_NAME', 'Школа'))) ?></h1>
        <p class="mt-4 max-w-2xl text-lg text-ink/70">
            Сайт собирается на собственной CMS: ядро отвечает за маршруты, доступ и обновления, а разделы живут
            в приложениях.
        </p>
        <p class="mt-8"><a class="inline-flex min-h-[44px] items-center rounded-lg bg-ink px-5 py-2.5 font-semibold text-cream hover:opacity-90" href="/news">Читать новости</a></p>
    </div>
<?php region('home'); ?>
</section>
    <?php
} else {
    $content = pagesSectionsHtml($sections);
    ?>
<?= $content /* @safe html */ ?>
<?php region('home'); ?>
    <?php
}
?>
