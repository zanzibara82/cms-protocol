<?php

declare(strict_types=1);

/** @var list<array{title: string, text: string, image: string, href: string}> $cards */
/** @var array<string, string> $head */

$anchor = trim((string) ($head['anchor'] ?? ''));
?>
<section class="py-12"<?php if ($anchor !== ''): ?> id="<?= e($anchor) ?>"<?php endif; ?>>
    <div class="mx-auto max-w-5xl px-4 sm:px-6">
        <?php if (($head['badge'] ?? '') !== ''): ?>
            <p class="text-sm font-semibold uppercase tracking-wide text-ink/70"><?= textHtml((string) $head['badge']) ?></p>
        <?php endif; ?>
        <?php if (($head['title'] ?? '') !== ''): ?>
            <h2 class="mt-2 text-2xl font-bold sm:text-3xl"><?= textHtml((string) $head['title']) ?></h2>
        <?php endif; ?>
        <?php if (($head['lead'] ?? '') !== ''): ?>
            <p class="mt-4 max-w-2xl text-ink/80"><?= textHtml((string) $head['lead']) ?></p>
        <?php endif; ?>
        <div class="mt-8 grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
            <?php foreach ($cards as $card): ?>
                <article class="rounded-xl border border-ink/10 bg-cream p-6">
                    <?php if ($card['image'] !== ''): ?>
                        <img class="mb-4 h-40 w-full rounded-lg object-cover" src="<?= e($card['image']) ?>" alt="">
                    <?php endif; ?>
                    <h3 class="font-semibold">
                        <a class="inline-flex min-h-[44px] items-center hover:underline" href="<?= e($card['href']) ?>"><?= textHtml($card['title']) ?></a>
                    </h3>
                    <?php if ($card['text'] !== ''): ?>
                        <p class="mt-2 text-ink/80"><?= textHtml($card['text']) ?></p>
                    <?php endif; ?>
                </article>
            <?php endforeach; ?>
        </div>
        <?php if (($head['note'] ?? '') !== ''): ?>
            <p class="mt-6 text-sm text-ink/70"><?= textHtml((string) $head['note']) ?></p>
        <?php endif; ?>
    </div>
</section>
