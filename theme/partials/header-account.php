<?php

declare(strict_types=1);

/** @var bool $centered */

// Кнопка входа печатается всегда: без неё посетитель не попадёт в админку с телефона.
$user = function_exists('currentUser') ? currentUser() : null;
$blockClass = 'flex items-center text-sm' . ($centered ? ' justify-center' : ' ml-auto');
$avatar = function_exists('userAvatarHref') ? userAvatarHref($user) : '';
$person = '<svg width="22" height="22" viewBox="0 0 24 24" fill="none" aria-hidden="true">'
    . '<circle cx="12" cy="9" r="3.5" stroke="currentColor" stroke-width="1.6"/>'
    . '<path d="M5 20c0-3.5 3.1-6 7-6s7 2.5 7 6" stroke="currentColor" stroke-width="1.6" stroke-linecap="round"/>'
    . '</svg>';
$content = '<span class="inline-flex h-11 w-11 shrink-0 items-center justify-center overflow-hidden rounded-full border border-ink/20 bg-cream text-ink/70">'
    . ($avatar !== ''
        ? '<img class="h-full w-full object-cover" src="' . e($avatar) . '" alt="' . e(loc('admin', 'Профиль')) . '" width="44" height="44">'
        : $person)
    . '</span>';
?>
<div class="<?= e($blockClass) ?>">
    <?php if ($user !== null): ?>
        <?php if (function_exists('roleGrantsManage') && roleGrantsManage($user)): ?>
            <a class="inline-flex min-h-[44px] min-w-[44px] items-center justify-center rounded-full hover:bg-ink/5"
               href="/admin" title="<?= e(loc('admin', 'Админка')) ?>" aria-label="<?= e(loc('admin', 'Админка')) ?>">
                <?= $content /* @safe html */ ?>
            </a>
        <?php else: ?>
            <span class="inline-flex min-h-[44px] min-w-[44px] items-center justify-center" title="Профиль" aria-label="Профиль">
                <?= $content /* @safe html */ ?>
            </span>
            <form class="inline-flex" method="post" action="/logout">
                <?= csrfField() /* @safe html */ ?>
                <button class="inline-flex min-h-[44px] items-center hover:underline" type="submit">Выйти</button>
            </form>
        <?php endif; ?>
    <?php else: ?>
        <?php if (function_exists('registrationEnabled') && registrationEnabled()): ?>
            <a class="inline-flex min-h-[44px] min-w-[44px] items-center justify-center rounded-lg text-ink/70 hover:bg-ink/5 hover:text-ink"
               href="/register" title="Регистрация" aria-label="Регистрация">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                    <circle cx="12" cy="8" r="3.5" stroke="currentColor" stroke-width="1.8"/>
                    <path d="M5 20c0-3.5 3.1-6 7-6s7 2.5 7 6" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/>
                </svg>
            </a>
        <?php endif; ?>
        <a class="inline-flex min-h-[44px] items-center hover:underline" href="/login"><?= e(loc('login', 'Вход')) ?></a>
    <?php endif; ?>
</div>
