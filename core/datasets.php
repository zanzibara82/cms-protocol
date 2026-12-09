<?php

declare(strict_types=1);

// Глобальные наборы данных: переиспользуемые списки вариантов для полей «Выбор из списка».
// Хранятся в одной опции JSON — новая миграция не нужна, а несуществующий набор не ломает тип:
// поле просто остаётся со своим локальным списком.

const DATASETS_OPTION = 'content_datasets';
const DATASETS_MAX = 50;
const DATASET_ITEMS_MAX = 200;
const DATASET_KEY_MAX = 64;
const DATASET_TITLE_MAX = 190;

/**
 * @return array<string, array{key: string, title: string, items: list<string>}>
 */
function datasetsAll(): array
{
    if (defined('SETUP_FLOW')) {
        return [];
    }

    $decoded = json_decode(getOption(DATASETS_OPTION, ''), true);
    if (!is_array($decoded)) {
        return [];
    }

    $out = [];
    foreach ($decoded as $row) {
        if (!is_array($row)) {
            continue;
        }
        $key = is_string($row['key'] ?? null) ? trim($row['key']) : '';
        if ($key === '' || isset($out[$key])) {
            continue;
        }
        $items = [];
        foreach (is_array($row['items'] ?? null) ? $row['items'] : [] as $item) {
            if (is_string($item) && trim($item) !== '') {
                $items[] = trim($item);
            }
        }
        $out[$key] = [
            'key' => $key,
            'title' => is_string($row['title'] ?? null) ? mb_substr($row['title'], 0, DATASET_TITLE_MAX) : $key,
            'items' => array_slice($items, 0, DATASET_ITEMS_MAX),
        ];
    }

    return $out;
}

/** @return list<array{key: string, title: string, items: int}> */
function datasetsSummary(): array
{
    $out = [];
    foreach (datasetsAll() as $row) {
        $out[] = ['key' => $row['key'], 'title' => $row['title'], 'items' => count($row['items'])];
    }

    return $out;
}

/** @return list<string> */
function datasetChoices(string $key): array
{
    return datasetsAll()[$key]['items'] ?? [];
}

/**
 * @return array{ok: bool, error: string, key: string, title: string, items: list<string>}
 */
function datasetValidate(string $key, string $title, string $rawItems): array
{
    $fail = static fn (string $error): array => [
        'ok' => false, 'error' => $error, 'key' => '', 'title' => '', 'items' => [],
    ];

    $key = trim($key);
    if ($key === '' || mb_strlen($key) > DATASET_KEY_MAX || preg_match('/^[a-z][a-z0-9_]{0,63}$/', $key) !== 1) {
        return $fail('Ключ набора — латиница, цифры и подчёркивание, до ' . DATASET_KEY_MAX . ' символов.');
    }

    $title = mb_substr(trim($title), 0, DATASET_TITLE_MAX);
    if ($title === '') {
        return $fail('У набора нет названия.');
    }

    $items = [];
    foreach (preg_split('/\R/u', $rawItems) ?: [] as $item) {
        $item = mb_substr(trim($item), 0, 190);
        if ($item !== '' && !in_array($item, $items, true)) {
            $items[] = $item;
        }
    }
    if ($items === []) {
        return $fail('В наборе нет ни одного варианта.');
    }
    if (count($items) > DATASET_ITEMS_MAX) {
        return $fail('Вариантов больше ' . DATASET_ITEMS_MAX . ' — сократите набор.');
    }

    return ['ok' => true, 'error' => '', 'key' => $key, 'title' => $title, 'items' => $items];
}

/** @param array{key: string, title: string, items: list<string>} $values */
function datasetSave(array $values): void
{
    $all = datasetsAll();
    $all[$values['key']] = ['key' => $values['key'], 'title' => $values['title'], 'items' => $values['items']];

    if (count($all) > DATASETS_MAX) {
        return;
    }

    setOption(DATASETS_OPTION, (string) json_encode(array_values($all), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
}

function datasetDelete(string $key): bool
{
    $all = datasetsAll();
    if (!isset($all[$key])) {
        return false;
    }

    unset($all[$key]);
    setOption(DATASETS_OPTION, (string) json_encode(array_values($all), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));

    return true;
}
