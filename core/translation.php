<?php

declare(strict_types=1);

// Переводы авторского текста страниц и блоков. Оригинал остаётся в tbl_page/tbl_page_section и
// служит запасным: если строки перевода нет или поле пусто, посетитель видит то, что написал
// редактор. Переключатель языка уже живёт в core/localization.php — здесь только данные.
//
// Почему отдельная таблица, а не колонки: createPage/createSection, дублирование, корзина и
// ревизии перечисляют колонки ядра вручную. JSON на сущность и язык добавляет поля через белый
// список ядра и не заставляет править все эти перечни.

/** @var list<string> */
const TRANSLATION_PAGE_FIELDS = ['title', 'description'];

/** @var list<string> */
const TRANSLATION_SECTION_FIELDS = ['title', 'badge', 'lead_text', 'note', 'image_alt'];

function translationTableExists(): bool
{
    return tableExists('translation');
}

/** @return list<string> */
function translationFieldsOf(string $entityType): array
{
    return $entityType === 'page' ? TRANSLATION_PAGE_FIELDS : TRANSLATION_SECTION_FIELDS;
}

function translationLimitOf(string $entityType, string $field): int
{
    if ($entityType === 'page') {
        return match ($field) {
            'title' => PAGES_FIELDS['title']['max'],
            'description' => PAGES_FIELDS['description']['max'],
            default => 0,
        };
    }

    return match ($field) {
        'title' => PAGES_FIELDS['sectionTitle']['max'],
        'badge' => PAGES_FIELDS['badge']['max'],
        'lead_text' => PAGES_FIELDS['leadText']['max'],
        'note' => PAGES_FIELDS['note']['max'],
        'image_alt' => PAGES_FIELDS['imageAlt']['max'],
        default => 0,
    };
}

/**
 * Белый список полей и пределов: чужой JSON из базы или формы не должен попасть на страницу.
 * Пустая строка означает «перевода нет» — при печати берётся оригинальный текст.
 *
 * @param array<string, mixed> $raw
 * @return array<string, string>
 */
function translationNormalize(string $entityType, array $raw): array
{
    $out = [];
    foreach (translationFieldsOf($entityType) as $field) {
        $value = $raw[$field] ?? null;
        if (!is_string($value)) {
            continue;
        }
        $out[$field] = mb_substr($value, 0, translationLimitOf($entityType, $field));
    }

    return $out;
}

/**
 * @return array<string, string>
 */
function translationLoad(string $entityType, string $entityId, string $lang): array
{
    if (!translationTableExists() || $lang === '') {
        return [];
    }

    try {
        $row = one(
            'SELECT data FROM ' . t('translation') . ' WHERE entity_type = ? AND entity_id = ? AND lang = ? LIMIT 1',
            [$entityType, $entityId, $lang]
        );
    } catch (Throwable) {
        return [];
    }

    if ($row === null) {
        return [];
    }

    $decoded = json_decode((string) $row['data'], true);

    return is_array($decoded) ? translationNormalize($entityType, $decoded) : [];
}

/**
 * Один запрос на все блоки страницы: сорок одиночных запросов на публичном экране не нужны.
 *
 * @param list<string> $ids
 * @return array<string, array<string, string>>
 */
function translationLoadMany(string $entityType, array $ids, string $lang): array
{
    $ids = array_values(array_unique(array_filter(
        array_map(static fn (mixed $id): string => (string) $id, $ids),
        static fn (string $id): bool => $id !== ''
    )));

    if ($ids === [] || !translationTableExists() || $lang === '') {
        return [];
    }

    try {
        $rows = all(
            'SELECT entity_id, data FROM ' . t('translation')
            . ' WHERE entity_type = ? AND lang = ? AND entity_id IN (' . inPlaceholders(count($ids)) . ')',
            array_merge([$entityType, $lang], $ids)
        );
    } catch (Throwable) {
        return [];
    }

    $out = [];
    foreach ($rows as $row) {
        $decoded = json_decode((string) $row['data'], true);
        if (is_array($decoded)) {
            $out[(string) $row['entity_id']] = translationNormalize($entityType, $decoded);
        }
    }

    return $out;
}

/**
 * @param array<string, mixed> $values
 * @return array{ok: bool, error: string}
 */
function translationSave(string $entityType, string $entityId, string $lang, array $values): array
{
    $fail = static fn (string $error): array => ['ok' => false, 'error' => $error];

    if (!translationTableExists()) {
        return $fail('Таблицы переводов нет — примените обновление ядра.');
    }
    if (!in_array($entityType, ['page', 'section'], true)) {
        return $fail('Неизвестный тип сущности перевода.');
    }
    if (!in_array($lang, localizationCodes(), true)) {
        return $fail('Этот язык не настроен на сайте.');
    }

    $data = translationNormalize($entityType, $values);

    // Пустая форма значит «перевода нет», а не «перевод пустой строкой». Так пустые поля всех
    // блоков не оставляют в базе десятки бесполезных строк и запасной текст работает честно.
    $hasText = false;
    foreach ($data as $value) {
        if ($value !== '') {
            $hasText = true;
            break;
        }
    }
    if (!$hasText) {
        try {
            run(
                'DELETE FROM ' . t('translation') . ' WHERE entity_type = ? AND entity_id = ? AND lang = ?',
                [$entityType, $entityId, $lang]
            );
        } catch (Throwable) {
            return $fail('Не удалось убрать пустой перевод.');
        }
        logInfo('translation.cleared', ['type' => $entityType, 'id' => $entityId, 'lang' => $lang]);

        return ['ok' => true, 'error' => ''];
    }

    $json = json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    if (!is_string($json)) {
        return $fail('Не удалось собрать перевод.');
    }

    try {
        run(
            'INSERT INTO ' . t('translation') . ' (entity_type, entity_id, lang, data) VALUES (?, ?, ?, ?)'
            . ' ON DUPLICATE KEY UPDATE data = ?',
            [$entityType, $entityId, $lang, $json, $json]
        );
    } catch (Throwable $error) {
        logError('translation.save_failed', [
            'type' => $entityType,
            'id' => $entityId,
            'lang' => $lang,
            'message' => $error->getMessage(),
        ]);

        return $fail('Не удалось сохранить перевод — попробуйте ещё раз.');
    }

    logInfo('translation.saved', ['type' => $entityType, 'id' => $entityId, 'lang' => $lang]);

    return ['ok' => true, 'error' => ''];
}

/**
 * @param array<string, mixed> $page
 * @return array<string, mixed>
 */
function translationApplyPage(array $page, string $lang): array
{
    if ($lang === '' || $page === []) {
        return $page;
    }

    $translation = translationLoad('page', (string) ($page['id'] ?? ''), $lang);
    foreach (TRANSLATION_PAGE_FIELDS as $field) {
        $value = $translation[$field] ?? '';
        if ($value !== '' && array_key_exists($field, $page)) {
            $page[$field] = $value;
        }
    }

    return $page;
}

/**
 * @param list<array<string, mixed>> $sections
 * @return list<array<string, mixed>>
 */
function translationApplySections(array $sections, string $lang): array
{
    if ($lang === '' || $sections === []) {
        return $sections;
    }

    $ids = array_map(static fn (array $section): string => (string) ($section['id'] ?? ''), $sections);
    $map = translationLoadMany('section', $ids, $lang);

    foreach ($sections as $index => $section) {
        $values = $map[(string) ($section['id'] ?? '')] ?? [];
        foreach (TRANSLATION_SECTION_FIELDS as $field) {
            $value = $values[$field] ?? '';
            if ($value !== '' && array_key_exists($field, $section)) {
                $section[$field] = $value;
            }
        }
        $sections[$index] = $section;
    }

    return $sections;
}
