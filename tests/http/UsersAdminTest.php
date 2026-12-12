<?php

declare(strict_types=1);

namespace Cms\Tests\http;

use Cms\Tests\TestDb;
use PHPUnit\Framework\TestCase;

final class UsersAdminTest extends TestCase
{
    public static function setUpBeforeClass(): void
    {
        TestDb::reset();
        TestDb::clearTable('user');
        TestDb::seedUser('admin@school.dev', 'админ-пароль', 'admin');
        TestDb::seedUser('redaktor@school.dev', 'редактор-пароль', 'editor');

        Kernel::start();
    }

    public static function tearDownAfterClass(): void
    {
        Kernel::stop();
    }

    protected function setUp(): void
    {
        Kernel::freshCookies();
    }

    private function login(string $email, string $password): void
    {
        $login = Kernel::get('/login');
        Kernel::post('/login', [
            '_token' => Kernel::tokenFrom($login['body']),
            'email' => $email,
            'password' => $password,
        ]);
    }

    public function testСписокПользователейЗакрытГостюИРедактору(): void
    {
        self::assertSame(302, Kernel::get('/admin/users')['status']);

        $this->login('redaktor@school.dev', 'редактор-пароль');
        self::assertSame(403, Kernel::get('/admin/users')['status']);
    }

    public function testАдминВидитЗарегистрированныхПользователейИИхДанные(): void
    {
        setOption('registration_enabled', '1');
        $form = Kernel::get('/register');
        Kernel::post('/register', [
            '_token' => Kernel::tokenFrom($form['body']),
            'name' => 'ПосетительSite',
            'email' => 'visitor@example.test',
            'password' => 'пароль-посетителя',
            'password_again' => 'пароль-посетителя',
        ]);

        // Выйти из сессии посетителя и войти администратором.
        Kernel::freshCookies();
        $this->login('admin@school.dev', 'админ-пароль');
        $screen = Kernel::get('/admin/users');

        self::assertSame(200, $screen['status']);
        self::assertStringContainsString('Зарегистрированные пользователи', $screen['body']);
        self::assertStringContainsString('ПосетительSite', $screen['body'], 'имя зарегистрированного');
        self::assertStringContainsString('visitor@example.test', $screen['body'], 'почта зарегистрированного');
        self::assertStringContainsString('Посетитель', $screen['body'], 'роль зарегистрированного посетителя');
        self::assertStringContainsString('admin@school.dev', $screen['body']);
        self::assertStringContainsString('Администратор', $screen['body']);
        self::assertStringNotContainsString('password_hash', $screen['body'], 'хэш пароля не печатается');
        self::assertStringNotContainsString('$argon2id$', $screen['body']);
        self::assertStringContainsString('data-users-window', $screen['body'], 'список в окне с прокруткой');

        deleteOption('registration_enabled');
    }
}
