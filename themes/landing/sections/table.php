<?php

declare(strict_types=1);

/** @var array<string, mixed> $section */

// Ведомость в теме «Лендинг»: крупная таблица на светлой подложке с горизонтальной прокруткой
// на узком экране. Строка без названия или без значения и примечания не печатается — как в ядре.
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
?>
<?php if ($rows !== []): ?>
    <section class="w-full bg-paper py-16 sm:py-24"<?php if ($anchor !== ''): ?> id="<?= e($anchor) ?>"<?php endif; ?>>
        <?= partial('partials/section-open', ['section' => $section]) ?>
            <?= partial('sections/head', ['section' => $section, 'tag' => 'h2']) ?>
            <div class="relative mt-10 overflow-x-auto rounded-3xl border border-ink/10 bg-cream shadow-sm">
                <table class="w-full min-w-[640px] text-left text-base">
                    <thead class="border-b border-ink/10 text-sm uppercase tracking-widest text-ink/70">
                        <tr>
                            <th class="px-6 py-4 font-semibold" scope="col">Что</th>
                            <th class="px-6 py-4 font-semibold" scope="col">Подробности</th>
                            <th class="px-6 py-4 font-semibold" scope="col">Примечание</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-ink/10">
                        <?php foreach ($rows as $row): ?>
                            <tr class="align-top transition hover:bg-paper/70">
                                <th class="px-6 py-5 font-bold text-ink" scope="row"><?= textHtml($row['title']) ?></th>
                                <td class="px-6 py-5 leading-relaxed text-ink/75"><?= textHtml($row['text']) ?></td>
                                <td class="px-6 py-5 text-sm leading-relaxed text-ink/70"><?= textHtml($row['note']) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <?php if ($note !== ''): ?>
                <p class="mt-6 text-sm text-ink/70"><?= textHtml($note) ?></p>
            <?php endif; ?>
        </div>
    </section>
<?php endif; ?>
