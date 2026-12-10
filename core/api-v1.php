<?php

declare(strict_types=1);

// Публичное машинное API чтения (v1): те же опубликованные данные, что видит посетитель,
// но в JSON. Ключ не нужен — контент и так открыт, а секрет здесь был бы только лишним
// препятствием для интеграций. Запись через API не поддерживается: правка идёт через админку.
//
// Адреса помечены sessionless: у машины нет ни сессии, ни cookie. Ответы не индексируются
// и не кэшируются, чтобы промежуточный кэш не вернул устаревшую карточку после правки.

const API_V1_HEADERS = [
    'Content-Type' => 'application/json; charset=utf-8',
    'X-Content-Type-Options' => 'nosniff',
    'X-Robots-Tag' => 'noindex, nofollow',
    'Cache-Control' => 'no-store',
];
const API_V1_PAGE_LIMIT = 100;
const API_V1_DEFAULT_LIMIT = 20;

/**
 * @param array<string, mixed> $payload
 */
function apiV1Respond(int $status, array $payload): never
{
    respond(
        $status,
        (string) json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR),
        API_V1_HEADERS
    );
}

/** @return array{limit: int, offset: int, error: string} */
function apiV1Paging(): array
{
    $rawLimit = trim((string) queryString('limit', ''));
    $rawOffset = trim((string) queryString('offset', ''));

    $limit = $rawLimit === '' ? API_V1_DEFAULT_LIMIT : (int) $rawLimit;
    $offset = $rawOffset === '' ? 0 : (int) $rawOffset;

    if (($rawLimit !== '' && preg_match('/^\d+$/', $rawLimit) !== 1)
        || ($rawOffset !== '' && preg_match('/^\d+$/', $rawOffset) !== 1)
        || $limit < 1 || $limit > API_V1_PAGE_LIMIT || $offset < 0) {
        return ['limit' => 0, 'offset' => 0, 'error' => 'Недопустимые параметры: limit — 1…' . API_V1_PAGE_LIMIT . ', offset — не меньше нуля.'];
    }

    return ['limit' => $limit, 'offset' => $offset, 'error' => ''];
}

/** @return list<array<string, mixed>> */
function apiV1PublishedPages(): array
{
    $rows = all(
        'SELECT id, slug, title, description FROM ' . t('page')
        . ' WHERE status = ? ORDER BY id LIMIT ' . API_V1_PAGE_LIMIT,
        [PAGES_STATUS_PUBLISHED]
    );

    $out = [];
    foreach ($rows as $row) {
        $out[] = [
            'id' => (string) $row['id'],
            'slug' => (string) $row['slug'],
            'title' => (string) $row['title'],
            'description' => (string) $row['description'],
            'url' => '/' . (string) $row['slug'],
        ];
    }

    return $out;
}

/** @return list<array<string, mixed>> */
function apiV1Types(): array
{
    if (!function_exists('contentTablesReady') || !contentTablesReady()) {
        return [];
    }

    $rows = all(
        'SELECT slug, name, description FROM ' . t('content_type')
        . ' WHERE archived_at IS NULL ORDER BY sort, id LIMIT ' . API_V1_PAGE_LIMIT,
        []
    );

    $out = [];
    foreach ($rows as $row) {
        $out[] = [
            'slug' => (string) $row['slug'],
            'name' => (string) $row['name'],
            'description' => (string) $row['description'],
            'url' => '/api/v1/types/' . rawurlencode((string) $row['slug']),
        ];
    }

    return $out;
}

/**
 * @param array<string, mixed> $entry
 * @return array<string, mixed>
 */
function apiV1EntryPayload(array $entry): array
{
    $fields = contentTypeFields((string) $entry['type_id']);
    $data = contentEntryData($entry);
    $out = [];

    foreach ($fields as $field) {
        $options = contentFieldOptions($field);
        if (!$options['api']) {
            continue;
        }

        $key = (string) $field['field_key'];
        $raw = $data[$key] ?? '';
        $out[] = [
            'key' => $options['apiAlias'] !== '' ? $options['apiAlias'] : $key,
            'source' => $key,
            'label' => (string) $field['label'],
            'kind' => (string) $field['kind'],
            'value' => is_array($raw) ? array_values($raw) : (string) $raw,
        ];
    }

    $terms = [];
    $allowedTerms = contentTypeTerms(contentTypeById((string) $entry['type_id']) ?? []);
    foreach ($allowedTerms as $term) {
        if (in_array($term['slug'], contentEntryTermSlugs($entry), true)) {
            $terms[] = $term;
        }
    }

    return [
        'slug' => (string) $entry['slug'],
        'title' => (string) $entry['title'],
        'status' => (string) $entry['status'],
        'published_at' => (string) ($entry['published_at'] ?? ''),
        'terms' => $terms,
        'children' => array_map(static fn (array $child): array => [
            'title' => $child['title'],
            'href' => $child['href'],
        ], contentEntryChildrenViews($entry)),
        'fields' => $out,
        'excerpt' => contentEntryExcerpt($fields, $data),
    ];
}

/** @param array<string, string> $params */
function coreApiPages(array $params = []): never
{
    if (!contentTableExists('page')) {
        apiV1Respond(503, ['error' => 'Схема сайта не установлена.']);
    }

    $paging = apiV1Paging();
    if ($paging['error'] !== '') {
        apiV1Respond(400, ['error' => $paging['error']]);
    }

    $all = apiV1PublishedPages();

    apiV1Respond(200, [
        'items' => array_slice($all, $paging['offset'], $paging['limit']),
        'total' => count($all),
        'limit' => $paging['limit'],
        'offset' => $paging['offset'],
    ]);
}

/** @param array<string, string> $params */
function coreApiPage(array $params = []): never
{
    if (!contentTableExists('page')) {
        apiV1Respond(503, ['error' => 'Схема сайта не установлена.']);
    }

    $slug = (string) ($params['slug'] ?? '');
    $page = findPage($slug);

    if ($page === null || (string) $page['status'] !== PAGES_STATUS_PUBLISHED || (int) $page['noindex'] === 1) {
        apiV1Respond(404, ['error' => 'Страница не найдена.']);
    }

    $seo = pageSeoByPageId((string) $page['id']);

    apiV1Respond(200, [
        'id' => (string) $page['id'],
        'slug' => (string) $page['slug'],
        'title' => (string) $page['title'],
        'description' => (string) $page['description'],
        'url' => '/' . (string) $page['slug'],
        'sections' => array_map(static fn (array $section): array => [
            'kind' => (string) $section['kind'],
            'title' => (string) $section['title'],
            'lead_text' => (string) $section['lead_text'],
        ], pageSections((string) $page['id'], true)),
        'seo' => [
            'title' => (string) ($seo['seo_title'] ?? ''),
            'description' => (string) ($seo['seo_description'] ?? ''),
            'canonical' => (string) ($seo['canonical'] ?? ''),
        ],
    ]);
}

/** @param array<string, string> $params */
function coreApiTypes(array $params = []): never
{
    $paging = apiV1Paging();
    if ($paging['error'] !== '') {
        apiV1Respond(400, ['error' => $paging['error']]);
    }

    $all = apiV1Types();

    apiV1Respond(200, [
        'items' => array_slice($all, $paging['offset'], $paging['limit']),
        'total' => count($all),
    ]);
}

/** @param array<string, string> $params */
function coreApiType(array $params = []): never
{
    $paging = apiV1Paging();
    if ($paging['error'] !== '') {
        apiV1Respond(400, ['error' => $paging['error']]);
    }

    $type = contentTypeBySlug((string) ($params['slug'] ?? ''));
    if ($type === null || $type['archived_at'] !== null) {
        apiV1Respond(404, ['error' => 'Раздел не найден.']);
    }

    $entries = contentPublishedEntriesWithData(
        (string) $type['id'],
        CONTENT_LIST_LIMIT,
        trim((string) queryString('term', ''))
    );
    $items = [];
    foreach (array_slice($entries, $paging['offset'], $paging['limit']) as $entry) {
        $items[] = apiV1EntryPayload($entry);
    }

    apiV1Respond(200, [
        'type' => ['slug' => (string) $type['slug'], 'name' => (string) $type['name']],
        'items' => $items,
        'total' => count($entries),
        'limit' => $paging['limit'],
        'offset' => $paging['offset'],
    ]);
}

/** @param array<string, string> $params */
function coreApiEntry(array $params = []): never
{
    $type = contentTypeBySlug((string) ($params['slug'] ?? ''));
    if ($type === null || $type['archived_at'] !== null) {
        apiV1Respond(404, ['error' => 'Раздел не найден.']);
    }

    $entry = contentEntryBySlug((string) $type['id'], (string) ($params['entry'] ?? ''));
    if ($entry === null || (string) $entry['status'] !== CONTENT_STATUS_PUBLISHED) {
        apiV1Respond(404, ['error' => 'Запись не найдена.']);
    }

    apiV1Respond(200, apiV1EntryPayload($entry));
}
