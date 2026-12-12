<?php

declare(strict_types=1);

/** @var bool $centered */

// Кнопка входа печатается всегда: без неё посетитель не попадёт в админку с телефона.
$user = function_exists('currentUser') ? currentUser() : null;
$blockClass = 'flex items-center text-sm' . ($centered ? ' justify-center' : ' ml-auto');
?>
<div class="<?= e($blockClass) ?>">
    <?php if ($user !== null): ?>
        <?php if (function_exists('roleGrantsManage') && roleGrantsManage($user)): ?>
            <a class="inline-flex min-h-[44px] items-center hover:underline" href="/admin"><?= e(loc('admin', 'Админка')) ?></a>
        <?php else: ?>
            <span class="inline-flex min-h-[44px] items-center text-ink/70"><?= e((string) ($user['name'] ?? '')) ?></span>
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
