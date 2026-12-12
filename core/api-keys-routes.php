<?php

declare(strict_types=1);

// Экран общих ключей машинного API. Ключ даёт право записи, поэтому управляют им только
// администраторы (гейт 'manage' в таблице маршрутов). Секрет показывается один раз: PRG-редирект
// кладёт его в сессию, а экран сразу забывает прочитанное.

/** @param array<string, string> $params */
function coreAdminApiKeys(array $params = []): void
{
    startSession();
    $created = $_SESSION['api_key_created'] ?? null;
    unset($_SESSION['api_key_created']);

    $alertReason = takeAdminFlashReason();
    render('admin/api-keys', [
        'notice' => noticeForAdminScreen(CORE_NOTICE_TEXT),
        'alertTitle' => adminFailureTitle($alertReason),
        'alertReason' => $alertReason,
        'keys' => apiKeysList(),
        'created' => is_string($created) ? $created : '',
    ], ['title' => 'API-ключи — админка', 'noindex' => true]);
}

/** @param array<string, string> $params */
function coreAdminApiKeysAction(array $params = []): void
{
    csrfCheck();

    if (!grantsAppManage()) {
        finishAppAction(['ok' => false, 'error' => 'Управлять ключами API может только администратор.'], '/admin/api-keys', '');

        return;
    }

    $op = postString('op');
    if ($op === 'key_create') {
        $created = apiKeyCreate(postString('label'));
        if (($created['ok'] ?? false) !== true) {
            finishAppAction($created, '/admin/api-keys', '');

            return;
        }

        startSession();
        $_SESSION['api_key_created'] = (string) $created['key'];
        finishAppAction(['ok' => true, 'error' => ''], '/admin/api-keys', 'api_key_created');

        return;
    }

    if ($op === 'key_revoke') {
        $revoked = apiKeyRevoke(postString('id'));
        if (($revoked['ok'] ?? false) === true) {
            finishAppAction($revoked, '/admin/api-keys', 'api_key_revoked');

            return;
        }

        finishAppAction($revoked, '/admin/api-keys', '');

        return;
    }

    finishAppAction(['ok' => false, 'error' => 'Неизвестное действие — ключ не изменён.'], '/admin/api-keys', '');
}
