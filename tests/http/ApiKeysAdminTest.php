<?php

declare(strict_types=1);

namespace Cms\Tests\http;

use Cms\Tests\TestDb;
use PHPUnit\Framework\TestCase;

final class ApiKeysAdminTest extends TestCase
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
        run('DELETE FROM ' . t('api_key'));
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

    private function loginAdmin(): void
    {
        $this->login('admin@school.dev', 'админ-пароль');
    }

    public function testГостьИРедакторНеВидяТКлючи(): void
    {
        $guest = Kernel::get('/admin/api-keys');
        self::assertSame(302, $guest['status']);
        self::assertStringContainsString('/login', (string) ($guest['headers']['location'] ?? ''));

        $this->login('redaktor@school.dev', 'редактор-пароль');
        self::assertSame(403, Kernel::get('/admin/api-keys')['status']);
    }

    public function testАдминСоздаётКлючИСекретПоказываетсяОдинРаз(): void
    {
        $this->loginAdmin();
        $screen = Kernel::get('/admin/api-keys');
        self::assertSame(200, $screen['status']);
        self::assertStringContainsString('Ключи доступа к API', $screen['body']);
        self::assertStringContainsString('name="op" value="key_create"', $screen['body']);

        $created = Kernel::post('/admin/api-keys', [
            '_token' => Kernel::tokenFrom($screen['body']),
            'op' => 'key_create',
            'label' => 'Кабинет интеграций',
        ]);
        self::assertSame(302, $created['status']);
        self::assertStringContainsString('notice=api_key_created', (string) ($created['headers']['location'] ?? ''));

        $first = Kernel::get('/admin/api-keys');
        self::assertMatchesRegularExpression('/cmsapi_[0-9a-f]{40}/', $first['body']);
        self::assertStringContainsString('Кабинет интеграций', $first['body']);

        $second = Kernel::get('/admin/api-keys');
        self::assertStringNotContainsString('cmsapi_[0-9a-f]{40}', $second['body'], 'полный ключ показан один раз');
    }

    public function testОтзывКлючаТребуетТокенИПоказываетСостояние(): void
    {
        $this->loginAdmin();
        $created = apiKeyCreate('Ключ для отзыва');
        self::assertTrue($created['ok'], $created['error']);

        $noToken = Kernel::post('/admin/api-keys', ['op' => 'key_revoke', 'id' => $created['id']]);
        self::assertSame(403, $noToken['status']);

        $screen = Kernel::get('/admin/api-keys');
        $revoked = Kernel::post('/admin/api-keys', [
            '_token' => Kernel::tokenFrom($screen['body']),
            'op' => 'key_revoke',
            'id' => $created['id'],
        ]);
        self::assertSame(302, $revoked['status']);
        self::assertStringContainsString('notice=api_key_revoked', (string) ($revoked['headers']['location'] ?? ''));

        $list = Kernel::get('/admin/api-keys');
        self::assertStringContainsString('Отозван', $list['body']);
        self::assertNull(apiKeyAuthenticate('Bearer ' . $created['key']));
    }
}
