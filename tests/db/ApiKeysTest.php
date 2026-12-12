<?php

declare(strict_types=1);

namespace Cms\Tests\db;

use Cms\Tests\TestDb;
use PHPUnit\Framework\TestCase;

final class ApiKeysTest extends TestCase
{
    public static function setUpBeforeClass(): void
    {
        TestDb::reset();
    }

    protected function setUp(): void
    {
        run('DELETE FROM ' . t('api_key'));
    }

    public function testКлючСоздаётсяПоказываетсяОдинРазИОтзывается(): void
    {
        $created = apiKeyCreate('Кабинет интеграций');
        self::assertTrue($created['ok'], $created['error']);
        self::assertMatchesRegularExpression('/^cmsapi_[0-9a-f]{40}$/', $created['key']);
        self::assertNotSame($created['key'], apiKeyHash($created['key']));

        $listed = apiKeysList();
        self::assertCount(1, $listed);
        self::assertSame('Кабинет интеграций', $listed[0]['label']);
        self::assertStringContainsString('cmsapi_', $listed[0]['prefix']);
        self::assertStringNotContainsString($created['key'], (string) json_encode($listed));

        $auth = apiKeyAuthenticate('Bearer ' . $created['key']);
        self::assertNotNull($auth);
        self::assertSame($created['id'], $auth['id']);

        self::assertNull(apiKeyAuthenticate('Bearer ' . $created['key'] . 'x'));
        self::assertNull(apiKeyAuthenticate('Basic ' . $created['key']));
        self::assertNull(apiKeyAuthenticate('Bearer ' . str_repeat('a', 40)));

        self::assertTrue(apiKeyRevoke($created['id'])['ok']);
        self::assertNull(apiKeyAuthenticate('Bearer ' . $created['key']), 'отозванный ключ больше не работает');
        self::assertFalse(apiKeyRevoke($created['id'])['ok']);
        self::assertFalse(apiKeyRevoke('net-takogo')['ok']);
    }

    public function testМеткаОбязательнаИЧислоКлючейОграничено(): void
    {
        self::assertFalse(apiKeyCreate('   ')['ok']);

        for ($index = 0; $index < API_KEY_MAX; $index++) {
            self::assertTrue(apiKeyCreate('Ключ ' . $index)['ok']);
        }
        $extra = apiKeyCreate('Лишний');
        self::assertFalse($extra['ok']);
        self::assertCount(API_KEY_MAX, apiKeysList());
    }

    public function testФормаКлючаОтбрасываетЧужиеПрефиксы(): void
    {
        self::assertSame('cmsapi_' . str_repeat('b', 40), apiKeyShape('cmsapi_' . str_repeat('b', 40)));
        self::assertNull(apiKeyShape('seoa_' . str_repeat('b', 40)));
        self::assertNull(apiKeyShape('cmsapi_' . str_repeat('B', 40)));
        self::assertNull(apiKeyShape('cmsapi_' . str_repeat('b', 39)));
    }
}
