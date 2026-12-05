<?php

declare(strict_types=1);

// Конструктор полос сайта: состав элементов шапки и подвала задаётся на экране «Меню».
// Порядок хранится в опции как JSON-массив идентификаторов; неизвестные имена отбрасываются,
// а обязательные элементы (вход в шапке, копирайт в подвале) остаются в любом составе.

/** @var array<string, array<string, string>> */
const SITE_BAR_ELEMENTS = [
    'header' => [
        'brand' => 'Знак и название',
        'menu' => 'Меню',
        'search' => 'Поиск по сайту',
        'cart' => 'Корзина',
        'account' => 'Вход в админку',
        'links' => 'Ссылки (языки и др.)',
        'languages' => 'Переключатель языков',
    ],
    'footer' => [
        'menu' => 'Колонки меню',
        'brand' => 'Знак и текст',
        'links' => 'Ссылки (языки и др.)',
        'languages' => 'Переключатель языков',
        'search' => 'Поиск по сайту',
        'cart' => 'Корзина',
        'copyright' => 'Копирайт',
    ],
];

/** @var array<string, list<string>> */
const SITE_BAR_REQUIRED = [
    'header' => ['account'],
    'footer' => ['copyright'],
];

/** @var array<string, list<string>> */
const SITE_BAR_DEFAULTS = [
    'header' => ['brand', 'menu', 'account'],
    'footer' => ['menu', 'brand', 'copyright'],
];

/**
 * Состав полосы. Битая опция или пустой список означают состав по умолчанию; обязательные
 * элементы добавляются в конец, если их убрали из формы.
 *
 * @return list<string>
 */
function siteBarElements(string $slot): array
{
    $allowed = SITE_BAR_ELEMENTS[$slot] ?? [];
    if ($allowed === []) {
        return [];
    }

    $option = $slot === 'header' ? 'header_elements' : 'footer_elements';
    $raw = getOption($option, '');
    $decoded = $raw !== '' ? json_decode($raw, true) : null;
    $elements = [];

    if (is_array($decoded)) {
        foreach ($decoded as $item) {
            $id = (string) $item;
            if (isset($allowed[$id]) && !in_array($id, $elements, true)) {
                $elements[] = $id;
            }
        }
    }

    if ($elements === []) {
        $elements = SITE_BAR_DEFAULTS[$slot];
        // Прежние флажки из /admin/settings продолжают работать до первого сохранения состава.
        if ($slot === 'header') {
            if (getOption('header_search', '') === '1') {
                $elements[] = 'search';
            }
            if (getOption('header_cart', '') === '1') {
                $elements[] = 'cart';
            }
        }
    }

    foreach (SITE_BAR_REQUIRED[$slot] as $required) {
        if (!in_array($required, $elements, true)) {
            $elements[] = $required;
        }
    }

    return $elements;
}

/**
 * Нормализация состава из формы: только известные идентификаторы, без повторов.
 *
 * @param list<mixed> $chosen
 * @return array{ok: bool, error: string, elements: list<string>}
 */
function siteBarSave(string $slot, array $chosen): array
{
    $allowed = SITE_BAR_ELEMENTS[$slot] ?? [];
    if (!isset(SITE_BAR_ELEMENTS[$slot])) {
        return ['ok' => false, 'error' => 'Неизвестная полоса.', 'elements' => []];
    }

    $elements = [];
    foreach ($chosen as $item) {
        $id = (string) $item;
        if (isset($allowed[$id]) && !in_array($id, $elements, true)) {
            $elements[] = $id;
        }
    }

    foreach (SITE_BAR_REQUIRED[$slot] as $required) {
        if (!in_array($required, $elements, true)) {
            $elements[] = $required;
        }
    }

    setOption($slot === 'header' ? 'header_elements' : 'footer_elements', (string) json_encode($elements, JSON_UNESCAPED_UNICODE));

    return ['ok' => true, 'error' => '', 'elements' => $elements];
}

/**
 * Ссылки полос: одна строка «Подпись | адрес». Пустые и небезопасные строки отбрасываются.
 * Внешние адреса открываются в новом окне — partial добавит rel.
 *
 * @return list<array{label: string, href: string, blank: bool}>
 */
function siteLinksParse(string $raw): array
{
    $links = [];

    foreach (explode("\n", $raw) as $line) {
        $line = trim($line);
        if ($line === '') {
            continue;
        }

        $parts = array_map('trim', explode('|', $line, 2));
        if (count($parts) !== 2 || $parts[0] === '' || $parts[1] === '') {
            continue;
        }

        $label = mb_substr($parts[0], 0, 60);
        $href = $parts[1];
        $blank = false;

        if (str_starts_with($href, '/') && !str_starts_with($href, '//')) {
            // внутренний адрес
        } elseif (preg_match('#^https?://[^\s]+$#i', $href) === 1) {
            $blank = true;
        } elseif (preg_match('#^(?:mailto|tel):[^\s]+$#i', $href) === 1) {
            // почта и телефон
        } else {
            continue;
        }

        $links[] = ['label' => $label, 'href' => $href, 'blank' => $blank];
        if (count($links) >= 10) {
            break;
        }
    }

    return $links;
}

/** @return list<array{label: string, href: string, blank: bool}> */
function siteLinks(): array
{
    return siteLinksParse(getOption('site_links', ''));
}
