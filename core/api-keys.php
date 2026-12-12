<?php

declare(strict_types=1);

// Общие ключи доступа к машинному API записи. Сессия администратора для внешней системы
// недоступна, поэтому ключ приходит заголовком Bearer и сверяется по хешу. Полный секрет живёт
// только в ответе на создание: в базе — префикс и sha256, отозванный ключ больше не работает.

const API_KEY_PREFIX = 'cmsapi_';
const API_KEY_RANDOM_BYTES = 20;
const API_KEY_HEX_LENGTH = 40;
const API_KEY_MAX = 20;
const API_KEY_TOUCH_MINUTES = 1;

function apiKeyGenerate(): string
{
    return API_KEY_PREFIX . bin2hex(random_bytes(API_KEY_RANDOM_BYTES));
}

function apiKeyShape(string $key): ?string
{
    $clean = trim($key);
    if (!str_starts_with($clean, API_KEY_PREFIX)) {
        return null;
    }

    $secret = substr($clean, strlen(API_KEY_PREFIX));
    if (strlen($secret) !== API_KEY_HEX_LENGTH || preg_match('/^[0-9a-f]+$/', $secret) !== 1) {
        return null;
    }

    return $clean;
}

function apiKeyHash(string $key): string
{
    return hash('sha256', $key);
}

/** Заголовок Authorization из доступных источников (FPM, CGI, getallheaders). */
function apiKeyAuthHeader(): string
{
    foreach (['HTTP_AUTHORIZATION', 'REDIRECT_HTTP_AUTHORIZATION'] as $name) {
        $value = $_SERVER[$name] ?? '';
        if (is_string($value) && trim($value) !== '') {
            return $value;
        }
    }

    if (function_exists('getallheaders')) {
        foreach (getallheaders() as $name => $value) {
            if (strcasecmp((string) $name, 'Authorization') === 0 && is_string($value)) {
                return $value;
            }
        }
    }

    return '';
}

/**
 * @return array{id: string, label: string}|null
 */
function apiKeyAuthenticate(string $header): ?array
{
    if (!tableExists('api_key')) {
        return null;
    }
    if (preg_match('/^Bearer\s+(\S+)$/i', trim($header), $matches) !== 1) {
        return null;
    }

    $clean = apiKeyShape($matches[1]);
    if ($clean === null) {
        return null;
    }

    $row = one(
        'SELECT id, label FROM ' . t('api_key') . ' WHERE key_hash = ? AND revoked_at IS NULL LIMIT 1',
        [apiKeyHash($clean)]
    );
    if ($row === null) {
        return null;
    }

    $moment = nowUtc();
    $cutoff = utcStamp($moment->sub(new DateInterval('PT' . API_KEY_TOUCH_MINUTES . 'M')));
    run(
        'UPDATE ' . t('api_key') . ' SET last_used_at = ?'
        . ' WHERE id = ? AND (last_used_at IS NULL OR last_used_at < ?)',
        [utcStamp($moment), (string) $row['id'], $cutoff]
    );

    return ['id' => (string) $row['id'], 'label' => (string) $row['label']];
}

/** @return list<array{id: string, label: string, prefix: string, created_at: string, last_used_at: string, revoked_at: string}> */
function apiKeysList(): array
{
    if (!tableExists('api_key')) {
        return [];
    }

    $rows = all(
        'SELECT id, label, key_prefix, created_at, last_used_at, revoked_at FROM ' . t('api_key')
        . ' ORDER BY created_at DESC LIMIT 100',
        []
    );

    $out = [];
    foreach ($rows as $row) {
        $out[] = [
            'id' => (string) $row['id'],
            'label' => (string) $row['label'],
            'prefix' => (string) $row['key_prefix'],
            'created_at' => (string) $row['created_at'],
            'last_used_at' => (string) ($row['last_used_at'] ?? ''),
            'revoked_at' => (string) ($row['revoked_at'] ?? ''),
        ];
    }

    return $out;
}

/** @return array{ok: bool, label: string, error: string} */
function apiKeyValidateLabel(string $raw): array
{
    $label = trim($raw);
    if ($label === '') {
        return ['ok' => false, 'label' => '', 'error' => 'Подпишите ключ — например «Кабинет интеграций».'];
    }
    if (mb_strlen($label) > 190) {
        return ['ok' => false, 'label' => mb_substr($label, 0, 190), 'error' => 'Метка длиннее 190 знаков — сократите её.'];
    }

    return ['ok' => true, 'label' => $label, 'error' => ''];
}

/** @return array{ok: bool, error: string, key: string, id: string} */
function apiKeyCreate(string $label): array
{
    $fail = static fn (string $error): array => ['ok' => false, 'error' => $error, 'key' => '', 'id' => ''];

    if (!tableExists('api_key')) {
        return $fail('Таблицы ключей нет — примените обновление ядра.');
    }

    $check = apiKeyValidateLabel($label);
    if (!$check['ok']) {
        return $fail($check['error']);
    }

    /** @var array{key: string, id: string}|null $created */
    $created = tx(static function () use ($check): ?array {
        $active = all(
            'SELECT id FROM ' . t('api_key') . ' WHERE revoked_at IS NULL LIMIT ' . (API_KEY_MAX + 1) . ' FOR UPDATE',
            []
        );
        if (count($active) >= API_KEY_MAX) {
            return null;
        }

        $key = apiKeyGenerate();
        $id = newId();
        insert('api_key', [
            'id' => $id,
            'label' => $check['label'],
            'key_prefix' => substr($key, 0, 12),
            'key_hash' => apiKeyHash($key),
            'created_at' => utcStamp(nowUtc()),
            'last_used_at' => null,
            'revoked_at' => null,
        ]);

        return ['key' => $key, 'id' => $id];
    });

    if ($created === null) {
        return $fail('Действующих ключей уже ' . API_KEY_MAX . ' — отзовите один, прежде чем заводить новый.');
    }

    logInfo('api_key.created', ['id' => $created['id']]);

    return ['ok' => true, 'error' => '', 'key' => $created['key'], 'id' => $created['id']];
}

/** @return array{ok: bool, error: string, id: string} */
function apiKeyRevoke(string $id): array
{
    $fail = static fn (string $error): array => ['ok' => false, 'error' => $error, 'id' => ''];

    if (!tableExists('api_key')) {
        return $fail('Таблицы ключей нет — примените обновление ядра.');
    }

    $row = one(
        'SELECT id, revoked_at FROM ' . t('api_key') . ' WHERE id = ? LIMIT 1',
        [mb_substr(trim($id), 0, 26)]
    );
    if ($row === null) {
        return $fail('Такого ключа уже нет — обновите список.');
    }
    if ($row['revoked_at'] !== null) {
        return $fail('Ключ уже отозван.');
    }

    run('UPDATE ' . t('api_key') . ' SET revoked_at = ? WHERE id = ?', [utcStamp(nowUtc()), (string) $row['id']]);
    logInfo('api_key.revoked', ['id' => (string) $row['id']]);

    return ['ok' => true, 'error' => '', 'id' => (string) $row['id']];
}
