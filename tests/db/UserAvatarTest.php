<?php

declare(strict_types=1);

namespace Cms\Tests\db;

use Cms\Tests\TestDb;
use PHPUnit\Framework\TestCase;

final class UserAvatarTest extends TestCase
{
    public static function setUpBeforeClass(): void
    {
        TestDb::reset();
    }

    protected function setUp(): void
    {
        TestDb::clearTable('user');
    }

    public function testПутьАватараСохраняетсяТолькоЛокальный(): void
    {
        $id = TestDb::seedUser('avatar@example.test', 'верный-пароль', 'admin');

        self::assertSame('', userAvatarHref(['avatar' => '']));
        self::assertSame('', userAvatarHref(['avatar' => 'https://example.test/a.png']));
        self::assertSame('', userAvatarHref(['avatar' => '//example.test/a.png']));
        self::assertSame('/uploads/images/a.png', userAvatarHref(['avatar' => '/uploads/images/a.png']));

        self::assertFalse(userAvatarSet($id, 'https://example.test/a.png')['ok']);
        self::assertTrue(userAvatarSet($id, '/uploads/images/a.png')['ok']);

        $row = one('SELECT avatar FROM ' . t('user') . ' WHERE id = ? LIMIT 1', [$id]);
        self::assertNotNull($row);
        self::assertSame('/uploads/images/a.png', (string) $row['avatar']);
        self::assertFalse(userAvatarSet('', '/uploads/images/b.png')['ok']);
    }
}
