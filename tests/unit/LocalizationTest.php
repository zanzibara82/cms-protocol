<?php

declare(strict_types=1);

namespace Cms\Tests\unit;

use PHPUnit\Framework\TestCase;

/**
 * Языковой список и словарь служебных подписей: чужой код не становится языком сайта,
 * а неизвестный ключ оставляет русский текст.
 */
final class LocalizationTest extends TestCase
{
    /** @var array<string, mixed> */
    private array $get = [];
    /** @var array<string, mixed> */
    private array $cookie = [];
    private string $uri = '/';

    protected function setUp(): void
    {
        $this->get = $_GET;
        $this->cookie = $_COOKIE;
        $this->uri = (string) ($_SERVER['REQUEST_URI'] ?? '/');
    }

    protected function tearDown(): void
    {
        $_GET = $this->get;
        $_COOKIE = $this->cookie;
        $_SERVER['REQUEST_URI'] = $this->uri;
        deleteOption('site_languages');
        optionsReset();
    }

    public function testСписокЯзыковОтбрасываетЧужиеКодыИПовторы(): void
    {
        $rows = localizationParse(
            "ru | Русский\njavascript:alert | Вред\nen | English\nru | Повтор\nde | Deutsch\n"
        );

        self::assertSame([
            ['code' => 'ru', 'label' => 'Русский'],
            ['code' => 'en', 'label' => 'English'],
            ['code' => 'de', 'label' => 'Deutsch'],
        ], $rows);
    }

    public function testПустойСписокВозвращаетЯзыкиПоУмолчанию(): void
    {
        self::assertSame(LOCALIZATION_DEFAULT_LINES, localizationNormalize("всё | не годится\n"));
        self::assertSame(['ru', 'en'], localizationCodes());
    }

    public function testПодписьБерётсяИзСловаряАНеизвестныйКлючОстаётсяРусским(): void
    {
        self::assertSame('Вход', loc('login', 'Вход'));

        $_GET['lang'] = 'en';
        self::assertSame('Sign in', loc('login', 'Вход'));
        self::assertSame('Своя подпись', loc('unknown_key', 'Своя подпись'));

        $_GET['lang'] = 'zz';
        self::assertSame('Вход', loc('login', 'Вход'), 'чужой код не ломает язык');
    }

    public function testСсылкиПереключателяНесутТекущийПутьИЗапрос(): void
    {
        $_SERVER['REQUEST_URI'] = '/news?q=школа';
        $_GET = ['q' => 'школа'];
        $_GET['lang'] = 'ru';

        $links = localizationSwitchLinks();
        self::assertCount(2, $links);
        self::assertTrue($links[0]['current']);
        self::assertFalse($links[1]['current']);
        self::assertStringContainsString('/news?', $links[1]['href']);
        self::assertStringContainsString('lang=en', $links[1]['href']);
        self::assertStringNotContainsString('lang=ru', $links[1]['href']);
    }
}
