<?php

declare(strict_types=1);

// Полная интеграция темы с приложениями: тема может прислать свой CSS для страниц раздела.
// Файл лежит внутри каталога темы (`apps/<id>.php`), имя раздела проверяется и берётся из
// манифеста — произвольный путь из адреса страницы сюда не попадёт. Разделы сами объявляют
// в манифесте возможность `app-styles`, поэтому тема не стилизует то, что её не ждёт.

/**
 * Активная тема с поддержкой стилей приложений: первый годный манифест в цепочке каталогов.
 *
 * @return array{root: string, manifest: array<string, mixed>}|null
 */
function themeAppStyleSource(): ?array
{
    static $cache = [];

    $roots = themeRoots();
    $key = implode('|', $roots);
    if (array_key_exists($key, $cache)) {
        return $cache[$key];
    }

    $found = null;
    foreach ($roots as $root) {
        $dir = rtrim($root, '/\\');
        $json = @file_get_contents($dir . DIRECTORY_SEPARATOR . 'theme.json');
        if (!is_string($json)) {
            continue;
        }

        $manifest = themeManifestParse($json);
        if ($manifest['error'] !== '' || !in_array('app-styles', $manifest['supports'], true)) {
            continue;
        }

        $found = ['root' => $dir, 'manifest' => $manifest];
        break;
    }

    $cache[$key] = $found;

    return $found;
}

/** Стили раздела от активной темы: пустая строка означает «стилей нет». */
function themeAppStyleCss(string $app): string
{
    if (defined('SETUP_FLOW')) {
        return '';
    }
    if (preg_match('/^[a-z0-9](?:[a-z0-9-]*[a-z0-9])?$/', $app) !== 1) {
        return '';
    }

    $source = themeAppStyleSource();
    if ($source === null
        || !in_array($app, $source['manifest']['appStyles'], true)
        || appManifest($app) === null
        || !in_array('app-styles', appThemeSupports($app), true)) {
        return '';
    }

    $file = $source['root'] . DIRECTORY_SEPARATOR . 'apps' . DIRECTORY_SEPARATOR . $app . '.php';
    if (!is_file($file)) {
        return '';
    }

    ob_start();
    include $file;

    return (string) ob_get_clean();
}

/**
 * Подключение стилей через page_meta: имя приходит из шаблона (`news/feed`), а не из адреса,
 * поэтому <style> получает только тот раздел, который действительно печатает страницу.
 *
 * @param array<string, mixed> $meta
 * @param array<string, mixed> $data
 * @return array<string, mixed>
 */
function themeAppStylesMeta(array $meta, string $template, array $data): array
{
    $parts = explode('/', $template);
    if (count($parts) < 2) {
        return $meta;
    }

    $css = themeAppStyleCss($parts[0]);
    if ($css === '') {
        return $meta;
    }

    $meta['head'] = (string) ($meta['head'] ?? '') . $css;

    return $meta;
}
