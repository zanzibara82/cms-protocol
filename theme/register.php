<?php

declare(strict_types=1);

/** @var string $error */
/** @var string $name */
/** @var string $email */
/** @var string $notice */
?>
<section class="mx-auto w-full max-w-sm rounded-xl border border-ink/10 bg-white p-6">
    <h1 class="text-2xl font-bold">Регистрация</h1>
    <p class="mt-2 text-sm text-ink/70">Аккаунт нужен, чтобы сайт знал вас. Пароль хранится в защищённом виде.</p>

    <?php if ($notice !== ''): ?>
        <p class="mt-4 rounded-lg border border-good/30 bg-good/10 px-4 py-3 text-sm text-good" role="status"><?= e($notice) ?></p>
    <?php endif; ?>

    <?php if ($error !== ''): ?>
        <p class="mt-4 rounded-lg border border-bad/30 bg-bad/10 px-4 py-3 text-sm text-bad" role="alert"><?= e($error) ?></p>
    <?php endif; ?>

    <form class="mt-6 space-y-4" method="post" action="/register">
        <?= csrfField() /* @safe html */ ?>
        <label class="block text-sm">
            <span class="font-medium">Имя</span>
            <input class="mt-1.5 min-h-[44px] w-full rounded-lg border border-ink/20 bg-white px-3 py-2" type="text" name="name"
                   value="<?= e($name) ?>" autocomplete="name" required maxlength="120">
        </label>
        <label class="block text-sm">
            <span class="font-medium">Почта</span>
            <input class="mt-1.5 min-h-[44px] w-full rounded-lg border border-ink/20 bg-white px-3 py-2" type="email" name="email"
                   value="<?= e($email) ?>" autocomplete="username" required maxlength="190">
        </label>
        <label class="block text-sm">
            <span class="font-medium">Пароль</span>
            <input class="mt-1.5 min-h-[44px] w-full rounded-lg border border-ink/20 bg-white px-3 py-2" type="password" name="password"
                   autocomplete="new-password" required minlength="8">
        </label>
        <label class="block text-sm">
            <span class="font-medium">Повторите пароль</span>
            <input class="mt-1.5 min-h-[44px] w-full rounded-lg border border-ink/20 bg-white px-3 py-2" type="password" name="password_again"
                   autocomplete="new-password" required minlength="8">
        </label>
        <button class="min-h-[44px] w-full rounded-lg bg-ink px-4 py-2 font-medium text-cream hover:opacity-90" type="submit">Зарегистрироваться</button>
    </form>

    <p class="mt-4 text-sm"><a class="inline-flex min-h-[44px] items-center text-ink/70 underline hover:text-ink" href="/login">Уже есть аккаунт — войти</a></p>
</section>
