<?php

declare(strict_types=1);

/** @var array<string, mixed> $section */

// Первый экран темы «Лендинг»: если задана картинка, она становится фоном на всю секцию,
// поверх ложится тёмный градиент, а текст остаётся слева. Без картинки справа показывается
// стеклянная панель с фактами из примечания секции (части, разделённые «·»). Это не отдельное
// поле данных: панель собирается из того же примечания, поэтому остаётся содержательной.
$paragraphs = pagesParagraphs((string) $section['lead_text']);
$buttons = pagesButtonsOf($section['buttons'] ?? null);
$anchor = (string) $section['anchor'];
$badge = trim((string) $section['badge']);
$title = trim((string) $section['title']);
$note = trim((string) $section['note']);
$image = trim((string) $section['image']);
$hasContent = $badge !== '' || $title !== '' || $paragraphs !== [] || $note !== '' || $buttons !== [];
$primaryButton = 'inline-flex min-h-[44px] items-center justify-center rounded-full bg-cream px-6 py-3 font-semibold text-ink shadow-lg shadow-black/20 transition hover:-translate-y-0.5 hover:bg-cream/90';
$secondaryButton = 'inline-flex min-h-[44px] items-center justify-center rounded-full border border-cream/25 bg-cream/5 px-6 py-3 font-semibold text-cream backdrop-blur transition hover:-translate-y-0.5 hover:border-cream/40 hover:bg-cream/10';
$noteTokens = $note !== ''
    ? array_values(array_filter(array_map('trim', preg_split('/\s*·\s*/u', $note) ?: []), static fn (string $token): bool => $token !== ''))
    : [];
?>
<?php if ($hasContent || $image !== ''): ?>
    <section class="relative flex min-h-svh w-full items-center overflow-hidden bg-ink py-20 text-cream sm:py-24 lg:py-28"<?php if ($anchor !== ''): ?> id="<?= e($anchor) ?>"<?php endif; ?>>
        <?php if ($image !== ''): ?>
            <img class="absolute inset-0 size-full object-cover" src="<?= e($image) ?>" alt="<?= e((string) $section['image_alt']) ?>">
            <div class="absolute inset-0 bg-linear-to-r from-ink/90 via-ink/75 to-ink/40"></div>
        <?php else: ?>
            <div class="landing-grid pointer-events-none absolute inset-0" aria-hidden="true"></div>
            <div class="pointer-events-none absolute -left-32 top-10 h-96 w-96 rounded-full bg-accent/30 blur-3xl" aria-hidden="true"></div>
            <div class="pointer-events-none absolute -right-24 bottom-0 h-[30rem] w-[30rem] rounded-full bg-cream/10 blur-3xl" aria-hidden="true"></div>
        <?php endif; ?>
        <div class="relative w-full">
            <?= partial('partials/section-open', ['section' => $section]) ?>
                <?php if ($image === ''): ?>
                    <div class="grid items-center gap-12 lg:grid-cols-12 lg:gap-10">
                        <div class="lg:col-span-7">
                <?php endif; ?>
                <?php if ($badge !== ''): ?>
                    <p class="inline-flex items-center gap-2 rounded-full border border-cream/15 bg-cream/5 px-4 py-2 text-xs font-bold uppercase tracking-[0.16em] text-cream/80 backdrop-blur">
                        <span class="size-2 rounded-full bg-accent" aria-hidden="true"></span>
                        <?= textHtml($badge) ?>
                    </p>
                <?php endif; ?>
                <?php if ($title !== ''): ?>
                    <h1 class="mt-5 max-w-4xl text-4xl font-bold leading-[1.06] tracking-tight sm:text-5xl lg:text-6xl xl:text-7xl"><?= textHtml($title) ?></h1>
                <?php endif; ?>
                <?php foreach ($paragraphs as $paragraph): ?>
                    <p class="mt-6 max-w-2xl text-lg leading-relaxed text-cream/80"><?= textHtml($paragraph) ?></p>
                <?php endforeach; ?>
                <?php if ($note !== '' && $image !== ''): ?>
                    <p class="mt-5 text-sm font-medium text-cream/70"><?= textHtml($note) ?></p>
                <?php endif; ?>
                <?php if ($buttons !== []): ?>
                    <div class="mt-9 flex flex-wrap gap-3">
                        <?php foreach ($buttons as $index => $button): ?>
                            <?php $buttonClass = $index === 0 ? $primaryButton : $secondaryButton; ?>
                            <a class="<?= e($buttonClass) ?>" href="<?= e($button['href']) ?>"<?php if ($button['blank']): ?> target="_blank" rel="noopener noreferrer"<?php endif; ?>><?= textHtml($button['label']) ?></a>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
                <?php if ($image === ''): ?>
                        </div>
                        <div class="lg:col-span-5">
                            <div class="relative overflow-hidden rounded-[2rem] border border-cream/15 bg-cream/[0.07] p-5 shadow-2xl shadow-black/25 backdrop-blur-xl sm:p-6">
                                <div class="pointer-events-none absolute -right-12 -top-12 h-44 w-44 rounded-full bg-accent/30 blur-3xl" aria-hidden="true"></div>
                                <div class="relative flex items-center justify-between gap-3 border-b border-cream/10 pb-4">
                                    <div class="flex items-center gap-2">
                                        <span class="size-2.5 rounded-full bg-bad/70" aria-hidden="true"></span>
                                        <span class="size-2.5 rounded-full bg-accent/80" aria-hidden="true"></span>
                                        <span class="size-2.5 rounded-full bg-good/80" aria-hidden="true"></span>
                                        <span class="ml-2 text-sm font-semibold tracking-tight">NovaCMS <span class="text-cream/50">2.4</span></span>
                                    </div>
                                    <span class="rounded-full border border-good/40 bg-good/15 px-3 py-1 text-[11px] font-bold uppercase tracking-[0.14em] text-emerald-200">PHP 8.2+</span>
                                </div>
                                <?php if ($noteTokens !== []): ?>
                                    <ul class="relative mt-4 space-y-2.5">
                                        <?php foreach ($noteTokens as $token): ?>
                                            <li class="flex min-h-[52px] items-center gap-3 rounded-2xl border border-cream/10 bg-cream/[0.06] px-4 py-3 text-base font-semibold">
                                                <span class="flex size-7 flex-none items-center justify-center rounded-full bg-accent/30 text-orange-200" aria-hidden="true">
                                                    <svg class="size-4" viewBox="0 0 24 24" fill="none"><path d="m5 12.5 4.2 4.2L19 7" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"></path></svg>
                                                </span>
                                                <span><?= textHtml($token) ?></span>
                                            </li>
                                        <?php endforeach; ?>
                                    </ul>
                                <?php endif; ?>
                                <p class="relative mt-4 flex flex-wrap items-center gap-x-3 gap-y-1 border-t border-cream/10 pt-4 text-xs font-medium text-cream/55">
                                    <span>Без Composer</span>
                                    <span aria-hidden="true">·</span>
                                    <span>CSP <code class="font-mono">'self'</code></span>
                                    <span aria-hidden="true">·</span>
                                    <span>WCAG AA</span>
                                </p>
                            </div>
                        </div>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </section>
<?php endif; ?>
