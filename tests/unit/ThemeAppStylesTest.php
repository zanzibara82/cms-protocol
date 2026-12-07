<?php

declare(strict_types=1);

namespace Cms\Tests\unit;

use PHPUnit\Framework\TestCase;

/**
 * Стили приложений от темы: манифест проверяет имена разделов, а ядро отдаёт CSS
 * только объявленному разделу активной темы.
 */
final class ThemeAppStylesTest extends TestCase
{
    protected function tearDown(): void
    {
        deleteOption('active_theme');
        optionsReset();
    }

    public function testМанифестПринимаетТолькоБезопасныеИменаРазделов(): void
    {
        $manifest = themeManifestParse((string) json_encode([
            'slug' => 'probe',
            'name' => 'Проба',
            'version' => '1.0.0',
            'appStyles' => ['news', '../bad', 'Commerce', 'news'],
            'supports' => ['app-styles', 'unknown-feature'],
        ]));

        self::assertSame('', $manifest['error']);
        self::assertSame(['news'], $manifest['appStyles']);
        self::assertSame(['app-styles'], $manifest['supports']);
    }

    public function testРазделыОбъявляютПоддержкуСтилейТемы(): void
    {
        self::assertContains('app-styles', appThemeSupports('news'));
        self::assertSame([], appThemeSupports('нет-такого-раздела'));
    }

    public function testСтилиОтдаютсяТолькоОбъявленномуРазделу(): void
    {
        setOption('active_theme', 'school');
        optionsReset();

        self::assertStringContainsString('data-theme-app-style="news"', themeAppStyleCss('news'));
        self::assertSame('', themeAppStyleCss('commerce'), 'тема не объявляла стили для магазина');
        self::assertSame('', themeAppStyleCss('../news'), 'путь извне не принимается');
    }
}
