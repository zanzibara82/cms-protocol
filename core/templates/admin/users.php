<?php

declare(strict_types=1);

/** @var string $notice */
/** @var string $alertTitle */
/** @var string $alertReason */
/** @var list<array{id: string, name: string, email: string, role: string, roleLabel: string, created: string, status: string, version: int}> $rows */

$rowsHtml = '';
foreach ($rows as $row) {
    $statusClass = $row['status'] === 'Активен' ? 'text-good' : 'text-bad';
    $rowsHtml .= '<tr class="border-b border-ink/10 align-top">'
        . '<td class="py-3 pr-3 pl-4 text-sm font-medium">' . e($row['name']) . '</td>'
        . '<td class="py-3 pr-3 text-sm break-all">' . e($row['email']) . '</td>'
        . '<td class="py-3 pr-3 text-sm text-ink/70">' . e($row['roleLabel']) . '</td>'
        . '<td class="py-3 pr-3 text-sm ' . $statusClass . '">' . e($row['status']) . '</td>'
        . '<td class="py-3 pr-3 text-sm text-ink/70">' . e($row['created']) . '</td>'
        . '<td class="py-3 pr-4 font-mono text-xs text-ink/70">' . e((string) $row['version']) . '</td>'
        . '<td class="py-3 pr-4 text-sm"><a class="inline-flex min-h-[44px] items-center underline underline-offset-4 hover:text-accent"'
        . ' href="/admin/users/' . rawurlencode($row['id']) . '">Профиль</a></td>'
        . '</tr>';
}

$content = '<section class="min-w-0 rounded-lg border border-ink/10 bg-white p-4">'
    . '<h2 class="text-base font-semibold">Зарегистрированные пользователи</h2>'
    . '<p class="mt-1 text-sm text-ink/70">Все аккаунты сайта: посетители, зарегистрированные через форму, '
    . 'и сотрудники. Пароли и токены сессий не показываются.</p>'
    . ($rows === ''
        ? '<p class="mt-3 text-sm text-ink/70">Пользователей пока нет.</p>'
        : '<div class="mt-3 max-h-[32rem] overflow-auto" data-users-window>'
        . '<table class="w-full min-w-[52rem] text-left text-sm"><thead class="sticky top-0 bg-white">'
        . '<tr class="border-b border-ink/10 text-ink/70">'
        . '<th class="py-2 pr-3 pl-4 font-medium">Имя</th><th class="py-2 pr-3 font-medium">Почта</th>'
        . '<th class="py-2 pr-3 font-medium">Роль</th><th class="py-2 pr-3 font-medium">Состояние</th>'
        . '<th class="py-2 pr-3 font-medium">Регистрация</th><th class="py-2 pr-3 font-medium">Сессия</th>'
        . '<th class="py-2 pr-4 font-medium">Действие</th>'
        . '</tr></thead><tbody>' . $rowsHtml . '</tbody></table></div>')
    . '</section>';

$alert = partial('admin/alert', ['title' => $alertTitle, 'reason' => $alertReason]);

/* @safe html */ echo adminShell('Пользователи', $alert . '<div class="space-y-4">' . $content . '</div>', $notice);
