<?php

declare(strict_types=1);

/**
 * Вкладка «ИИ» настроек сайта: модель, ключ и базовый адрес OpenAI-совместимого API.
 * Ключ в разметку не печатается — показывается только признак того, что он сохранён.
 *
 * @var array{model: string, base_url: string, has_key: bool, key_hint: string} $aiSettings
 */

$input = 'mt-1.5 w-full rounded-lg border border-ink/20 bg-white px-3 py-2 text-sm';

$keyHint = $aiSettings['has_key']
    ? 'Ключ сохранён (' . $aiSettings['key_hint'] . '). Оставьте поле пустым, чтобы не менять его.'
    : 'Ключ нигде не показывается и не отправляется в браузер.';

$content = '<section class="space-y-4 rounded-lg border border-ink/10 bg-white p-4">'
    . '<h2 class="text-base font-semibold">Подключение модели</h2>'
    . '<p class="text-sm text-ink/70">Запросы идут с сервера: браузер получает только сгенерированный текст. '
    . 'Подходит любой OpenAI-совместимый API — OpenAI, OpenRouter, Groq или свой прокси.</p>'
    . '<label class="block text-sm"><span class="block font-medium">Модель</span>'
    . '<input class="min-h-[44px] ' . e($input) . '" type="text" name="ai_model"'
    . ' maxlength="' . AI_AGENT_MODEL_MAX . '" value="' . e($aiSettings['model']) . '">'
    . '<span class="mt-1.5 block text-ink/60">Например, gpt-4o-mini. Пустое поле отключает генерацию.</span></label>'
    . '<label class="block text-sm"><span class="block font-medium">Базовый адрес API</span>'
    . '<input class="min-h-[44px] ' . e($input) . '" type="text" name="ai_base_url"'
    . ' maxlength="' . AI_AGENT_BASE_MAX . '" value="' . e($aiSettings['base_url']) . '">'
    . '<span class="mt-1.5 block text-ink/60">Только https и публичный адрес; внутренние сети недоступны.</span></label>'
    . '<label class="block text-sm"><span class="block font-medium">Ключ API</span>'
    . '<input class="min-h-[44px] ' . e($input) . '" type="password" name="ai_api_key"'
    . ' maxlength="' . AI_AGENT_KEY_MAX . '" value="" autocomplete="off">'
    . '<span class="mt-1.5 block text-ink/60">' . e($keyHint) . '</span></label>'
    . adminCheckbox('ai_clear_key', 'Удалить сохранённый ключ', '1', false)
    . '<button class="inline-flex min-h-[44px] items-center rounded-lg bg-ink px-4 text-sm font-medium text-cream hover:opacity-90" type="submit">Сохранить настройки ИИ</button>'
    . '</section>';

/* @safe html */ echo $content;
