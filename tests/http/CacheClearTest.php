<?php

declare(strict_types=1);

namespace Cms\Tests\http;

use Cms\Tests\TestDb;
use PHPUnit\Framework\TestCase;

/**
 * Общая кнопка сброса кеша: доступна администратору на экранах настроек и тем.
 */
final class CacheClearTest extends TestCase
{
    private const ADMIN_EMAIL = 'cache-admin@school.dev';
    private const ADMIN_PASSWORD = 'верный-пароль';
    private const EDITOR_EMAIL = 'cache-editor@school.dev';

    public static function setUpBeforeClass(): void
    {
        TestDb::reset();
        TestDb::clearTable('user');
        TestDb::seedUser(self::ADMIN_EMAIL, self::ADMIN_PASSWORD, 'admin');
        TestDb::seedUser(self::EDITOR_EMAIL, self::ADMIN_PASSWORD, 'editor');

        Kernel::start();
    }

    public static function tearDownAfterClass(): void
    {
        Kernel::stop();
    }

    protected function setUp(): void
    {
        Kernel::freshCookies();
        deleteOption('template_cache_version');
        optionsReset();
    }

    private function login(string $email): void
    {
        $page = Kernel::get('/login');
        Kernel::post('/login', [
            '_token' => Kernel::tokenFrom($page['body']),
            'email' => $email,
            'password' => self::ADMIN_PASSWORD,
        ]);
    }

    public function testАдминистраторСбрасываетКешСОбоихЭкранов(): void
    {
        $this->login(self::ADMIN_EMAIL);

        $settings = Kernel::get('/admin/settings');
        self::assertStringContainsString('action="/admin/cache/clear"', $settings['body']);
        self::assertStringContainsString('value="/admin/settings"', $settings['body']);

        $themes = Kernel::get('/admin/themes');
        self::assertStringContainsString('value="/admin/themes"', $themes['body']);

        $cleared = Kernel::post('/admin/cache/clear', [
            '_token' => Kernel::tokenFrom($settings['body']),
            'back' => '/admin/settings',
        ]);
        self::assertSame(302, $cleared['status']);
        self::assertStringContainsString('notice=cache_cleared', (string) ($cleared['headers']['location'] ?? ''));
        self::assertStringContainsString('/admin/settings', (string) ($cleared['headers']['location'] ?? ''));

        optionsReset();
        self::assertGreaterThanOrEqual(1, (int) getOption('template_cache_version', '0'));
    }

    public function testЧужойАдресВозвратаНеПринимаетсяАРедакторОтклоняется(): void
    {
        $this->login(self::ADMIN_EMAIL);
        $screen = Kernel::get('/admin/settings');

        $foreign = Kernel::post('/admin/cache/clear', [
            '_token' => Kernel::tokenFrom($screen['body']),
            'back' => 'https://evil.test',
        ]);
        self::assertSame(302, $foreign['status']);
        self::assertStringContainsString('/admin/settings', (string) ($foreign['headers']['location'] ?? ''));
        self::assertStringNotContainsString('evil.test', (string) ($foreign['headers']['location'] ?? ''));

        Kernel::freshCookies();
        $this->login(self::EDITOR_EMAIL);
        $denied = Kernel::post('/admin/cache/clear', [
            '_token' => Kernel::tokenFrom(Kernel::get('/admin/settings')['body']),
            'back' => '/admin/settings',
        ]);
        self::assertSame(403, $denied['status']);
    }
}
