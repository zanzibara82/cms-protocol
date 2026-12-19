<?php

declare(strict_types=1);

// Весь вывод проходит через e(): шаблон, который напечатал переменную напрямую, — находка стража.
// HTML-сущности из текстовых полей (&nbsp;, &mdash;, &laquo; и т. п.) раскодируются один раз
// и затем экранируются заново: так автор может управлять типографикой (неразрывный пробел
// после короткого предлога), но подставить разметку через сущности нельзя.
function e(?string $value): string
{
    $decoded = html_entity_decode((string) $value, ENT_QUOTES | ENT_HTML5, 'UTF-8');

    return htmlspecialchars($decoded, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/**
 * Текст из текстового поля блока: HTML-сущности (включая &nbsp;) и безопасные строчные теги
 * без атрибутов (<b>, <strong>, <i>, <em>, <u>, <s>, <sub>, <sup>, <br>). Остальные теги,
 * теги с атрибутами и скрипты печатаются как обычный текст — разметка остаётся безопасной.
 */
function textHtml(?string $value): string
{
    $text = (string) $value;
    $parts = preg_split('/(<[^>]*>)/u', $text, -1, PREG_SPLIT_DELIM_CAPTURE);

    if ($parts === false) {
        return e($text);
    }

    $out = '';

    foreach ($parts as $index => $part) {
        if ($index % 2 === 0) {
            $out .= e($part);

            continue;
        }

        $out .= textHtmlInlineTag($part) ?? e($part);
    }

    return $out;
}

/** Разрешённый строчный тег без атрибутов или null, если тег не из белого списка. */
function textHtmlInlineTag(string $raw): ?string
{
    if (preg_match('~\A<\s*(/?)\s*(b|strong|i|em|u|s|sub|sup|br)\s*(/?)\s*>\z~i', $raw, $match) !== 1) {
        return null;
    }

    $name = strtolower($match[2]);

    if ($name === 'br') {
        return '<br>';
    }

    return '<' . ($match[1] === '/' ? '/' : '') . $name . '>';
}
