<?php

declare(strict_types=1);

// Запись через машинное API: те же доменные функции, что и редактор, но вместо сессии —
// отзываемый ключ доступа. Ответы — JSON с теми же запретами на кэш и индекс, что и чтение.
//
// Маршруты объявлены sessionless, поэтому сессионный CSRF здесь не работает. Страж требует
// csrfCheck() в каждом POST-обработчике: режим 'public' сверяет подпись через фильтр, и этот
// фильтр проверяет Bearer-ключ, не открывая сессию. При отказе он отвечает JSON-401 сам.

/**
 * Тело запроса: JSON по Content-Type или обычные поля формы. Оба пути нужны — локальные скрипты
 * удобнее шлют форму, а интеграции ожидают JSON.
 *
 * @return array<string, mixed>
 */
function apiV1Input(): array
{
    $type = strtolower(trim((string) ($_SERVER['CONTENT_TYPE'] ?? '')));
    if (str_contains($type, 'application/json')) {
        $raw = file_get_contents('php://input');
        if (is_string($raw) && $raw !== '') {
            $decoded = json_decode($raw, true);
            if (is_array($decoded)) {
                return $decoded;
            }
        }
    }

    return $_POST;
}

/** @param array<string, mixed> $input */
function apiV1Field(array $input, string $key, int $max): string
{
    $value = $input[$key] ?? '';

    return is_string($value) ? mb_substr(trim($value), 0, $max) : '';
}

/** @return array{id: string, label: string} */
function apiV1WriteAuthorize(): array
{
    static $actor = null;
    if (is_array($actor)) {
        return $actor;
    }

    $key = apiKeyAuthenticate(apiKeyAuthHeader());
    if ($key === null) {
        apiV1Respond(401, [
            'ok' => false,
            'error' => 'Нужен действующий ключ доступа: Authorization: Bearer <ключ>.',
        ]);
    }

    $actor = ['id' => (string) $key['id'], 'label' => (string) $key['label']];

    return $actor;
}

/** Фильтр CSRF для machinery-запросов: сессию не открывает, ключ проверяет сам. */
function apiV1WriteBoot(): void
{
    // Приоритет 100: фильтр раздела SEO возвращает своё булево значение и не сохраняет чужое
    // «проверено», поэтому наш фильтр обязан отработать последним и оставить true нетронутым.
    addFilter('csrf_public_token', static function (mixed $value): mixed {
        if (!str_starts_with(requestPath(), '/api/v1/')) {
            return $value;
        }
        apiV1WriteAuthorize();

        return true;
    }, 100);
}

/**
 * @param array<string, mixed> $input
 * @return array<string, mixed>
 */
function apiV1PageValues(array $input): array
{
    $title = apiV1Field($input, 'title', PAGES_FIELDS['title']['max']);
    $status = apiV1Field($input, 'status', 20);
    $layout = apiV1Field($input, 'layout', 32);

    return [
        'title' => $title,
        'slug' => apiV1Field($input, 'slug', PAGES_SLUG_MAX),
        'description' => apiV1Field($input, 'description', PAGES_FIELDS['description']['max']),
        'status' => in_array($status, PAGES_STATUSES, true) ? $status : PAGES_STATUS_DRAFT,
        'noindex' => isset($input['noindex']) && (bool) $input['noindex'] ? '1' : '0',
        'layout' => pageLayoutPlan($layout)['layout'],
    ];
}

/**
 * @param array<string, mixed> $input
 * @return array<string, string>
 */
function apiV1SectionValues(array $input): array
{
    $kind = apiV1Field($input, 'kind', 48);
    $known = [];
    foreach (pagesKindOptions() as $option) {
        $known[(string) $option['kind']] = true;
    }
    if (!isset($known[$kind])) {
        return [];
    }

    return [
        'kind' => $kind,
        'anchor' => apiV1Field($input, 'anchor', PAGES_FIELDS['anchor']['max']),
        'badge' => apiV1Field($input, 'badge', PAGES_FIELDS['badge']['max']),
        'title' => apiV1Field($input, 'title', PAGES_FIELDS['sectionTitle']['max']),
        'lead_text' => apiV1Field($input, 'lead_text', PAGES_FIELDS['leadText']['max']),
        'note' => apiV1Field($input, 'note', PAGES_FIELDS['note']['max']),
        'image' => apiV1Field($input, 'image', PAGES_FIELDS['image']['max']),
        'image_alt' => apiV1Field($input, 'image_alt', PAGES_FIELDS['imageAlt']['max']),
    ];
}

/** @return array<string, mixed> */
function apiV1WriteMeta(string $comment): array
{
    return [
        'operation' => 'system',
        'source' => 'api',
        'comment' => $comment,
    ];
}

function coreApiPageCreate(): never
{
    csrfCheck('public');
    $actor = apiV1WriteAuthorize();
    $input = apiV1Input();
    $values = apiV1PageValues($input);

    if (mb_strlen($values['title']) < PAGES_FIELDS['title']['min']) {
        apiV1Respond(400, ['ok' => false, 'error' => 'Заголовок короче ' . PAGES_FIELDS['title']['min'] . ' знаков — укажите title.']);
    }

    $plan = pageSlugPlan($values['slug'], $values['title'], static fn (string $slug): bool => pageSlugTaken($slug));
    if ($plan['error'] !== '') {
        apiV1Respond(400, ['ok' => false, 'error' => $plan['error']]);
    }
    $values['slug'] = $plan['slug'];

    $created = createPage($values, nowUtc(), apiV1WriteMeta('Создано через API: ' . $actor['label']));
    if (($created['ok'] ?? false) !== true) {
        apiV1Respond(400, ['ok' => false, 'error' => (string) ($created['error'] ?? 'Страница не создана.')]);
    }

    $sections = $input['sections'] ?? [];
    $made = 0;
    foreach (is_array($sections) ? $sections : [] as $raw) {
        $section = apiV1SectionValues(is_array($raw) ? $raw : []);
        if ($section === []) {
            apiV1Respond(400, ['ok' => false, 'error' => 'В массиве sections неизвестный вид блока.']);
        }
        $result = createSection((string) $created['id'], $section, nowUtc(), apiV1WriteMeta('Добавлено через API: ' . $actor['label']));
        if (($result['ok'] ?? false) !== true) {
            apiV1Respond(400, ['ok' => false, 'error' => (string) ($result['error'] ?? 'Блок не добавлен.')]);
        }
        $made++;
    }

    apiV1Respond(201, [
        'ok' => true,
        'id' => (string) $created['id'],
        'slug' => $values['slug'],
        'url' => '/' . $values['slug'],
        'sections' => $made,
    ]);
}

/** @param array<string, string> $params */
function coreApiPageUpdate(array $params = []): never
{
    csrfCheck('public');
    $actor = apiV1WriteAuthorize();
    $slug = (string) ($params['slug'] ?? '');
    $page = findPage($slug);
    if ($page === null) {
        apiV1Respond(404, ['ok' => false, 'error' => 'Страница не найдена.']);
    }

    $input = apiV1Input();
    $values = apiV1PageValues($input);
    if (mb_strlen($values['title']) < PAGES_FIELDS['title']['min']) {
        apiV1Respond(400, ['ok' => false, 'error' => 'Заголовок слишком короткий — укажите title.']);
    }
    $meta = apiV1WriteMeta('Обновлено через API: ' . $actor['label']);
    $meta['expected_version'] = isset($input['expected_version']) ? (int) $input['expected_version'] : null;
    $meta['idempotency_key'] = apiV1Field($input, 'idempotency_key', 80);

    $updated = updatePage((string) $page['id'], $values, nowUtc(), $meta);
    if (($updated['ok'] ?? false) !== true) {
        $status = isset($updated['conflict']) ? 409 : 400;
        apiV1Respond($status, [
            'ok' => false,
            'error' => (string) ($updated['error'] ?? 'Страница не обновлена.'),
            'conflict' => $updated['conflict'] ?? null,
        ]);
    }

    apiV1Respond(200, [
        'ok' => true,
        'id' => (string) $page['id'],
        'slug' => (string) ($updated['slug'] ?? $page['slug']),
        'version' => $updated['version'] ?? null,
        'replayed' => (bool) ($updated['replayed'] ?? false),
    ]);
}

/** @param array<string, string> $params */
function coreApiSectionCreate(array $params = []): never
{
    csrfCheck('public');
    $actor = apiV1WriteAuthorize();
    $slug = (string) ($params['slug'] ?? '');
    $page = findPage($slug);
    if ($page === null) {
        apiV1Respond(404, ['ok' => false, 'error' => 'Страница не найдена.']);
    }

    $section = apiV1SectionValues(apiV1Input());
    if ($section === []) {
        apiV1Respond(400, ['ok' => false, 'error' => 'Неизвестный вид блока — укажите kind из справочника.']);
    }

    $meta = apiV1WriteMeta('Блок добавлен через API: ' . $actor['label']);
    $created = createSection((string) $page['id'], $section, nowUtc(), $meta);
    if (($created['ok'] ?? false) !== true) {
        apiV1Respond(400, ['ok' => false, 'error' => (string) ($created['error'] ?? 'Блок не добавлен.')]);
    }

    apiV1Respond(201, ['ok' => true, 'id' => (string) $created['id'], 'page' => $slug]);
}
