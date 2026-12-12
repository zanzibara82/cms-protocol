<?php

declare(strict_types=1);

namespace Cms\Tests\db;

use Cms\Tests\TestDb;
use PHPUnit\Framework\TestCase;

final class FaviconTest extends TestCase
{
    public static function setUpBeforeClass(): void
    {
        TestDb::reset();
    }

    protected function setUp(): void
    {
        deleteOption('favicon');
    }

    protected function tearDown(): void
    {
        deleteOption('favicon');
    }

    public function testПустойФавиконИспользуетВстроеннуюКартинку(): void
    {
        self::assertSame(SITE_FAVICON_DEFAULT, siteFaviconHref());
    }

    public function testСвойПутьПечатаетсяТолькоЛокальный(): void
    {
        setOption('favicon', '/uploads/images/favicon.png');
        self::assertSame('/uploads/images/favicon.png', siteFaviconHref());

        setOption('favicon', '//example.test/favicon.png');
        self::assertSame(SITE_FAVICON_DEFAULT, siteFaviconHref(), 'внешний адрес значком не становится');

        setOption('favicon', 'https://example.test/favicon.png');
        self::assertSame(SITE_FAVICON_DEFAULT, siteFaviconHref());
    }
}
