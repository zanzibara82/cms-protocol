<?php

declare(strict_types=1);

// Безопасность: настройки защиты от подбора пароля, список забаненных адресов и чтение журнала.
// Бан не хранится отдельной таблицей: он выводится из tbl_login_attempt — неудачные попытки
// сами истекают вместе с окном, а очистка журнала в тестах автоматически снимает бан.

const SECURITY_ATTEMPTS_DEFAULT = 3;
const SECURITY_WINDOW_DEFAULT = 30;
const SECURITY_ATTEMPTS_MIN = 1;
const SECURITY_ATTEMPTS_MAX = 20;
const SECURITY_WINDOW_MIN = 1;
const SECURITY_WINDOW_MAX = 1440;
const SECURITY_LOG_LINES = 200;
const SECURITY_LOG_BYTES = 524288;

/**
 * @return array{enabled: bool, attempts: int, window: int}
 */
function securitySettings(): array
{
    if (defined('SETUP_FLOW')) {
        return ['enabled' => false, 'attempts' => SECURITY_ATTEMPTS_DEFAULT, 'window' => SECURITY_WINDOW_DEFAULT];
    }

    $attempts = (int) getOption('security_attempts', (string) SECURITY_ATTEMPTS_DEFAULT);
    $window = (int) getOption('security_window', (string) SECURITY_WINDOW_DEFAULT);

    return [
        'enabled' => getOption('security_enabled', '1') === '1',
        'attempts' => max(SECURITY_ATTEMPTS_MIN, min(SECURITY_ATTEMPTS_MAX, $attempts)),
        'window' => max(SECURITY_WINDOW_MIN, min(SECURITY_WINDOW_MAX, $window)),
    ];
}

/**
 * @param array<string, mixed> $values
 * @return array{ok: bool, error: string, enabled: bool, attempts: int, window: int}
 */
function securityValidate(array $values): array
{
    $fail = static fn (string $error): array => [
        'ok' => false, 'error' => $error, 'enabled' => false, 'attempts' => 0, 'window' => 0,
    ];

    $attempts = trim((string) ($values['attempts'] ?? ''));
    $window = trim((string) ($values['window'] ?? ''));

    if (!ctype_digit($attempts) || (int) $attempts < SECURITY_ATTEMPTS_MIN || (int) $attempts > SECURITY_ATTEMPTS_MAX) {
        return $fail('Число попыток — от ' . SECURITY_ATTEMPTS_MIN . ' до ' . SECURITY_ATTEMPTS_MAX . '.');
    }
    if (!ctype_digit($window) || (int) $window < SECURITY_WINDOW_MIN || (int) $window > SECURITY_WINDOW_MAX) {
        return $fail('Окно блокировки — от ' . SECURITY_WINDOW_MIN . ' до ' . SECURITY_WINDOW_MAX . ' минут.');
    }

    return [
        'ok' => true,
        'error' => '',
        'enabled' => (string) ($values['enabled'] ?? '') === '1',
        'attempts' => (int) $attempts,
        'window' => (int) $window,
    ];
}

/**
 * @param array{enabled: bool, attempts: int, window: int} $values
 */
function securitySave(array $values): void
{
    tx(static function () use ($values): void {
        setOption('security_enabled', $values['enabled'] ? '1' : '');
        setOption('security_attempts', (string) $values['attempts']);
        setOption('security_window', (string) $values['window']);
    });
}

/** Адрес забанен, если неудач за окно достаточно — бан живёт ровно столько, сколько живут попытки. */
function securityIsBanned(string $ip): bool
{
    $settings = securitySettings();
    if (!$settings['enabled']) {
        return false;
    }

    $since = utcStamp(nowUtc()->sub(new DateInterval('PT' . $settings['window'] . 'M')));

    return (int) value(
        'SELECT COUNT(*) FROM ' . t('login_attempt') . ' WHERE ip = ? AND attempted_at > ?',
        [$ip, $since]
    ) >= $settings['attempts'];
}

/** @return list<array{ip: string, attempts: int, last_at: string}> */
function securityBannedIps(): array
{
    $settings = securitySettings();
    if (!$settings['enabled']) {
        return [];
    }

    $since = utcStamp(nowUtc()->sub(new DateInterval('PT' . $settings['window'] . 'M')));
    $rows = all(
        'SELECT ip, COUNT(*) AS attempts, MAX(attempted_at) AS last_at FROM ' . t('login_attempt')
        . ' WHERE attempted_at > ? GROUP BY ip HAVING COUNT(*) >= ? ORDER BY last_at DESC LIMIT 200',
        [$since, $settings['attempts']]
    );

    $out = [];
    foreach ($rows as $row) {
        $out[] = [
            'ip' => (string) $row['ip'],
            'attempts' => (int) $row['attempts'],
            'last_at' => (string) $row['last_at'],
        ];
    }

    return $out;
}

/** Снятие бана: удаляем неудачные попытки этого адреса из журнала. */
function securityUnbanIp(string $ip): bool
{
    if (filter_var($ip, FILTER_VALIDATE_IP) === false) {
        return false;
    }

    run('DELETE FROM ' . t('login_attempt') . ' WHERE ip = ?', [$ip]);
    logInfo('security.unban', ['ip' => $ip]);

    return true;
}

/**
 * Последние строки журнала: читается только хвост файла, и каждая строка разбирается как JSON.
 * Битые строки пропускаются — один обрыв не должен прятать всю историю.
 *
 * @return list<array{at: string, level: string, event: string, context: string}>
 */
function securityLog(int $limit = SECURITY_LOG_LINES): array
{
    $path = logPath();
    if (!is_file($path)) {
        return [];
    }

    $handle = @fopen($path, 'rb');
    if ($handle === false) {
        return [];
    }

    $size = (int) filesize($path);
    $offset = max(0, $size - SECURITY_LOG_BYTES);
    fseek($handle, $offset);
    $raw = (string) stream_get_contents($handle);
    fclose($handle);

    $lines = explode("\n", $raw);
    if ($offset > 0) {
        array_shift($lines);
    }

    $out = [];
    foreach (array_reverse($lines) as $line) {
        $decoded = json_decode(trim($line), true);
        if (!is_array($decoded)) {
            continue;
        }

        $out[] = [
            'at' => (string) ($decoded['at'] ?? ''),
            'level' => (string) ($decoded['level'] ?? ''),
            'event' => (string) ($decoded['event'] ?? ''),
            'context' => (string) json_encode($decoded['context'] ?? [], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
        ];
        if (count($out) >= $limit) {
            break;
        }
    }

    return $out;
}
