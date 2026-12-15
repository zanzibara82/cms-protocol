<?php

declare(strict_types=1);

/** @var string $notice */
/** @var string $alertTitle */
/** @var string $alertReason */
/** @var array{id: string, name: string, email: string, role: string, roleLabel: string, created: string, status: string, version: int, blocked: bool, self: bool} $user */
/** @var list<array{value: string, label: string}> $roles */

$action = '/admin/users/' . rawurlencode($user['id']);
$statusClass = $user['blocked'] ? 'text-bad' : 'text-good';

$options = '';
foreach ($roles as $role) {
    $selected = $role['value'] === $user['role'] ? ' selected' : '';
    $options .= '<option value="' . e($role['value']) . '"' . $selected . '>' . e($role['label']) . '</option>';
}

$summary = '<dl class="grid gap-3 text-sm sm:grid-cols-2">'
    . '<div><dt class="text-ink/60">Имя</dt><dd class="font-medium">' . e($user['name']) . '</dd></div>'
    . '<div><dt class="text-ink/60">Почта</dt><dd class="break-all">' . e($user['email']) . '</dd></div>'
    . '<div><dt class="text-ink/60">Роль</dt><dd>' . e($user['roleLabel']) . '</dd></div>'
    . '<div><dt class="text-ink/60">Состояние</dt><dd class="' . $statusClass . '">' . e($user['status']) . '</dd></div>'
    . '<div><dt class="text-ink/60">Регистрация</dt><dd>' . e($user['created']) . '</dd></div>'
    . '<div><dt class="text-ink/60">Номер сессии</dt><dd class="font-mono">' . e((string) $user['version']) . '</dd></div>'
    . '</dl>';

if ($user['self']) {
    $edit = '<p class="rounded-lg border border-ink/10 bg-cream p-3 text-sm text-ink/70">'
        . 'Это ваш аккаунт. Имя, почту и аватар меняйте на странице «Профиль»; '
        . 'свою роль и блокировку менять здесь нельзя — иначе можно закрыть себе вход.'
        . '</p>';
} else {
    $edit = '<form class="space-y-3" method="post" action="' . e($action) . '">'
        . csrfField()
        . '<input type="hidden" name="op" value="save">'
        . '<label class="block text-sm"><span class="block font-medium">Имя</span>'
        . '<input class="min-h-[44px] mt-1.5 w-full rounded-lg border border-ink/20 bg-white px-3 py-2 text-sm"'
        . ' type="text" name="name" value="' . e($user['name']) . '" maxlength="120" required></label>'
        . '<label class="block text-sm"><span class="block font-medium">Почта</span>'
        . '<input class="min-h-[44px] mt-1.5 w-full rounded-lg border border-ink/20 bg-white px-3 py-2 text-sm"'
        . ' type="email" name="email" value="' . e($user['email']) . '" maxlength="190" required></label>'
        . '<label class="block text-sm"><span class="block font-medium">Роль</span>'
        . '<select class="min-h-[44px] mt-1.5 w-full rounded-lg border border-ink/20 bg-white px-3 py-2 text-sm" name="role">'
        . $options . '</select></label>'
        . '<button class="inline-flex min-h-[44px] items-center rounded-lg bg-ink px-4 text-sm font-medium text-cream hover:opacity-90"'
        . ' type="submit">Сохранить профиль</button>'
        . '</form>'
        . '<div class="mt-4 border-t border-ink/10 pt-4">'
        . '<p class="text-sm text-ink/60">Блокировка закрывает вход и обрывает все активные сессии аккаунта.</p>'
        . ($user['blocked']
            ? '<form class="mt-3" method="post" action="' . e($action) . '">' . csrfField()
                . '<input type="hidden" name="op" value="unblock">'
                . '<button class="inline-flex min-h-[44px] items-center rounded-lg border border-good/30 px-3 py-1.5 text-sm text-good hover:bg-good/10"'
                . ' type="submit">Разблокировать</button></form>'
            : '<form class="mt-3" method="post" action="' . e($action) . '">' . csrfField()
                . '<input type="hidden" name="op" value="block">'
                . '<button class="inline-flex min-h-[44px] items-center rounded-lg border border-bad/30 px-3 py-1.5 text-sm text-bad hover:bg-bad/10"'
                . ' type="submit">Заблокировать</button></form>')
        . '</div>';
}

$content = '<div class="max-w-2xl space-y-4">'
    . '<section class="rounded-lg border border-ink/10 bg-white p-4">'
    . '<div class="flex flex-wrap items-center justify-between gap-2">'
    . '<h2 class="text-base font-semibold">Профиль пользователя</h2>'
    . '<a class="inline-flex min-h-[44px] items-center rounded-lg border border-ink/20 px-3 py-1.5 text-sm hover:bg-ink/5"'
    . ' href="/admin/users">К пользователям</a>'
    . '</div>'
    . '<div class="mt-3">' . $summary . '</div>'
    . '</section>'
    . '<section class="rounded-lg border border-ink/10 bg-white p-4">'
    . '<h2 class="text-base font-semibold">Изменить аккаунт</h2>'
    . '<div class="mt-3">' . $edit . '</div>'
    . '</section>'
    . '</div>';

$alert = partial('admin/alert', ['title' => $alertTitle, 'reason' => $alertReason]);

/* @safe html */ echo adminShell('Пользователи', $alert . $content, $notice);
