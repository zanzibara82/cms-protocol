<?php

declare(strict_types=1);

namespace Cms\Tests\unit;

use PHPUnit\Framework\TestCase;

/**
 * Правила конструктора полос: состав из whitelist, обязательные элементы и ссылки.
 */
final class SiteBarsTest extends TestCase
{
    public function testСоставПолосыОтбрасываетЧужиеЭлементыИСохраняетОбязательные(): void
    {
        $saved = siteBarSave('header', ['brand', 'unknown', 'search', 'brand']);

        self::assertTrue($saved['ok'], $saved['error']);
        self::assertSame(['brand', 'search', 'account'], $saved['elements']);

        $footer = siteBarSave('footer', ['links']);
        self::assertSame(['links', 'copyright'], $footer['elements']);
    }

    protected function tearDown(): void
    {
        deleteOption('header_elements');
        deleteOption('footer_elements');
        optionsReset();
    }

    public function testСсылкиПолосыПропускаютТолькоБезопасныеАдреса(): void
    {
        $links = siteLinksParse(
            "Русский | /\nАнглийский | https://example.com/en\nПочта | mailto:hello@example.com\n"
            . "Вредный | javascript:alert(1)\nБез адреса |\n"
        );

        self::assertCount(3, $links);
        self::assertSame('Русский', $links[0]['label']);
        self::assertSame('/', $links[0]['href']);
        self::assertFalse($links[0]['blank']);
        self::assertTrue($links[1]['blank']);
    }
}
