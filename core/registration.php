<?php

declare(strict_types=1);

// Публичная регистрация посетителей. Включается настройкой «Добавить регистрацию»: пока её нет,
// адрес /register закрыт и ссылки в шапке не печатаются. Зарегистрированный получает роль reader —
// она не даёт прав админки и редактуры, только вход на сайт.

const REGISTRATION_ROLE = 'reader';
const REGISTRATION_PASSWORD_MIN = 8;

function registrationEnabled(): bool
{
    // На неустановленной схеме опций ещё нет: регистрация выключена, а не ошибка 500.
    if (defined('SETUP_FLOW')) {
        return false;
    }

    try {
        return getOption('registration_enabled', '') === '1';
    } catch (Throwable) {
        return false;
    }
}

/**
 * @param array<string, mixed> $values
 * @return array{ok: bool, error: string, name: string, email: string, password: string}
 */
function registrationValidate(array $values): array
{
    $fail = static fn (string $error, string $name = '', string $email = ''): array => [
        'ok' => false,
        'error' => $error,
        'name' => $name,
        'email' => $email,
        'password' => '',
    ];

    $name = mb_substr(trim((string) ($values['name'] ?? '')), 0, 120);
    $email = mb_strtolower(trim((string) ($values['email'] ?? '')));
    $password = (string) ($values['password'] ?? '');
    $again = (string) ($values['password_again'] ?? '');

    if (mb_strlen($name) < 2) {
        return $fail('Укажите имя — от двух символов.', $name, $email);
    }
    if ($email === '' || mb_strlen($email) > 190 || filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
        return $fail('Проверьте адрес почты.', $name, $email);
    }
    if (!tableExists('user')) {
        return $fail('Сайт ещё не установлен — попробуйте позже.', $name, $email);
    }
    if ((int) value('SELECT COUNT(*) FROM ' . t('user') . ' WHERE email = ? LIMIT 1', [$email]) > 0) {
        return $fail('Этот адрес уже зарегистрирован. Войдите или восстановите пароль.', $name, $email);
    }
    if (mb_strlen($password) < REGISTRATION_PASSWORD_MIN || mb_strlen($password) > 200) {
        return $fail('Пароль должен быть не короче ' . REGISTRATION_PASSWORD_MIN . ' символов.', $name, $email);
    }
    if ($password !== $again) {
        return $fail('Пароли не совпадают.', $name, $email);
    }

    return ['ok' => true, 'error' => '', 'name' => $name, 'email' => $email, 'password' => $password];
}

/**
 * @param array<string, mixed> $values
 * @return array{ok: bool, error: string, user: array{id: string, session_version: int}|null, name: string, email: string}
 */
function registrationCreate(array $values): array
{
    $checked = registrationValidate($values);
    if (!$checked['ok']) {
        return [
            'ok' => false,
            'error' => $checked['error'],
            'user' => null,
            'name' => $checked['name'],
            'email' => $checked['email'],
        ];
    }

    $id = newId();
    try {
        insert('user', [
            'id' => $id,
            'email' => $checked['email'],
            'password_hash' => hashPassword($checked['password']),
            'name' => $checked['name'],
            'role' => REGISTRATION_ROLE,
            'session_version' => 0,
            'blocked_at' => null,
            'created_at' => utcStamp(nowUtc()),
        ]);
    } catch (Throwable $error) {
        logWarn('registration.failed', ['message' => $error->getMessage()]);

        return [
            'ok' => false,
            'error' => 'Не удалось зарегистрировать — попробуйте ещё раз.',
            'user' => null,
            'name' => $checked['name'],
            'email' => $checked['email'],
        ];
    }

    logInfo('registration.created', ['id' => $id]);

    return [
        'ok' => true,
        'error' => '',
        'user' => ['id' => $id, 'session_version' => 0],
        'name' => $checked['name'],
        'email' => $checked['email'],
    ];
}
