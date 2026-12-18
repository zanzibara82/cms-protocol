<?php

declare(strict_types=1);

/** @var array<string, mixed> $block */
/** @var array<string, string> $head */

// Глобальный блок на странице-конструкторе: та же секция с контейнером, что у остальных видов,
// а внутри — общая разметка глобального блока. Заголовок и текст живут в самом блоке, поэтому
// шапка секции (badge/title/lead/note из $head) здесь только даёт якорь для оглавления.
$anchor = trim((string) ($head['anchor'] ?? ''));
?>
<section class="py-12"<?php if ($anchor !== ''): ?> id="<?= e($anchor) ?>"<?php endif; ?>>
    <div class="mx-auto max-w-5xl px-4 sm:px-6">
        <?= partial('content/global-block', ['block' => $block]) /* @safe html */ ?>
    </div>
</section>
