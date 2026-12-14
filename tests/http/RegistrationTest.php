<?php

declare(strict_types=1);

namespace Cms\Tests\http;

use Cms\Tests\TestDb;
use PHPUnit\Framework\TestCase;

final class RegistrationTest extends TestCase
{
    public static function setUpBeforeClass(): void
    {
        TestDb::reset();
        TestDb::clearTable('user');
        Kernel::start();
    }

    public static function tearDownAfterClass(): void
    {
        Kernel::stop();
    }

    protected function setUp(): void
    {
        Kernel::freshCookies();
        TestDb::clearTable('user');
        deleteOption('registration_enabled');
    }

    protected function tearDown(): void
    {
        deleteOption('registration_enabled');
    }

    public function testРегистрацияЗакрытаПокаВыключена(): void
    {
        self::assertSame(404, Kernel::get('/register')['status']);
        self::assertStringNotContainsString('aria-label="Регистрация"', Kernel::get('/')['body']);
    }

    public function testИконкаОткрываетФормуИСоздаётПосетителя(): void
    {
        setOption('registration_enabled', '1');

        $home = Kernel::get('/');
        self::assertSame(200, $home['status']);
        self::assertStringContainsString('aria-label="Регистрация"', $home['body']);
        self::assertStringContainsString('href="/register"', $home['body']);

        $form = Kernel::get('/register');
        self::assertSame(200, $form['status']);
        self::assertStringContainsString('<title>Регистрация</title>', $form['body']);
        self::assertStringContainsString('action="/register"', $form['body']);
        self::assertStringContainsString('name="name"', $form['body']);
        self::assertStringContainsString('name="password_again"', $form['body']);

        $saved = Kernel::post('/register', [
            '_token' => Kernel::tokenFrom($form['body']),
            'name' => 'Анна',
            'email' => 'anna@example.test',
            'password' => 'надёжный-пароль',
            'password_again' => 'надёжный-пароль',
        ]);
        self::assertSame(302, $saved['status']);
        self::assertSame('/?notice=registration_completed', $saved['headers']['location']);

        $user = one('SELECT email, name, role FROM ' . t('user') . ' WHERE email = ? LIMIT 1', ['anna@example.test']);
        self::assertNotNull($user);
        self::assertSame(REGISTRATION_ROLE, $user['role']);

        $after = Kernel::get('/');
        self::assertStringContainsString('aria-label="Профиль"', $after['body'], 'после регистрации посетитель вошёл');
        self::assertStringContainsString('action="/logout"', $after['body']);
        $admin = Kernel::get('/admin');
        self::assertNotSame(200, $admin['status'], 'у посетителя нет прав админки');
        self::assertStringNotContainsString('Сводка', $admin['body']);
    }

    public function testНеверныйПарольВозвращаетФормуSError(): void
    {
        setOption('registration_enabled', '1');
        $form = Kernel::get('/register');

        $bad = Kernel::post('/register', [
            '_token' => Kernel::tokenFrom($form['body']),
            'name' => 'Анна',
            'email' => 'anna@example.test',
            'password' => 'длинный-пароль',
            'password_again' => 'совсем-другой',
        ]);
        self::assertSame(200, $bad['status']);
        self::assertStringContainsString('Пароли не совпадают', $bad['body']);
        self::assertSame(0, (int) value('SELECT COUNT(*) FROM ' . t('user')));
    }
}
