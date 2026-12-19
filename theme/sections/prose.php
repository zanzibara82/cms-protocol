<?php

declare(strict_types=1);

/** @var array<string, mixed> $section */

// Текстовый блок: шапка (надзаголовок, заголовок, абзацы лида) живёт в общем частичном,
// примечание печатается после абзацев мелким текстом.
$anchor = (string) $section['anchor'];
$note = (string) $section['note'];
?>
<section class="py-12"<?php if ($anchor !== ''): ?> id="<?= e($anchor) ?>"<?php endif; ?>>
    <?= partial('partials/section-open', ['section' => $section]) ?>
        <?= partial('sections/head', ['section' => $section, 'tag' => 'h2']) ?>
        <?php if ($note !== ''): ?>
            <p class="mt-6 text-sm text-ink/70"><?= textHtml($note) ?></p>
        <?php endif; ?>
    </div>
</section>
