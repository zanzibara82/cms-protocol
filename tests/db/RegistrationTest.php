<?php

declare(strict_types=1);

namespace Cms\Tests\db;

use Cms\Tests\TestDb;
use PHPUnit\Framework\TestCase;

final class RegistrationTest extends TestCase
{
    public static function setUpBeforeClass(): void
    {
        TestDb::reset();
    }

    protected function setUp(): void
    {
        deleteOption('registration_enabled');
        TestDb::clearTable('user');
    }

    protected function tearDown(): void
    {
        deleteOption('registration_enabled');
    }

    public function testРегистрацияВыключенаПокаФлажокНеВключён(): void
    {
        self::assertFalse(registrationEnabled());
        setOption('registration_enabled', '1');
        self::assertTrue(registrationEnabled());
    }

    public function testПосетительСоздаётсяБезПравАдминки(): void
    {
        $created = registrationCreate([
            'name' => 'Мария',
            'email' => 'Maria@Example.test',
            'password' => 'длинный-пароль',
            'password_again' => 'длинный-пароль',
        ]);

        self::assertTrue($created['ok'], $created['error']);
        self::assertNotNull($created['user']);
        $row = one('SELECT email, name, role, password_hash FROM ' . t('user') . ' WHERE id = ? LIMIT 1', [$created['user']['id']]);
        self::assertNotNull($row);
        self::assertSame('maria@example.test', $row['email']);
        self::assertSame('Мария', $row['name']);
        self::assertSame(REGISTRATION_ROLE, $row['role']);
        self::assertTrue(password_verify('длинный-пароль', (string) $row['password_hash']));
        self::assertFalse(roleGrantsManage($row));
        self::assertSame([], editorialRights($row));
    }

    public function testПлохиеПоляОтклоняютсяБезСоздания(): void
    {
        $base = ['name' => 'Иван', 'email' => 'ivan@example.test', 'password' => 'пароль123', 'password_again' => 'пароль123'];

        self::assertFalse(registrationCreate(array_merge($base, ['email' => 'не-почта']))['ok']);
        self::assertFalse(registrationCreate(array_merge($base, ['password' => 'корот', 'password_again' => 'корот']))['ok']);
        self::assertFalse(registrationCreate(array_merge($base, ['password_again' => 'другой-пароль']))['ok']);

        self::assertTrue(registrationCreate($base)['ok']);
        $duplicate = registrationCreate($base);
        self::assertFalse($duplicate['ok']);
        self::assertStringContainsString('уже зарегистрирован', $duplicate['error']);
        self::assertSame(1, (int) value('SELECT COUNT(*) FROM ' . t('user')));
    }
}
