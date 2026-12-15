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

    public function testПрофильПоказываетИСохраняетФИОИПочту(): void
    {
        $this->login();
        $before = one('SELECT name, email FROM ' . t('user') . ' WHERE email = ? LIMIT 1', [self::EMAIL]);
        self::assertIsArray($before);

        $screen = Kernel::get('/admin/profile');

        self::assertSame(200, $screen['status']);
        self::assertStringContainsString('name="name"', $screen['body'], 'ФИО редактируется');
        self::assertStringContainsString('name="email"', $screen['body'], 'почта редактируется');
        self::assertStringContainsString('name="current_password"', $screen['body'], 'есть смена пароля');
        self::assertStringContainsString('name="password_again"', $screen['body']);
        self::assertStringContainsString('name="op" value="avatar"', $screen['body']);
        self::assertStringContainsString('h-12 w-12', $screen['body'], 'превью аватара уменьшено');
        self::assertStringContainsString('flex items-start gap-3', $screen['body'], 'поле загрузки стоит справа от превью');

        try {
            $saved = Kernel::post('/admin/profile', [
                '_token' => Kernel::tokenFrom($screen['body']),
                'op' => 'save',
                'name' => 'Новое Имя',
                'email' => 'avatar-new@school.dev',
            ]);

            self::assertSame(302, $saved['status']);
            self::assertStringContainsString('notice=profile_saved', (string) ($saved['headers']['location'] ?? ''));
            $row = one('SELECT name, email FROM ' . t('user') . ' WHERE email = ? LIMIT 1', ['avatar-new@school.dev']);
            self::assertIsArray($row);
            self::assertSame('Новое Имя', (string) $row['name']);
            self::assertSame('avatar-new@school.dev', (string) $row['email']);
        } finally {
            run(
                'UPDATE ' . t('user') . ' SET name = ?, email = ? WHERE email = ?',
                [(string) $before['name'], (string) $before['email'], 'avatar-new@school.dev']
            );
        }
    }

    public function testСменаПароляПроверяетТекущийИОбрываетСессии(): void
    {
        $this->login();
        $before = one('SELECT id, session_version, password_hash FROM ' . t('user') . ' WHERE email = ? LIMIT 1', [self::EMAIL]);
        self::assertIsArray($before);

        $screen = Kernel::get('/admin/profile');
        $token = Kernel::tokenFrom($screen['body']);
        $newPassword = 'новый-пароль-2026';

        $wrong = Kernel::post('/admin/profile', [
            '_token' => $token,
            'op' => 'password',
            'current_password' => 'не тот пароль',
            'password' => $newPassword,
            'password_again' => $newPassword,
        ]);

        self::assertSame(302, $wrong['status']);
        $row = one('SELECT password_hash FROM ' . t('user') . ' WHERE id = ? LIMIT 1', [$before['id']]);
        self::assertSame((string) $before['password_hash'], (string) $row['password_hash'], 'при неверном текущем пароле хеш не меняется');

        $changed = Kernel::post('/admin/profile', [
            '_token' => $token,
            'op' => 'password',
            'current_password' => self::PASSWORD,
            'password' => $newPassword,
            'password_again' => $newPassword,
        ]);

        self::assertSame(302, $changed['status']);
        self::assertStringContainsString('/login?notice=password-reset-done', (string) ($changed['headers']['location'] ?? ''));

        $row = one('SELECT password_hash, session_version FROM ' . t('user') . ' WHERE id = ? LIMIT 1', [$before['id']]);
        self::assertSame((int) $before['session_version'] + 1, (int) $row['session_version'], 'все сессии оборваны');
        self::assertTrue(verifyPassword($newPassword, (string) $row['password_hash']));

        Kernel::freshCookies();
        self::assertSame(302, Kernel::get('/admin/profile')['status'], 'старая сессия больше не подходит');

        $login = Kernel::get('/login');
        Kernel::post('/login', [
            '_token' => Kernel::tokenFrom($login['body']),
            'email' => self::EMAIL,
            'password' => $newPassword,
        ]);
        self::assertSame(200, Kernel::get('/admin/profile')['status'], 'вход с новым паролем работает');

        run('UPDATE ' . t('user') . ' SET password_hash = ? WHERE id = ?', [(string) $before['password_hash'], $before['id']]);
    }
}
