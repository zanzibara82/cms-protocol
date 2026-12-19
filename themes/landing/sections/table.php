<?php

declare(strict_types=1);

/** @var array<string, mixed> $section */

// Ведомость в теме «Лендинг»: крупная таблица со скруглённой рамкой и горизонтальной
// прокруткой на узком экране. Строки без заголовка или без содержимого пропускаются.
$rows = [];

foreach (pagesItemsOf($section['items'] ?? null) as $row) {
    $title = trim((string) ($row['title'] ?? ''));
    $text = trim((string) ($row['text'] ?? ''));
    $note = trim((string) ($row['note'] ?? ''));

    if ($title === '' || ($text === '' && $note === '')) {
        continue;
    }

    $rows[] = ['title' => $title, 'text' => $text, 'note' => $note];
}

$anchor = (string) $section['anchor'];
$note = trim((string) $section['note']);
$badge = trim((string) $section['badge']);
$title = trim((string) $section['title']);
$paragraphs = pagesParagraphs((string) $section['lead_text']);
?>
<?php if ($rows !== []): ?>
    <section class="relative w-full overflow-hidden bg-paper py-20 sm:py-28"<?php if ($anchor !== ''): ?> id="<?= e($anchor) ?>"<?php endif; ?>>
        <?= partial('partials/section-open', ['section' => $section]) ?>
            <div class="max-w-3xl">
                <?php if ($badge !== ''): ?>
                    <p class="inline-flex items-center gap-2 rounded-full border border-accent/20 bg-accent/10 px-4 py-1.5 text-xs font-bold uppercase tracking-[0.18em] text-accent">
                        <span class="size-1.5 rounded-full bg-accent" aria-hidden="true"></span>
                        <?= textHtml($badge) ?>
                    </p>
                <?php endif; ?>
                <?php if ($title !== ''): ?>
                    <h2 class="mt-5 text-3xl font-bold leading-[1.08] tracking-tight sm:text-4xl lg:text-[2.65rem]"><?= textHtml($title) ?></h2>
                <?php endif; ?>
                <?php foreach ($paragraphs as $paragraph): ?>
                    <p class="mt-5 text-lg leading-relaxed text-ink/70"><?= textHtml($paragraph) ?></p>
                <?php endforeach; ?>
            </div>
            <div class="relative mt-10 overflow-x-auto rounded-3xl border border-ink/10 bg-cream shadow-sm">
                <table class="w-full min-w-[680px] text-left text-base">
                    <thead class="border-b border-ink/10 bg-paper/60 text-xs uppercase tracking-[0.16em] text-ink/60">
                        <tr>
                            <th class="px-6 py-4 font-bold" scope="col">Раздел</th>
                            <th class="px-6 py-4 font-bold" scope="col">Что внутри</th>
                            <th class="px-6 py-4 font-bold" scope="col">Примечание</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-ink/10">
                        <?php foreach ($rows as $row): ?>
                            <tr class="align-top transition hover:bg-paper/70">
                                <th class="px-6 py-5 font-bold tracking-tight text-ink" scope="row"><?= textHtml($row['title']) ?></th>
                                <td class="px-6 py-5 leading-relaxed text-ink/75"><?= textHtml($row['text']) ?></td>
                                <td class="px-6 py-5 text-sm leading-relaxed text-ink/65">
                                    <?php if ($row['note'] !== ''): ?>
                                        <span class="inline-flex rounded-full border border-ink/10 bg-paper px-3 py-1 font-medium text-ink/70"><?= textHtml($row['note']) ?></span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <?php if ($note !== ''): ?>
                <p class="mt-6 text-sm leading-relaxed text-ink/65"><?= textHtml($note) ?></p>
            <?php endif; ?>
        </div>
    </section>
<?php endif; ?>
