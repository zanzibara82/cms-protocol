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
 * Текст из текстового поля блока: HTML-сущности (включая &nbsp;), безопасные строчные теги
 * (<b>, <strong>, <i>, <em>, <u>, <s>, <sub>, <sup>, <br>), а также ссылки (тег a с
 * атрибутом href) и картинки (тег img с src и alt) с проверенными адресами. Остальные теги,
 * атрибуты и скрипты печатаются как обычный текст — разметка остаётся безопасной.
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

/**
 * Разбор атрибутов тега: только `имя="значение"` / `имя='значение'`, без повторов и мусора.
 *
 * @return array<string, string>|null
 */
function textHtmlTagAttributes(string $raw): ?array
{
    $remaining = trim($raw);
    $attrs = [];

    if ($remaining === '') {
        return $attrs;
    }

    while ($remaining !== '') {
        if (preg_match('/[<>]|[\x00-\x1f\x7f]/', $remaining) === 1) {
            return null;
        }

        if (preg_match('/^([a-zA-Z][a-zA-Z0-9-]*)\s*=\s*(?:"([^"]*)"|\'([^\']*)\')\s*/s', $remaining, $match, PREG_UNMATCHED_AS_NULL) !== 1) {
            return null;
        }

        $name = strtolower((string) $match[1]);

        if (array_key_exists($name, $attrs)) {
            return null;
        }

        $attrs[$name] = $match[2] !== null ? (string) $match[2] : (string) ($match[3] ?? '');
        $remaining = substr($remaining, strlen((string) $match[0]));
    }

    return $attrs;
}

function textHtmlSafeLinkHref(string $raw): ?string
{
    $value = trim($raw);

    if ($value === '' || preg_match('/[\x00-\x1f\x7f\s]/u', $value) === 1 || str_starts_with($value, '//')) {
        return null;
    }

    if (str_starts_with($value, '#')) {
        return strlen($value) > 1 ? $value : null;
    }

    if (str_starts_with($value, '/')) {
        if (str_contains($value, '\\')) {
            return null;
        }

        foreach (explode('/', $value) as $segment) {
            if (in_array(strtolower($segment), ['.', '..', '%2e', '%2e%2e'], true)) {
                return null;
            }
        }

        return $value;
    }

    return preg_match('~^(?:https?://|mailto:|tel:)[^\s]+$~iu', $value) === 1 ? $value : null;
}

function textHtmlSafeImageSrc(string $raw): ?string
{
    $value = trim($raw);

    if ($value === '' || preg_match('/[\x00-\x1f\x7f\s\\\\]/u', $value) === 1 || str_starts_with($value, '//')) {
        return null;
    }

    if (!str_starts_with($value, '/uploads/images/') && !str_starts_with($value, '/assets/')) {
        return null;
    }

    foreach (explode('/', $value) as $segment) {
        if (in_array(strtolower($segment), ['.', '..', '%2e', '%2e%2e'], true)) {
            return null;
        }
    }

    return $value;
}

/** Разрешённый строчный тег, ссылка или картинка; null — тег не из белого списка. */
function textHtmlInlineTag(string $raw): ?string
{
    if (preg_match('~\A<\s*(/?)\s*(b|strong|i|em|u|s|sub|sup|br)\s*(/?)\s*>\z~i', $raw, $match) === 1) {
        $name = strtolower($match[2]);

        if ($name === 'br') {
            return '<br>';
        }

        return '<' . ($match[1] === '/' ? '/' : '') . $name . '>';
    }

    if (preg_match('~\A<\s*(/?)\s*a(?:\s+([^<>]*?))?\s*>\z~is', $raw, $match) === 1) {
        if ($match[1] === '/') {
            return trim((string) ($match[2] ?? '')) === '' ? '</a>' : null;
        }

        $attrs = textHtmlTagAttributes((string) ($match[2] ?? ''));

        if ($attrs === null || !isset($attrs['href'])) {
            return null;
        }

        $href = textHtmlSafeLinkHref(html_entity_decode($attrs['href'], ENT_QUOTES | ENT_HTML5, 'UTF-8'));

        if ($href === null) {
            return null;
        }

        foreach (array_keys($attrs) as $name) {
            if (!in_array($name, ['href', 'target', 'rel'], true)) {
                return null;
            }
        }

        $target = isset($attrs['target'])
            ? html_entity_decode($attrs['target'], ENT_QUOTES | ENT_HTML5, 'UTF-8')
            : '';

        if ($target !== '' && $target !== '_blank') {
            return null;
        }

        $out = '<' . 'a href="' . htmlspecialchars($href, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') . '"';

        if ($target === '_blank') {
            $out .= ' target="_blank" rel="noopener noreferrer"';
        }

        return $out . '>';
    }

    if (preg_match('~\A<\s*img(?:\s+([^<>]*?))?\s*/?\s*>\z~is', $raw, $match) === 1) {
        $attrs = textHtmlTagAttributes((string) ($match[1] ?? ''));

        if ($attrs === null || !isset($attrs['src'])) {
            return null;
        }

        $src = textHtmlSafeImageSrc(html_entity_decode($attrs['src'], ENT_QUOTES | ENT_HTML5, 'UTF-8'));

        if ($src === null) {
            return null;
        }

        foreach (array_keys($attrs) as $name) {
            if (!in_array($name, ['src', 'alt'], true)) {
                return null;
            }
        }

        $alt = isset($attrs['alt'])
            ? html_entity_decode($attrs['alt'], ENT_QUOTES | ENT_HTML5, 'UTF-8')
            : '';

        return '<img src="' . htmlspecialchars($src, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8')
            . '" alt="' . htmlspecialchars($alt, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') . '">';
    }

    return null;
}
