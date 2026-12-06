<?php

declare(strict_types=1);

// ИИ-агент редактора: настройки подключения и генерация текста через OpenAI-совместимый API.
// Ключ хранится в опции и никогда не попадает в разметку или ответ браузеру — запрос к модели
// уходит с сервера. Адрес проверяется: форма не должна превратиться в запрос к внутренним сервисам.

const AI_AGENT_DEFAULT_BASE_URL = 'https://api.openai.com/v1';
const AI_AGENT_MODEL_MAX = 120;
const AI_AGENT_KEY_MAX = 300;
const AI_AGENT_BASE_MAX = 200;
const AI_AGENT_TIMEOUT = 20;
const AI_AGENT_RATE_LIMIT = 20;
const AI_AGENT_RATE_WINDOW = 600;

/**
 * Настройки для экрана: ключ не печатается, показывается только признак того, что он сохранён.
 *
 * @return array{model: string, base_url: string, has_key: bool, key_hint: string}
 */
function aiAgentSettings(): array
{
    $key = getOption('ai_api_key', '');
    $hint = '';
    if ($key !== '') {
        $hint = '••••' . mb_substr($key, -4);
    }

    return [
        'model' => getOption('ai_model', ''),
        'base_url' => getOption('ai_base_url', AI_AGENT_DEFAULT_BASE_URL),
        'has_key' => $key !== '',
        'key_hint' => $hint,
    ];
}

/** @return array{model: string, api_key: string, base_url: string} */
function aiAgentCredentials(): array
{
    return [
        'model' => trim(getOption('ai_model', '')),
        'api_key' => trim(getOption('ai_api_key', '')),
        'base_url' => rtrim(trim(getOption('ai_base_url', AI_AGENT_DEFAULT_BASE_URL)), '/'),
    ];
}

/**
 * Проверка базового адреса: только https, без логина и пароля, не внутренний адрес.
 * Разрешение имени делается отдельно, перед запросом, — настройка не должна зависеть от DNS.
 *
 * @param callable(string): list<string>|null $resolve
 */
function aiAgentBaseUrlProblem(string $raw, ?callable $resolve = null): string
{
    $value = trim($raw);
    if ($value === '') {
        return 'Укажите базовый адрес API.';
    }
    if (mb_strlen($value) > AI_AGENT_BASE_MAX) {
        return 'Адрес API слишком длинный.';
    }

    $parts = parse_url($value);
    if ($parts === false || !isset($parts['scheme'], $parts['host'])) {
        return 'Адрес API не читается.';
    }
    if (strtolower((string) $parts['scheme']) !== 'https') {
        return 'Разрешён только https-адрес API.';
    }
    if (isset($parts['user']) || isset($parts['pass'])) {
        return 'Логин и пароль в адресе API не принимаются.';
    }

    $host = strtolower((string) $parts['host']);
    $private = static fn (string $ip): bool => filter_var(
        $ip,
        FILTER_VALIDATE_IP,
        FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE
    ) === false;

    if (filter_var($host, FILTER_VALIDATE_IP) !== false) {
        return $private($host) ? 'Внутренние адреса API недоступны.' : '';
    }

    if ($resolve !== null) {
        foreach ($resolve($host) as $ip) {
            if ($private((string) $ip)) {
                return 'Адрес API ведёт во внутреннюю сеть.';
            }
        }
    }

    return '';
}

/**
 * Проверка формы подключения. Ключ можно оставить пустым — тогда прежний не меняется;
 * галочка «удалить ключ» пишет пустое значение явно.
 *
 * @param array<string, mixed> $values
 * @return array{ok: bool, error: string, model: string, base_url: string, api_key: string, clear_key: bool}
 */
function aiAgentValidate(array $values): array
{
    $fail = static fn (string $error): array => [
        'ok' => false, 'error' => $error, 'model' => '', 'base_url' => '', 'api_key' => '', 'clear_key' => false,
    ];

    $model = trim((string) ($values['model'] ?? ''));
    if (mb_strlen($model) < 2 || mb_strlen($model) > AI_AGENT_MODEL_MAX
        || preg_match('/^[A-Za-z0-9._:\/-]+$/', $model) !== 1) {
        return $fail('Название модели — от 2 до ' . AI_AGENT_MODEL_MAX . ' символов, латиница, цифры и знаки . _ : / -.');
    }

    $base = trim((string) ($values['base_url'] ?? ''));
    $problem = aiAgentBaseUrlProblem($base);
    if ($problem !== '') {
        return $fail($problem);
    }

    $key = trim((string) ($values['api_key'] ?? ''));
    if (mb_strlen($key) > AI_AGENT_KEY_MAX || preg_match('/\s/', $key) === 1) {
        return $fail('Ключ API слишком длинный или содержит пробелы.');
    }

    return [
        'ok' => true,
        'error' => '',
        'model' => $model,
        'base_url' => rtrim($base, '/'),
        'api_key' => $key,
        'clear_key' => (string) ($values['clear_key'] ?? '') === '1',
    ];
}

/**
 * @param array{model: string, base_url: string, api_key: string, clear_key: bool} $values
 */
function aiAgentSave(array $values): void
{
    tx(static function () use ($values): void {
        setOption('ai_model', $values['model']);
        setOption('ai_base_url', $values['base_url']);
        if ($values['clear_key'] || $values['api_key'] !== '') {
            setOption('ai_api_key', $values['api_key']);
        }
    });
}

/**
 * Тело запроса к модели. Инструкция серверная, текущий текст приходит из поля редактора
 * и урезается: в prompt не должно уходить полстраницы случайно выделенного материала.
 *
 * @param array{model: string, api_key: string, base_url: string} $creds
 * @return array<string, mixed>
 */
function aiAgentPayload(string $prompt, string $current, array $creds): array
{
    $text = trim(mb_substr($current, 0, 4000));

    return [
        'model' => $creds['model'],
        'messages' => [
            [
                'role' => 'system',
                'content' => 'Ты помощник редактора сайта. Верни только готовый текст на русском языке: '
                    . 'без пояснений, кавычек и списков, если они не просят. Не выдумывай факты.',
            ],
            [
                'role' => 'user',
                'content' => 'Задание: ' . trim(mb_substr($prompt, 0, 1000))
                    . "\n\nТекущий текст: " . ($text !== '' ? $text : '(пусто)'),
            ],
        ],
        'temperature' => 0.7,
        'max_tokens' => 400,
    ];
}

/**
 * Передача запроса модели. Хук ai_agent_transport позволяет подменить транспорт в тестах,
 * не обращаясь к сети; в продукте ответ приходит через curl с серверным ключом.
 *
 * @param array<string, mixed> $payload
 * @param array{model: string, api_key: string, base_url: string} $creds
 * @return array{ok: bool, text: string, error: string}
 */
function aiAgentRequest(array $payload, array $creds): array
{
    $stub = applyFilters('ai_agent_transport', null, $payload, $creds);
    if (is_array($stub)) {
        return $stub;
    }

    $problem = aiAgentBaseUrlProblem($creds['base_url'], 'gethostbynamel');
    if ($problem !== '') {
        return ['ok' => false, 'text' => '', 'error' => $problem];
    }
    if (!function_exists('curl_init')) {
        return ['ok' => false, 'text' => '', 'error' => 'На сервере нет расширения curl — генерация недоступна.'];
    }

    $body = json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
    $handle = curl_init($creds['base_url'] . '/chat/completions');
    curl_setopt_array($handle, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_POST => true,
        CURLOPT_POSTFIELDS => $body,
        CURLOPT_TIMEOUT => AI_AGENT_TIMEOUT,
        CURLOPT_HTTPHEADER => [
            'Content-Type: application/json',
            'Authorization: Bearer ' . $creds['api_key'],
        ],
    ]);

    $raw = curl_exec($handle);
    $status = (int) curl_getinfo($handle, CURLINFO_HTTP_CODE);
    curl_close($handle);

    if (!is_string($raw) || $raw === '') {
        return ['ok' => false, 'text' => '', 'error' => 'Модель не ответила — попробуйте ещё раз.'];
    }
    if ($status < 200 || $status >= 300) {
        return ['ok' => false, 'text' => '', 'error' => 'Модель отказала (код ' . $status . '). Проверьте ключ и модель.'];
    }

    $decoded = json_decode($raw, true);
    $text = is_array($decoded) ? ($decoded['choices'][0]['message']['content'] ?? null) : null;
    if (!is_string($text) || trim($text) === '') {
        return ['ok' => false, 'text' => '', 'error' => 'Модель вернула пустой ответ.'];
    }

    return ['ok' => true, 'text' => trim(mb_substr($text, 0, 4000)), 'error' => ''];
}

/** Простой предел частоты на сессию: иконка не должна превращаться в бесплатный прокси к модели. */
function aiAgentRateOk(): bool
{
    if (!isset($_SESSION)) {
        return true;
    }

    $now = nowUtc()->getTimestamp();
    $stamps = $_SESSION['ai_agent_calls'] ?? [];
    $stamps = array_values(array_filter(
        is_array($stamps) ? $stamps : [],
        static fn (mixed $stamp): bool => is_int($stamp) && $stamp > $now - AI_AGENT_RATE_WINDOW
    ));
    if (count($stamps) >= AI_AGENT_RATE_LIMIT) {
        $_SESSION['ai_agent_calls'] = $stamps;

        return false;
    }

    $stamps[] = $now;
    $_SESSION['ai_agent_calls'] = $stamps;

    return true;
}

/**
 * @return array{ok: bool, text: string, error: string}
 */
function aiAgentGenerate(string $prompt, string $current): array
{
    $creds = aiAgentCredentials();
    if ($creds['model'] === '' || $creds['api_key'] === '') {
        return ['ok' => false, 'text' => '', 'error' => 'Сначала укажите модель и ключ API на вкладке «ИИ» в настройках.'];
    }
    if (trim($prompt) === '') {
        return ['ok' => false, 'text' => '', 'error' => 'Не задана задача для генерации.'];
    }
    if (!aiAgentRateOk()) {
        return ['ok' => false, 'text' => '', 'error' => 'Слишком много запросов — подождите несколько минут.'];
    }

    $result = aiAgentRequest(aiAgentPayload($prompt, $current, $creds), $creds);
    if (($result['ok'] ?? false) === true) {
        logInfo('ai.generated', ['model' => $creds['model'], 'length' => mb_strlen((string) $result['text'])]);
    }

    return $result;
}

/** @param array<string, mixed> $payload */
function aiJson(array $payload, int $status = 200): never
{
    respond(
        $status,
        (string) json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR),
        [
            'Content-Type' => 'application/json; charset=utf-8',
            'Cache-Control' => 'no-store',
        ]
    );
}
