<?php

declare(strict_types=1);

/** @var string $notice */
/** @var string $alertTitle */
/** @var string $alertReason */
/** @var array<string, mixed>|null $user */

$name = is_array($user) ? (string) ($user['name'] ?? $user['email'] ?? '') : '';
$email = is_array($user) ? (string) ($user['email'] ?? '') : '';
$avatar = function_exists('userAvatarHref') ? userAvatarHref($user) : '';
$person = '<svg width="28" height="28" viewBox="0 0 24 24" fill="none" aria-hidden="true">'
    . '<circle cx="12" cy="9" r="3.5" stroke="currentColor" stroke-width="1.6"/>'
    . '<path d="M5 20c0-3.5 3.1-6 7-6s7 2.5 7 6" stroke="currentColor" stroke-width="1.6" stroke-linecap="round"/>'
    . '</svg>';

$content = '<section class="max-w-xl space-y-4 rounded-lg border border-ink/10 bg-white p-4">'
    . '<h2 class="text-base font-semibold">Профиль пользователя</h2>'
    . '<p class="text-sm text-ink/70">Имя и почта: ' . e($name !== '' ? $name : 'Сотрудник')
    . ($email !== '' ? ' · ' . e($email) : '') . '</p>'
    . '<div class="flex items-center gap-3"><span class="inline-flex h-14 w-14 shrink-0 items-center justify-center overflow-hidden rounded-full border border-ink/20 bg-cream text-ink/60">'
    . ($avatar !== ''
        ? '<img class="h-full w-full object-cover" src="' . e($avatar) . '" alt="Аватар" loading="lazy">'
        : $person)
    . '</span><span class="text-sm text-ink/60">Круглая картинка появится в шапке сайта. Без неё — значок человека.</span></div>'
    . '<form class="space-y-3" method="post" action="/admin/profile" enctype="multipart/form-data">'
    . csrfField()
    . partial('partials/file-picker', [
        'name' => 'avatar',
        'fileKey' => 'avatar_file',
        'value' => $avatar,
        'label' => 'Аватар',
        'hint' => 'Файл jpg, png или webp до 5 МБ. Пусто — значок человека.',
        'maxLength' => 200,
    ])
    . '<button class="inline-flex min-h-[44px] items-center rounded-lg bg-ink px-4 text-sm font-medium text-cream hover:opacity-90" type="submit">Сохранить аватар</button>'
    . '</form></section>';

$alert = partial('admin/alert', ['title' => $alertTitle, 'reason' => $alertReason]);
$tabs = partial('admin/settings-tabs', ['active' => 'profile']);

/* @safe html */ echo adminShell('Профиль', $alert . $tabs . $content, $notice);
