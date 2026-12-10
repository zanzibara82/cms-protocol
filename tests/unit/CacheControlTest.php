<?php

declare(strict_types=1);

namespace Cms\Tests\unit;

use PHPUnit\Framework\TestCase;

/**
 * Общий сброс кеша: пути шаблонов, перекрытия, возможности темы и опции.
 */
final class CacheControlTest extends TestCase
{
    protected function tearDown(): void
    {
        deleteOption('template_cache_version');
        optionsReset();
    }

    public function testСбросВозвращаетСписокИУвеличиваетВерсиюПутей(): void
    {
        $before = templatePathCacheVersion();

        $cleared = cmsCacheReset();

        self::assertContains('Пути шаблонов', $cleared);
        self::assertContains('Настройки сайта', $cleared);
        self::assertSame($before + 1, templatePathCacheVersion());
    }
}
