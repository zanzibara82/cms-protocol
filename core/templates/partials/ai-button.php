<?php

declare(strict_types=1);

/** @var string $field имя текстового поля, которое заполняет генерация */
/** @var string $prompt задача для модели */

// Кнопка рядом с текстовым полем. Скрипт читает data-атрибуты и подставляет ответ в поле;
// без JavaScript кнопка остаётся неактивной, но обычная форма работает как раньше.
?>
<button class="inline-flex min-h-[44px] min-w-[44px] shrink-0 items-center justify-center rounded-lg border border-ink/20 bg-white hover:bg-ink/5"
        type="button" data-ai-button data-ai-target="<?= e($field) ?>" data-ai-prompt="<?= e($prompt) ?>"
        aria-label="Сгенерировать текст с ИИ" title="Сгенерировать текст с ИИ">
    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" aria-hidden="true">
        <path d="M12 2l1.6 5.4L19 9l-5.4 1.6L12 16l-1.6-5.4L5 9l5.4-1.6L12 2zM19 15l.8 2.2L22 18l-2.2.8L19 21l-.8-2.2L16 18l2.2-.8L19 15z"
              stroke="currentColor" stroke-width="1.6" stroke-linejoin="round"/>
    </svg>
</button>
