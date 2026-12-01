<?php

declare(strict_types=1);

namespace Cms\Tests\http;

use Cms\Tests\TestDb;
use PHPUnit\Framework\TestCase;

/**
 * Полная интеграция темы с приложением: манифест объявляет `news/feed`, и файл темы встаёт
 * перед шаблоном приложения. Без активной темы приоритет остаётся за приложением.
 */
final class ThemeAppTemplateOverrideTest extends TestCase
{
    public static function setUpBeforeClass(): void
    {
        TestDb::reset();
        installApp('news');

        Kernel::start();
    }

    public static function tearDownAfterClass(): void
    {
        Kernel::stop();
    }

    protected function setUp(): void
    {
        deleteOption('active_theme');
        optionsReset();
    }

    protected function tearDown(): void
    {
        deleteOption('active_theme');
        optionsReset();
    }

    public function testОбъявленныйШаблонПриложенияПерекрываетсяТемой(): void
    {
        setOption('active_theme', 'school');
        optionsReset();

        $response = Kernel::get('/news');

        self::assertSame(200, $response['status']);
        self::assertStringContainsString('data-theme-template="news/feed"', $response['body']);
        self::assertStringContainsString('Лента оформлена темой «Школа»', $response['body']);
        // Исходный шаблон приложения всё равно печатает ленту — тема добавила обвязку, не логику.
        self::assertStringContainsString('Новости', $response['body']);
    }

    public function testБезАктивнойТемыШаблонПриложенияОстаётсяПервым(): void
    {
        $response = Kernel::get('/news');

        self::assertSame(200, $response['status']);
        self::assertStringNotContainsString('data-theme-template=', $response['body']);
    }
}
