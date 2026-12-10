<?php

declare(strict_types=1);

namespace Cms\Tests\http;

use Cms\Tests\TestDb;
use PHPUnit\Framework\TestCase;

/**
 * Экран безопасности: только администратор видит настройки, бан по трём неудачам
 * и журнал; разблокировка убирает адрес из списка.
 */
final class SecurityAdminTest extends TestCase
{
    private const ADMIN_EMAIL = 'admin@school.dev';
    private const ADMIN_PASSWORD = 'админ-пароль';
    private const EDITOR_EMAIL = 'redaktor@school.dev';
    private const EDITOR_PASSWORD = 'верный-пароль';

    public static function setUpBeforeClass(): void
    {
        TestDb::reset();
        TestDb::clearTable('user');
        TestDb::seedUser(self::ADMIN_EMAIL, self::ADMIN_PASSWORD, 'admin');
        TestDb::seedUser(self::EDITOR_EMAIL, self::EDITOR_PASSWORD, 'editor');

        Kernel::start();
    }

    public static function tearDownAfterClass(): void
    {
        Kernel::stop();
    }

    protected function setUp(): void
    {
        Kernel::freshCookies();
        $this->reset();
    }

    protected function tearDown(): void
    {
        $this->reset();
    }

    private function reset(): void
    {
        run('DELETE FROM ' . t('login_attempt'));
        foreach (['security_enabled', 'security_attempts', 'security_window'] as $key) {
            deleteOption($key);
        }
        optionsReset();
    }

    private function login(string $email, string $password): void
    {
        $page = Kernel::get('/login');

        Kernel::post('/login', [
            '_token' => Kernel::tokenFrom($page['body']),
            'email' => $email,
            'password' => $password,
        ]);
    }

    public function testЭкранДоступенТолькоАдминистратору(): void
    {
        $guest = Kernel::get('/admin/security', ['follow' => false]);
        self::assertSame(302, $guest['status']);

        $this->login(self::EDITOR_EMAIL, self::EDITOR_PASSWORD);
        self::assertSame(403, Kernel::get('/admin/security')['status']);
    }

    public function testНастройкиБанаИЖурналПоказаныНаЭкране(): void
    {
        $this->login(self::ADMIN_EMAIL, self::ADMIN_PASSWORD);
        $screen = Kernel::get('/admin/security');

        self::assertSame(200, $screen['status']);
        self::assertStringContainsString('Безопасность', $screen['body']);
        self::assertStringContainsString('name="op" value="save-security"', $screen['body']);
        self::assertStringContainsString('name="attempts"', $screen['body']);
        self::assertStringContainsString('name="window"', $screen['body']);
        self::assertStringContainsString('Заблокированные адреса', $screen['body']);
        self::assertStringContainsString('Журнал событий', $screen['body']);
        self::assertStringContainsString('max-h-[32rem] overflow-auto', $screen['body']);
        self::assertStringContainsString('data-log-window', $screen['body']);
        self::assertStringContainsString('/assets/js/admin-security-log.js', $screen['body']);

        $saved = Kernel::post('/admin/security', [
            '_token' => Kernel::tokenFrom($screen['body']),
            'op' => 'save-security',
            'enabled' => '1',
            'attempts' => '3',
            'window' => '45',
        ]);
        self::assertSame(302, $saved['status']);
        self::assertStringContainsString('notice=security_saved', $saved['headers']['location']);
        optionsReset();
        self::assertSame('45', getOption('security_window'));

        $bad = Kernel::post('/admin/security', [
            '_token' => Kernel::tokenFrom(Kernel::get('/admin/security')['body']),
            'op' => 'save-security',
            'attempts' => '0',
            'window' => '45',
        ]);
        self::assertStringNotContainsString('security_saved', $bad['headers']['location']);
    }

    public function testТриНеудачиБлокируютАдресИЕгоМожноРазблокировать(): void
    {
        setOption('security_attempts', '3');
        optionsReset();

        $moment = utcStamp(nowUtc());
        foreach ([1, 2, 3] as $index) {
            insert('login_attempt', [
                'email' => self::ADMIN_EMAIL,
                'ip' => '198.51.100.4',
                'attempted_at' => $moment,
            ]);
        }

        $this->login(self::ADMIN_EMAIL, self::ADMIN_PASSWORD);
        $screen = Kernel::get('/admin/security');
        self::assertStringContainsString('198.51.100.4', $screen['body']);

        $unbanned = Kernel::post('/admin/security', [
            '_token' => Kernel::tokenFrom($screen['body']),
            'op' => 'unban-ip',
            'ip' => '198.51.100.4',
        ]);
        self::assertSame(302, $unbanned['status']);
        self::assertStringContainsString('notice=security_unbanned', $unbanned['headers']['location']);
        $after = Kernel::get('/admin/security')['body'];
        self::assertStringNotContainsString('name="ip" value="198.51.100.4"', $after, 'адрес ушёл из списка банов');
        self::assertStringContainsString('198.51.100.4', $after, 'но остался в журнале событий');
    }
}
