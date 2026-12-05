<?php

declare(strict_types=1);

// Базовая локализация ядра: список языков, текущий язык и словарь служебных подписей.
// Содержимое страниц остаётся таким, каким его сохранили редакторы, — переводятся только
// строки каркаса и полос (пропуск к содержимому, вход, поиск). Переключатель поэтому не
// изображает перевод контента, которого в CMS нет, а честно меняет язык интерфейса.
// Список хранится в опции site_languages одной строкой на язык «код | подпись» — там же,
// где настраиваются ссылки полос, и без новой миграции.

const LOCALIZATION_FALLBACK = 'ru';
const LOCALIZATION_COOKIE = 'cms_lang';
const LOCALIZATION_DEFAULT_LINES = "ru | Русский\nen | English";

/** @var array<string, array<string, string>> */
const LOCALIZATION_TEXTS = [
    'ru' => [
        'skip' => 'К содержимому',
        'login' => 'Вход',
        'admin' => 'Админка',
        'search_label' => 'Поиск по материалам',
        'search_placeholder' => 'Поиск по сайту',
        'search_submit' => 'Найти',
        'language' => 'Язык',
    ],
    'en' => [
        'skip' => 'Skip to content',
        'login' => 'Sign in',
        'admin' => 'Admin',
        'search_label' => 'Search the site',
        'search_placeholder' => 'Search the site',
        'search_submit' => 'Search',
        'language' => 'Language',
    ],
];

/**
 * Список языков из строки формы: только известные коды, без повторов, не больше восьми.
 * Пустой или кривой список возвращает настройку по умолчанию — сайт не остаётся без языка.
 *
 * @return list<array{code: string, label: string}>
 */
function localizationParse(string $raw): array
{
    $rows = [];
    $seen = [];

    foreach (explode("\n", $raw) as $line) {
        $line = trim($line);
        if ($line === '') {
            continue;
        }

        $parts = array_map('trim', explode('|', $line, 2));
        if (count($parts) !== 2) {
            continue;
        }

        $code = $parts[0];
        $label = mb_substr($parts[1], 0, 40);
        if (preg_match('/^[a-z]{2}(?:_[A-Z]{2})?$/', $code) !== 1 || $label === '' || isset($seen[$code])) {
            continue;
        }

        $seen[$code] = true;
        $rows[] = ['code' => $code, 'label' => $label];
        if (count($rows) >= 8) {
            break;
        }
    }

    return $rows;
}

/** Нормализованная строка для записи в опцию. */
function localizationNormalize(string $raw): string
{
    $rows = localizationParse($raw);
    if ($rows === []) {
        return LOCALIZATION_DEFAULT_LINES;
    }

    $lines = [];
    foreach ($rows as $row) {
        $lines[] = $row['code'] . ' | ' . $row['label'];
    }

    return implode("\n", $lines);
}

/** @return list<array{code: string, label: string}> */
function localizationLanguages(): array
{
    $rows = localizationParse(getOption('site_languages', LOCALIZATION_DEFAULT_LINES));

    return $rows === [] ? localizationParse(LOCALIZATION_DEFAULT_LINES) : $rows;
}

/** @return list<string> */
function localizationCodes(): array
{
    // Установщик рендерит свои экраны через тему, но базы у него ещё нет: как и тема,
    // язык не должен читать опции до установки. Неустановленная схема даёт русский язык.
    if (defined('SETUP_FLOW')) {
        return [LOCALIZATION_FALLBACK];
    }

    try {
        return array_column(localizationLanguages(), 'code');
    } catch (Throwable) {
        return [LOCALIZATION_FALLBACK];
    }
}

/**
 * Текущий язык: параметр ?lang=, затем кука, затем язык по умолчанию. Чужой код отбрасывается —
 * подделанный адрес не может вывести сайт из строя и не становится текущим языком.
 */
function localizationCurrent(): string
{
    $codes = localizationCodes();
    $requested = queryString('lang', '');
    $cookie = $_COOKIE[LOCALIZATION_COOKIE] ?? '';

    foreach ([$requested, $cookie, LOCALIZATION_FALLBACK] as $candidate) {
        if (is_string($candidate) && in_array($candidate, $codes, true)) {
            return $candidate;
        }
    }

    return $codes[0] ?? LOCALIZATION_FALLBACK;
}

/**
 * Выбранный ?lang= запоминается в куке с теми же флагами, что и сессионная: язык — это
 * предпочтение посетителя, и оно должно переживать переход на другую страницу сайта.
 * Машиночитаемые адреса (sessionless) куку не получают: их ответ остаётся без cookies.
 */
function localizationRemember(): void
{
    $requested = queryString('lang', '');
    if (!is_string($requested) || !in_array($requested, localizationCodes(), true)) {
        return;
    }
    if (($_COOKIE[LOCALIZATION_COOKIE] ?? '') === $requested) {
        return;
    }

    setcookie(LOCALIZATION_COOKIE, $requested, [
        'expires' => nowUtc()->getTimestamp() + 60 * 60 * 24 * 365,
        'path' => '/',
        'secure' => isHttps(),
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    $_COOKIE[LOCALIZATION_COOKIE] = $requested;
}

/** @return list<array{code: string, label: string, href: string, current: bool}> */
function localizationSwitchLinks(): array
{
    $query = $_GET;
    unset($query['lang']);
    $path = requestPath();
    $current = localizationCurrent();
    $links = [];

    foreach (localizationLanguages() as $row) {
        $params = $query;
        $params['lang'] = $row['code'];
        $suffix = http_build_query($params);
        $links[] = [
            'code' => $row['code'],
            'label' => $row['label'],
            'href' => $path . ($suffix !== '' ? '?' . $suffix : ''),
            'current' => $row['code'] === $current,
        ];
    }

    return $links;
}

/** Служебная подпись на текущем языке; неизвестный ключ или язык даёт русский текст. */
function loc(string $key, string $russian): string
{
    $base = explode('_', localizationCurrent())[0];

    return LOCALIZATION_TEXTS[$base][$key] ?? $russian;
}
