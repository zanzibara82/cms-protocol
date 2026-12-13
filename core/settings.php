<?php

declare(strict_types=1);

// Настройки шапки и подвала: текст, логотип и нижняя строка хранятся в tbl_option и читаются
// темой на каждой странице. Отдельный экран админки правит их одной формой; ключи стабильны,
// потому что на них ссылаются шаблоны темы, а не только этот экран.
/** @var array<string, array{max: int}> */
const SITE_SETTINGS_FIELDS = [
    'header_logo' => ['max' => 200],
    'header_text' => ['max' => 120],
    'footer_logo' => ['max' => 200],
    'footer_text' => ['max' => 300],
    // Значок вкладки браузера: путь к своей картинке или пусто — тогда печатается встроенный.
    'favicon' => ['max' => 200],
    'footer_copyright' => ['max' => 200],
    // Режим техобслуживания: флажок едет через ту же форму и ту же транзакцию, что и тексты.
    // Отсутствие ключа в POST означает «выключено», поэтому значение хранится как '1' или пусто:
    // так отметка снимается тем же сохранением, без отдельного действия «сбросить».
    'maintenance_mode' => ['max' => 1],
    'maintenance_text' => ['max' => 300],
    // Варианты полос шапки и подвала: список выбора, а не свободная строка. Значение проверяется
    // правилами headerVariantOf()/footerVariantOf(), поэтому чужая строка даёт стандартный вид.
    'header_variant' => ['max' => 20],
    'footer_variant' => ['max' => 20],
    // Элементы полосы: поиск и корзина включаются флажками. Пусто — элемента нет; value '1'
    // приходит из чекбокса формы настроек и проходит ту же транзакцию, что и тексты.
    'header_search' => ['max' => 1],
    'header_cart' => ['max' => 1],
    // Языки переключателя: по строке «код | подпись». Нормализуется перед записью, чтобы
    // подделанный список не вывел сайт без языка и не раздул опцию.
    'site_languages' => ['max' => 600],
    // Публичная регистрация: флажок включает иконку человека в шапке и адрес /register.
    'registration_enabled' => ['max' => 1],
    // Общий запрет индексирования: закрывает сайт от роботов Яндекса, Google и других.
    'site_noindex' => ['max' => 1],
];

// Значение по умолчанию — то, что человек видит на свежем сайте до первой правки. Пустая строка
// в опции остаётся пустой: её можно сохранить, чтобы скрыть текст или логотип.
function siteSettingDefault(string $key): string
{
    $siteName = (string) configValue('SITE_NAME', 'Школа');

    return match ($key) {
        'header_text' => $siteName,
        'footer_text' => $siteName . ' — новости, курсы и объявления школы.',
        'footer_copyright' => 'Сделано с котом и заботой о языке.',
        'site_languages' => LOCALIZATION_DEFAULT_LINES,
        'header_variant' => HEADER_VARIANT_DEFAULT,
        'footer_variant' => FOOTER_VARIANT_DEFAULT,
        default => '',
    };
}

function siteSettingValue(string $key): string
{
    return getOption($key, siteSettingDefault($key));
}

/**
 * Общий запрет индексирования из настроек сайта. На установщике опций ещё нет, поэтому
 * проверка не должна прерывать запрос — config-loader в таком случае зовёт exit().
 */
function siteNoindexEnabled(): bool
{
    if (defined('SETUP_FLOW')) {
        return false;
    }

    try {
        return getOption('site_noindex', '') === '1';
    } catch (Throwable) {
        return false;
    }
}

/** Встроенный значок: используется, пока в настройках не задан свой. */
const SITE_FAVICON_DEFAULT = '/assets/img/brand/favicon.png';

/**
 * Путь фавикона для шапки страницы. Принимаем только локальный путь: подделанная опция не должна
 * превратить значок вкладки во внешнюю ссылку.
 */
function siteFaviconHref(): string
{
    // Каркас печатает фавикон даже на экранах установщика, где таблицы опций ещё нет.
    // Чтение опции там невозможно: config-loader прерывает запрос exit(), ловить нечего.
    if (defined('SETUP_FLOW')) {
        return SITE_FAVICON_DEFAULT;
    }

    try {
        $value = trim(siteSettingValue('favicon'));
    } catch (Throwable) {
        return SITE_FAVICON_DEFAULT;
    }

    if ($value === '' || !str_starts_with($value, '/') || str_starts_with($value, '//')) {
        return SITE_FAVICON_DEFAULT;
    }

    return $value;
}

/**
 * Поля формы настроек: обрезаются пробелы и предел, чтобы подделанный POST не раздувал опцию.
 *
 * @return array<string, string>
 */
function siteSettingsFromPost(): array
{
    $values = [];

    foreach (SITE_SETTINGS_FIELDS as $key => $field) {
        $values[$key] = mb_substr(trim(postString($key)), 0, $field['max']);
    }

    return $values;
}

/**
 * Запись настроек одной транзакцией: экран показывает все поля как одно целое, и половина
 * сохранённой шапки при сбое базы хуже, чем прежнее значение целиком.
 *
 * @param array<string, string> $values
 */
function siteSettingsSave(array $values): void
{
    $values['site_languages'] = localizationNormalize((string) ($values['site_languages'] ?? ''));

    tx(static function () use ($values): void {
        foreach (SITE_SETTINGS_FIELDS as $key => $field) {
            setOption($key, (string) ($values[$key] ?? ''));
        }
    });
}
