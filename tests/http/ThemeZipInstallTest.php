<?php

declare(strict_types=1);

namespace Cms\Tests\http;

use Cms\Tests\TestDb;
use PHPUnit\Framework\TestCase;

/**
 * Установка темы из ZIP через живую форму: файл приходит настоящим multipart-запросом, поэтому
 * проверяется и путь загрузки, и запись в каталог тем. После теста тема удаляется.
 */
final class ThemeZipInstallTest extends TestCase
{
    private const ADMIN_EMAIL = 'admin@school.dev';
    private const ADMIN_PASSWORD = 'админ-пароль';
    private const SLUG = 'test-zip-install';

    public static function setUpBeforeClass(): void
    {
        TestDb::reset();
        TestDb::clearTable('user');
        TestDb::seedUser(self::ADMIN_EMAIL, self::ADMIN_PASSWORD, 'admin');

        Kernel::start();
    }

    public static function tearDownAfterClass(): void
    {
        Kernel::stop();
    }

    protected function setUp(): void
    {
        Kernel::freshCookies();
        $this->removeTheme();
    }

    protected function tearDown(): void
    {
        $this->removeTheme();
    }

    private function login(): void
    {
        $page = Kernel::get('/login');

        Kernel::post('/login', [
            '_token' => Kernel::tokenFrom($page['body']),
            'email' => self::ADMIN_EMAIL,
            'password' => self::ADMIN_PASSWORD,
        ]);
    }

    public function testАрхивУстанавливаетсяИПоявляетсяВРеестре(): void
    {
        $this->login();
        $token = Kernel::tokenFrom(Kernel::get('/admin/themes')['body']);
        $zip = $this->zip([
            self::SLUG . '/theme.json' => (string) json_encode([
                'slug' => self::SLUG,
                'name' => 'Тест ZIP',
                'version' => '1.0.0',
            ], JSON_THROW_ON_ERROR),
            self::SLUG . '/layout.php' => "<?php\n",
        ]);

        try {
            $saved = Kernel::postFile('/admin/themes', [
                '_token' => $token,
                'op' => 'install-zip',
            ], 'theme_zip', 'theme.zip', (string) file_get_contents($zip));
        } finally {
            @unlink($zip);
        }

        self::assertSame(302, $saved['status']);
        self::assertStringContainsString('notice=theme_installed', $saved['headers']['location']);
        self::assertDirectoryExists(dirname(__DIR__, 2) . '/themes/' . self::SLUG);

        $screen = Kernel::get('/admin/themes');
        self::assertStringContainsString('Тест ZIP', $screen['body']);
    }

    public function testВредоносныйАрхивОтклоняется(): void
    {
        $this->login();
        $token = Kernel::tokenFrom(Kernel::get('/admin/themes')['body']);
        $zip = $this->zip([
            self::SLUG . '/theme.json' => (string) json_encode([
                'slug' => self::SLUG,
                'name' => 'Тест ZIP',
                'version' => '1.0.0',
            ], JSON_THROW_ON_ERROR),
            self::SLUG . '/layout.php' => "<?php\n",
            self::SLUG . '/../../evil.php' => "<?php\n",
        ]);

        try {
            $saved = Kernel::postFile('/admin/themes', [
                '_token' => $token,
                'op' => 'install-zip',
            ], 'theme_zip', 'theme.zip', (string) file_get_contents($zip));
        } finally {
            @unlink($zip);
        }

        self::assertSame(302, $saved['status']);
        self::assertStringNotContainsString('notice=theme_installed', $saved['headers']['location']);
        self::assertDirectoryDoesNotExist(dirname(__DIR__, 2) . '/themes/' . self::SLUG);
        self::assertDirectoryDoesNotExist(dirname(__DIR__, 2) . '/evil.php');
    }

    /** @param array<string, string> $files */
    private function zip(array $files): string
    {
        $path = (string) tempnam(sys_get_temp_dir(), 'cmszip');
        $zip = new \ZipArchive();
        self::assertTrue($zip->open($path, \ZipArchive::OVERWRITE) === true);

        foreach ($files as $name => $content) {
            self::assertTrue($zip->addFromString($name, $content));
        }
        $zip->close();

        return $path;
    }

    private function removeTheme(): void
    {
        $root = dirname(__DIR__, 2) . '/themes/' . self::SLUG;
        if (!is_dir($root)) {
            return;
        }

        themeZipRemoveDir($root);
    }
}
