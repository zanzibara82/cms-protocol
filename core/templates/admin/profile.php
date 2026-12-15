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

// Превью small: рядом с ним справа стоит поле выбора файла (layout 'side' у частила).
$preview = '<span class="inline-flex h-12 w-12 shrink-0 items-center justify-center overflow-hidden rounded-full border border-ink/20 bg-cream text-ink/60">'
    . ($avatar !== ''
        ? '<img class="h-full w-full object-cover" src="' . e($avatar) . '" alt="Аватар" loading="lazy">'
        : $person)
    . '</span>';

$details = '<section class="rounded-lg border border-ink/10 bg-white p-4">'
    . '<h2 class="text-base font-semibold">Профиль пользователя</h2>'
    . '<p class="mt-1 text-sm text-ink/70">Имя и адрес почты видны в шапке сайта и в списке пользователей.</p>'
    . '<form class="mt-3 space-y-3" method="post" action="/admin/profile">'
    . csrfField()
    . '<input type="hidden" name="op" value="save">'
    . '<label class="block text-sm"><span class="block font-medium">ФИО</span>'
    . '<input class="min-h-[44px] mt-1.5 w-full rounded-lg border border-ink/20 bg-white px-3 py-2 text-sm"'
    . ' type="text" name="name" value="' . e($name) . '" maxlength="120" required></label>'
    . '<label class="block text-sm"><span class="block font-medium">Почта</span>'
    . '<input class="min-h-[44px] mt-1.5 w-full rounded-lg border border-ink/20 bg-white px-3 py-2 text-sm"'
    . ' type="email" name="email" value="' . e($email) . '" maxlength="190" required></label>'
    . '<button class="inline-flex min-h-[44px] items-center rounded-lg bg-ink px-4 text-sm font-medium text-cream hover:opacity-90"'
    . ' type="submit">Сохранить данные</button>'
    . '</form></section>';

$avatarForm = '<section class="rounded-lg border border-ink/10 bg-white p-4">'
    . '<h2 class="text-base font-semibold">Аватар</h2>'
    . '<p class="mt-1 text-sm text-ink/70">Круглая картинка появится в шапке сайта. Без неё — значок человека.</p>'
    . '<form class="mt-3 space-y-3" method="post" action="/admin/profile" enctype="multipart/form-data">'
    . csrfField()
    . '<input type="hidden" name="op" value="avatar">'
    . partial('partials/file-picker', [
        'name' => 'avatar',
        'fileKey' => 'avatar_file',
        'value' => $avatar,
        'label' => 'Аватар',
        'hint' => 'Файл jpg, png или webp до 5 МБ. Пусто — значок человека.',
        'maxLength' => 200,
        'preview' => $preview,
        'layout' => 'side',
    ])
    . '<button class="inline-flex min-h-[44px] items-center rounded-lg bg-ink px-4 text-sm font-medium text-cream hover:opacity-90"'
    . ' type="submit">Сохранить аватар</button>'
    . '</form></section>';

$passwordForm = '<section class="rounded-lg border border-ink/10 bg-white p-4">'
    . '<h2 class="text-base font-semibold">Смена пароля</h2>'
    . '<p class="mt-1 text-sm text-ink/70">После смены все сессии завершатся — войдите заново с новым паролем.</p>'
    . '<form class="mt-3 space-y-3" method="post" action="/admin/profile">'
    . csrfField()
    . '<input type="hidden" name="op" value="password">'
    . '<label class="block text-sm"><span class="block font-medium">Текущий пароль</span>'
    . '<input class="min-h-[44px] mt-1.5 w-full rounded-lg border border-ink/20 bg-white px-3 py-2 text-sm"'
    . ' type="password" name="current_password" autocomplete="current-password" required></label>'
    . '<label class="block text-sm"><span class="block font-medium">Новый пароль</span>'
    . '<input class="min-h-[44px] mt-1.5 w-full rounded-lg border border-ink/20 bg-white px-3 py-2 text-sm"'
    . ' type="password" name="password" autocomplete="new-password" minlength="10" maxlength="200" required></label>'
    . '<label class="block text-sm"><span class="block font-medium">Повторите новый пароль</span>'
    . '<input class="min-h-[44px] mt-1.5 w-full rounded-lg border border-ink/20 bg-white px-3 py-2 text-sm"'
    . ' type="password" name="password_again" autocomplete="new-password" minlength="10" maxlength="200" required></label>'
    . '<button class="inline-flex min-h-[44px] items-center rounded-lg bg-ink px-4 text-sm font-medium text-cream hover:opacity-90"'
    . ' type="submit">Сменить пароль</button>'
    . '</form></section>';

$content = '<div class="max-w-2xl space-y-4">' . $details . $avatarForm . $passwordForm . '</div>';

$alert = partial('admin/alert', ['title' => $alertTitle, 'reason' => $alertReason]);
$tabs = partial('admin/settings-tabs', ['active' => 'profile']);

/* @safe html */ echo adminShell('Профиль', $alert . $tabs . $content, $notice);
