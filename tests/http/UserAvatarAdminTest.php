<?php

declare(strict_types=1);

namespace Cms\Tests\http;

use Cms\Tests\TestDb;
use CURLFile;
use PHPUnit\Framework\TestCase;

final class UserAvatarAdminTest extends TestCase
{
    private const EMAIL = 'avatar@school.dev';
    private const PASSWORD = 'верный-пароль';

    public static function setUpBeforeClass(): void
    {
        TestDb::reset();
        TestDb::clearTable('user');
        TestDb::seedUser(self::EMAIL, self::PASSWORD, 'admin');

        Kernel::start();
    }

    public static function tearDownAfterClass(): void
    {
        Kernel::stop();
    }

    protected function setUp(): void
    {
        Kernel::freshCookies();
        run('UPDATE ' . t('user') . " SET avatar = '' WHERE email = ?", [self::EMAIL]);
    }

    private function login(): void
    {
        $login = Kernel::get('/login');
        Kernel::post('/login', [
            '_token' => Kernel::tokenFrom($login['body']),
            'email' => self::EMAIL,
            'password' => self::PASSWORD,
        ]);
    }

    public function testВШапкеПоказываетсяЗначокЧеловекаБезАватара(): void
    {
        $this->login();
        $home = Kernel::get('/');

        self::assertSame(200, $home['status']);
        self::assertStringContainsString('rounded-full', $home['body']);
        self::assertStringContainsString('<circle cx="12" cy="9" r="3.5"', $home['body']);
        self::assertStringContainsString('aria-label="Админка"', $home['body']);
    }

    public function testЗагруженныйАватарПоказываетсяВШапке(): void
    {
        $source = dirname(__DIR__, 2) . '/public/assets/img/brand/og-default.png';
        self::assertFileExists($source);

        $this->login();
        $home = Kernel::get('/');
        self::assertStringContainsString('aria-label="Админка"', $home['body'], 'вошедший видит иконку профиля в шапке');
        self::assertStringNotContainsString('name="avatar_file"', $home['body'], 'в публичной шапке нет формы загрузки');

        $screen = Kernel::get('/admin/profile');
        self::assertSame(200, $screen['status']);
        self::assertStringContainsString('aria-label="Изменить профиль"', $screen['body'], 'иконка ведёт в настройки пользователя');
        self::assertStringContainsString('name="avatar_file"', $screen['body'], 'форма загрузки на отдельном экране');
        self::assertStringContainsString('Профиль пользователя', $screen['body']);

        try {
            $saved = Kernel::post('/admin/profile', [
                '_token' => Kernel::tokenFrom($screen['body']),
                'op' => 'save-avatar',
                'avatar' => '',
                'avatar_file' => new CURLFile($source, 'image/png', 'avatar.png'),
            ]);
            self::assertSame(302, $saved['status']);
            self::assertStringContainsString('notice=settings_saved', (string) ($saved['headers']['location'] ?? ''));

            $row = one('SELECT avatar FROM ' . t('user') . ' WHERE email = ? LIMIT 1', [self::EMAIL]);
            self::assertNotNull($row);
            $avatar = (string) $row['avatar'];
            self::assertMatchesRegularExpression('#^/uploads/images/[0-9a-hjkmnp-tv-z]{26}\.png$#', $avatar);

            $home = Kernel::get('/');
            self::assertStringContainsString('src="' . $avatar . '"', $home['body'], 'аватар в шапке');
            self::assertStringContainsString('rounded-full', $home['body']);
        } finally {
            $row = one('SELECT avatar FROM ' . t('user') . ' WHERE email = ? LIMIT 1', [self::EMAIL]);
            if (is_array($row) && (string) $row['avatar'] !== '') {
                pageImageDelete((string) $row['avatar']);
            }
            run('UPDATE ' . t('user') . " SET avatar = '' WHERE email = ?", [self::EMAIL]);
        }
    }
}
