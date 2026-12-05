<?php

declare(strict_types=1);

namespace Cms\Tests\http;

use Cms\Tests\TestDb;
use PHPUnit\Framework\TestCase;

/**
 * Переключатель языков проверяется настоящими запросами: список правится в настройках,
 * элемент полосы включается на /admin/menu, а выбор ?lang= меняет служебные подписи.
 */
final class LocalizationTest extends TestCase
{
    private const EDITOR_EMAIL = 'redaktor@school.dev';
    private const EDITOR_PASSWORD = 'верный-пароль';

    public static function setUpBeforeClass(): void
    {
        TestDb::reset();
        TestDb::clearTable('user');
        TestDb::seedUser(self::EDITOR_EMAIL, self::EDITOR_PASSWORD, 'editor');

        Kernel::start();
    }

    public static function tearDownAfterClass(): void
    {
        Kernel::stop();
    }

    protected function setUp(): void
    {
        Kernel::freshCookies();
        deleteOption('site_languages');
        deleteOption('header_elements');
        deleteOption('site_links');
        optionsReset();
    }

    protected function tearDown(): void
    {
        deleteOption('site_languages');
        deleteOption('header_elements');
        deleteOption('site_links');
        optionsReset();
    }

    private function login(): void
    {
        $page = Kernel::get('/login');

        Kernel::post('/login', [
            '_token' => Kernel::tokenFrom($page['body']),
            'email' => self::EDITOR_EMAIL,
            'password' => self::EDITOR_PASSWORD,
        ]);
    }

    public function testСписокЯзыковПравитсяВНастройкахИНормализуется(): void
    {
        $this->login();
        $screen = Kernel::get('/admin/settings');

        self::assertStringContainsString('name="site_languages"', $screen['body']);
        self::assertStringContainsString('Список языков', $screen['body']);

        $saved = Kernel::post('/admin/settings', [
            '_token' => Kernel::tokenFrom($screen['body']),
            'site_languages' => "fr | Français\nru | Русский\nen | English\njavascript | Вред",
        ]);

        self::assertSame(302, $saved['status']);
        self::assertStringContainsString('notice=settings_saved', $saved['headers']['location']);
        self::assertSame("fr | Français\nru | Русский\nen | English", getOption('site_languages', ''));
    }

    public function testПереключательВПолосеМеняетЯзыкПодписей(): void
    {
        $this->login();
        $screen = Kernel::get('/admin/menu?tab=header');
        $saved = Kernel::post('/admin/menu', [
            '_token' => Kernel::tokenFrom($screen['body']),
            'op' => 'save-bar',
            'slot' => 'header',
            'element[languages]' => '1',
        ]);

        self::assertSame(302, $saved['status']);
        self::assertSame(['languages', 'account'], siteBarElements('header'));

        Kernel::freshCookies();
        $public = Kernel::get('/');
        self::assertStringContainsString('aria-label="Язык"', $public['body']);
        self::assertStringContainsString('?lang=en', $public['body']);

        $english = Kernel::get('/?lang=en');
        self::assertStringContainsString('<html lang="en">', $english['body']);
        self::assertStringContainsString('Skip to content', $english['body']);
        self::assertStringContainsString('Sign in', $english['body']);
        self::assertStringContainsString('cms_lang=en', (string) ($english['headers']['set-cookie'] ?? ''));
    }
}
