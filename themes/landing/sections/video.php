<?php

declare(strict_types=1);

/** @var array<string, mixed> $section */

// Видео лендинга: плеер и постер занимают всю ширину секции — без скруглений, боковых полей и
// внешнего контейнера. Строка items — один ролик. video — путь к собственному файлу сайта
// (страница живёт под строгой CSP: чужие площадки и не-видео файлы плеером не становятся),
// image — обложка до старта, title и text — подпись под плеером. Ролик без опознанного
// видеофайла не печатается; секция без единого ролика остаётся пустым местом.
$clips = [];

foreach (pagesItemsOf($section['items'] ?? null) as $row) {
    $src = pagesVideoFile($row['video'] ?? null);

    if ($src === '') {
        continue;
    }

    $captionParts = array_values(array_filter([
        trim((string) ($row['title'] ?? '')),
        trim((string) ($row['text'] ?? '')),
    ], static fn (string $part): bool => $part !== ''));

    $clips[] = [
        'src' => $src,
        'poster' => trim((string) ($row['image'] ?? '')),
        'caption' => implode(' — ', $captionParts),
    ];
}

$buttons = pagesButtonsOf($section['buttons'] ?? null);
$anchor = (string) $section['anchor'];
$hasHead = trim((string) $section['badge']) !== ''
    || trim((string) $section['title']) !== ''
    || pagesParagraphs((string) $section['lead_text']) !== [];
// Класс сетки собирается в переменную: PHP-блок внутри class читается стражем стилей именем
// класса («if»), а e() печатает собранную строку. Несколько роликов идут горизонтальными
// полосами друг под другом с небольшим зазором, каждый — во всю ширину.
$videosClass = 'w-full' . ($hasHead ? ' mt-10' : '') . (count($clips) > 1 ? ' space-y-6' : '');
?>
<?php if ($clips !== []): ?>
    <section class="w-full py-12"<?php if ($anchor !== ''): ?> id="<?= e($anchor) ?>"<?php endif; ?>>
        <?php if ($hasHead): ?>
            <?= partial('partials/section-open', ['section' => $section]) ?>
                <?= partial('sections/head', ['section' => $section, 'tag' => 'h2']) ?>
            </div>
        <?php endif; ?>
        <div class="<?= e($videosClass) ?>">
            <?php foreach ($clips as $clip): ?>
                <figure class="w-full">
                    <video class="block aspect-video w-full bg-ink object-contain" controls preload="metadata" src="<?= e($clip['src']) ?>"<?php if ($clip['poster'] !== ''): ?> poster="<?= e($clip['poster']) ?>"<?php endif; ?>></video>
                    <?php if ($clip['caption'] !== ''): ?>
                        <figcaption class="mx-auto w-full max-w-5xl px-4 py-3 text-sm text-ink/70 sm:px-6"><?= textHtml($clip['caption']) ?></figcaption>
                    <?php endif; ?>
                </figure>
            <?php endforeach; ?>
        </div>
        <?php if ($buttons !== []): ?>
            <?= partial('partials/section-open', ['section' => $section]) ?>
                <div class="mt-8 flex flex-wrap gap-3">
                    <?php foreach ($buttons as $button): ?>
                        <a class="inline-flex min-h-[44px] items-center justify-center rounded-lg bg-ink px-5 py-2.5 font-semibold text-cream hover:opacity-90" href="<?= e($button['href']) ?>"<?php if ($button['blank']): ?> target="_blank" rel="noopener noreferrer"<?php endif; ?>><?= textHtml($button['label']) ?></a>
                    <?php endforeach; ?>
                </div>
            </div>
        <?php endif; ?>
    </section>
<?php endif; ?>
