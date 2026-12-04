<?php

declare(strict_types=1);

namespace Cms\Tests\http;

use Cms\Tests\TestDb;
use PHPUnit\Framework\TestCase;

/**
 * Чекбокс «Липкое меню» на экране «Меню» меняет обвязку публичной шапки.
 */
final class MenuStickyTest extends TestCase
{
    private const ADMIN_EMAIL = 'admin@school.dev';
    private const ADMIN_PASSWORD = 'админ-пароль';

    public static function setUpBeforeClass(): void
    {
        TestDb::reset();
        TestDb::clearTable('user');
        TestDb::seedUser(self::ADMIN_EMAIL, self::ADMIN_PASSWORD, 'admin');

        Kernel::start();
    }

    public static function tearDownAfterClass(): void
    {
        Kernel::stop();
    }

    protected function setUp(): void
    {
        Kernel::freshCookies();
        deleteOption('menu_sticky');
        optionsReset();
    }

    protected function tearDown(): void
    {
        deleteOption('menu_sticky');
        optionsReset();
    }

    private function login(): void
    {
        $login = Kernel::get('/login');
        Kernel::post('/login', [
            '_token' => Kernel::tokenFrom($login['body']),
            'email' => self::ADMIN_EMAIL,
            'password' => self::ADMIN_PASSWORD,
        ]);
    }

    public function testЧекбоксЕстьИВключаетЛипкуюШапку(): void
    {
        $this->login();
        $screen = Kernel::get('/admin/menu?tab=header');

        self::assertSame(200, $screen['status']);
        self::assertStringContainsString('name="sticky"', $screen['body']);
        self::assertStringContainsString('Липкое меню', $screen['body']);

        $saved = Kernel::post('/admin/menu', [
            '_token' => Kernel::tokenFrom($screen['body']),
            'op' => 'save-sticky',
            'sticky' => '1',
            'tab' => 'header',
        ]);

        self::assertSame(302, $saved['status']);
        self::assertStringContainsString('notice=menu_saved', $saved['headers']['location']);
        self::assertSame('1', getOption('menu_sticky'));

        $public = Kernel::get('/');
        self::assertStringContainsString('sticky top-0 z-30', $public['body']);
    }

    public function testСнятиеЧекбоксаВозвращаетОбычнуюШапку(): void
    {
        $this->login();
        setOption('menu_sticky', '1');
        optionsReset();

        $screen = Kernel::get('/admin/menu?tab=header');
        Kernel::post('/admin/menu', [
            '_token' => Kernel::tokenFrom($screen['body']),
            'op' => 'save-sticky',
            'tab' => 'header',
        ]);

        self::assertSame('', getOption('menu_sticky'));

        $public = Kernel::get('/');
        self::assertStringNotContainsString('sticky top-0 z-30', $public['body']);
    }
}
