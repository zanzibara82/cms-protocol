<?php

declare(strict_types=1);

/** @var array<string, mixed> $section */

// Вопросы и ответы в теме «Лендинг»: нативные details/summary без собственного скрипта,
// первая строка не раскрывается принудительно. Разметка FAQPage уезжает в <head> через
// pagesHeadFragment(), как и во встроенном шаблоне.
$items = array_values(array_filter(
    pagesItemsOf($section['items'] ?? null),
    static fn (array $row): bool => trim((string) ($row['title'] ?? '')) !== ''
));
$anchor = (string) $section['anchor'];
?>
<section class="w-full bg-cream py-16 sm:py-24"<?php if ($anchor !== ''): ?> id="<?= e($anchor) ?>"<?php endif; ?>>
    <?= partial('partials/section-open', ['section' => $section]) ?>
        <?= partial('sections/head', ['section' => $section, 'tag' => 'h2']) ?>
        <?php if ($items !== []): ?>
            <?php pagesHeadFragment(pagesFaqLd($items)); ?>
            <div class="mt-10 space-y-3">
                <?php foreach ($items as $row): ?>
                    <?php $answer = trim((string) ($row['text'] ?? '')); ?>
                    <details class="rounded-2xl border border-ink/10 bg-paper px-5 open:border-accent/30 sm:px-6">
                        <summary class="faq-summary flex min-h-[44px] cursor-pointer items-center justify-between gap-4 py-4 text-left text-lg font-semibold">
                            <span><?= textHtml((string) $row['title']) ?></span>
                            <span class="faq-chevron flex-none text-2xl leading-none text-accent" aria-hidden="true">+</span>
                        </summary>
                        <?php if ($answer !== ''): ?>
                            <p class="pb-5 leading-relaxed text-ink/70"><?= textHtml($answer) ?></p>
                        <?php endif; ?>
                    </details>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</section>
