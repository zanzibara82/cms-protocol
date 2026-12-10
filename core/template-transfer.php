<?php

declare(strict_types=1);

// Перенос шаблона Studio между сайтами: выгрузка в JSON и проверка ввезённого файла.
//
// Почему файл, а не архив. Шаблон Studio — это данные: список блоков с их полями. Ни одного
// файла на диске он не требует, поэтому здесь нет ни распаковки, ни записи — и защищаться от
// путей негде. Архив понадобился бы только для картинок, но они живут в медиатеке сайта и
// переносятся отдельно; тащить их внутрь шаблона значило бы завести второе хранилище файлов.
//
// Идентификаторы и даты блоков в перенос не входят. На сайте-источнике они принадлежат его
// страницам; ввоз чужого `id` на другом сайте столкнулся бы с занятым ключом или привязал бы
// блок к несуществующей странице. Значит перенос несёт только содержание и оформление.
//
// Круг «выгрузил → ввезено» обязан сходиться: файл, собранный выгрузкой, проходит проверку
// ввоза. Иначе перенос ломался бы молча — экран сказал бы «неверный формат» про собственный файл.

/** Метка формата: чужой JSON не должен «примениться» как шаблон. */
const TEMPLATE_TRANSFER_FORMAT = 'cms-template';

/** Версия формата. Растёт, когда меняется смысл полей, а не при каждой правке. */
const TEMPLATE_TRANSFER_VERSION = 1;

/**
 * Предел размера файла. Шаблон — это несколько килобайт разметки; мегабайтный JSON означает
 * либо чужой файл, либо попытку занять память разбором.
 */
const TEMPLATE_TRANSFER_MAX_BYTES = 262144;

/**
 * Поля блока, которые переносятся. Список — белый: чего здесь нет, то не переживёт перенос.
 * Так `id`, `page_id` и `created_at` не попадают в файл даже если пришли в исходном массиве.
 */
const TEMPLATE_TRANSFER_SECTION_KEYS = [
    'kind', 'badge', 'title', 'lead_text', 'note', 'image', 'image_alt',
    'buttons', 'items', 'settings', 'layout', 'width', 'width_custom', 'visible',
];

/**
 * Проверка ввезённого файла. Возвращает разобранный шаблон с ключом `error`: пустая строка
 * означает «файл годен». Ошибка — значение, а не исключение: экран показывает причину.
 *
 * @return array{error: string, payload: array{slug: string, title: string, description: string, layout: string, sections: list<array<string, mixed>>}}
 */
function templateTransferValidate(string $json): array
{
    $empty = ['slug' => '', 'title' => '', 'description' => '', 'layout' => PAGE_LAYOUT_DEFAULT, 'sections' => []];

    // Размер проверяется до разбора: разбирать мегабайт незачем, если файл всё равно отклонят.
    if (strlen($json) > TEMPLATE_TRANSFER_MAX_BYTES) {
        return [
            'error' => 'Размер файла больше предела ' . (int) (TEMPLATE_TRANSFER_MAX_BYTES / 1024) . ' КБ',
            'payload' => $empty,
        ];
    }

    try {
        $decoded = json_decode($json, true, 32, JSON_THROW_ON_ERROR);
    } catch (JsonException $e) {
        return ['error' => 'Файл не разбирается как JSON: ' . $e->getMessage(), 'payload' => $empty];
    }

    if (!is_array($decoded)) {
        return ['error' => 'Файл обязан быть объектом JSON', 'payload' => $empty];
    }

    if (($decoded['format'] ?? null) !== TEMPLATE_TRANSFER_FORMAT) {
        return ['error' => 'Неизвестный формат файла: ожидается ' . TEMPLATE_TRANSFER_FORMAT, 'payload' => $empty];
    }

    $title = trim(is_string($decoded['title'] ?? null) ? $decoded['title'] : '');
    if (mb_strlen($title) < 2 || mb_strlen($title) > 190) {
        return ['error' => 'Название шаблона должно быть от 2 до 190 символов', 'payload' => $empty];
    }

    $rawSections = is_array($decoded['sections'] ?? null) ? $decoded['sections'] : [];
    if ($rawSections === []) {
        return ['error' => 'В файле нет блоков — ввозить нечего', 'payload' => $empty];
    }
    if (count($rawSections) > PAGES_SECTIONS_LIMIT) {
        return [
            'error' => 'В файле больше ' . PAGES_SECTIONS_LIMIT . ' блоков — столько не встанет на страницу',
            'payload' => $empty,
        ];
    }

    // Виды сверяются с ядром: шаблон с чужим видом применился бы, а блок напечатался бы пустым.
    $known = [];
    foreach (pagesKindOptions() as $option) {
        $known[(string) $option['kind']] = true;
    }

    $sections = [];
    foreach ($rawSections as $raw) {
        if (!is_array($raw)) {
            return ['error' => 'Блок в файле описан не объектом', 'payload' => $empty];
        }

        $kind = is_string($raw['kind'] ?? null) ? $raw['kind'] : '';
        if (!isset($known[$kind])) {
            return ['error' => 'В файле неизвестный вид блока: ' . $kind, 'payload' => $empty];
        }

        $section = ['kind' => $kind];
        foreach (TEMPLATE_TRANSFER_SECTION_KEYS as $key) {
            if (!array_key_exists($key, $raw) || $key === 'kind') {
                continue;
            }
            $value = $raw[$key];
            if (is_array($value)) {
                // Списки (кнопки, строки) переносятся как есть: их форму проверяет createSection()
                // при применении — одна проверка на ручную сборку и на ввоз.
                $section[$key] = array_values(array_filter($value, 'is_array'));
                continue;
            }
            if (is_bool($value) || is_int($value) || is_string($value)) {
                $section[$key] = $value;
            }
        }
        $sections[] = $section;
    }

    // Неизвестный макет не отклоняет шаблон: содержимое ценнее одного поля оформления. Но и
    // применить его как есть нельзя — пустое значение означает «стандартный каркас», иначе
    // ввезённый шаблон открывался бы без шапки на весь сайт.
    $layout = pageLayoutPlan(is_string($decoded['layout'] ?? null) ? $decoded['layout'] : '')['layout'];

    return [
        'error' => '',
        'payload' => [
            'slug' => slugify(is_string($decoded['slug'] ?? null) ? $decoded['slug'] : '', PAGES_SLUG_MAX),
            'title' => $title,
            'description' => mb_substr(trim(is_string($decoded['description'] ?? null) ? $decoded['description'] : ''), 0, 500),
            'layout' => $layout,
            'sections' => $sections,
        ],
    ];
}

/**
 * Выгрузка шаблона файлом. Формат тот же, что принимает templateTransferValidate(): круг
 * «выгрузил → ввезено» обязан сходиться, иначе перенос между сайтами не работает.
 *
 * @param array<string, mixed> $template шаблон из templateStudioFind() либо собранный вручную
 */
function templateTransferJson(array $template): string
{
    $sections = [];
    foreach ((array) ($template['sections'] ?? []) as $raw) {
        if (!is_array($raw)) {
            continue;
        }
        $section = ['kind' => (string) ($raw['kind'] ?? '')];
        foreach (TEMPLATE_TRANSFER_SECTION_KEYS as $key) {
            if ($key === 'kind' || !array_key_exists($key, $raw)) {
                continue;
            }
            $section[$key] = $raw[$key];
        }
        $sections[] = $section;
    }

    return (string) json_encode([
        'format' => TEMPLATE_TRANSFER_FORMAT,
        'version' => TEMPLATE_TRANSFER_VERSION,
        'slug' => (string) ($template['slug'] ?? ''),
        'title' => (string) ($template['title'] ?? ''),
        'description' => (string) ($template['description'] ?? ''),
        'layout' => (string) ($template['layout'] ?? PAGE_LAYOUT_DEFAULT),
        'sections' => $sections,
    ], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
}

/**
 * Имя файла выгрузки: адрес шаблона.
 *
 * Негодный адрес откатывается к `export`, а не чистится посимвольно. Обрезка опасных символов
 * дала бы из `../../etc/passwd` имя `etcpasswd` — безопасное, но чужое: читатель файла решил бы,
 * что выгружен шаблон с таким адресом. Откат честнее: имя говорит «это выгрузка», а адрес
 * восстанавливается из содержимого файла.
 */
function templateTransferFilename(string $slug): string
{
    $safe = strtolower(trim($slug));
    if (preg_match('/^[a-z0-9][a-z0-9-]*$/', $safe) !== 1) {
        $safe = 'export';
    }

    return 'template-' . $safe . '.json';
}
