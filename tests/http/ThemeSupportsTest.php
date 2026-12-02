<?php

declare(strict_types=1);

namespace Cms\Tests\http;

use Cms\Tests\TestDb;
use PHPUnit\Framework\TestCase;

/**
 * Контракт supports: тема объявляет возможности в манифесте, и ядро не печатает те части
 * разметки, которых тема не поддерживает. Проверяется на живой странице с сайдбаром.
 */
final class ThemeSupportsTest extends TestCase
{
    private const SLUG = 'test-no-sidebar';

    public static function setUpBeforeClass(): void
    {
        TestDb::reset();

        Kernel::start();
    }

    public static function tearDownAfterClass(): void
    {
        Kernel::stop();
    }

    protected function setUp(): void
    {
        foreach (['trash', 'page_old_slug', 'page_section', 'page'] as $table) {
            run('DELETE FROM ' . t($table));
        }
        $this->createTheme();
    }

    protected function tearDown(): void
    {
        deleteOption('active_theme');
        optionsReset();
        themeZipRemoveDir(dirname(__DIR__, 2) . '/themes/' . self::SLUG);
    }

    public function testТемаБезSupportsНеПечатаетСайдбар(): void
    {
        setOption('active_theme', self::SLUG);
        optionsReset();
        $this->page();

        self::assertFalse(themeSupports('sidebar'));

        $response = Kernel::get('/stranitsa-s-supports');

        self::assertSame(200, $response['status']);
        self::assertStringNotContainsString('<aside', $response['body'], 'тема без supports не печатает панель');
    }

    public function testВстроеннаяТемаПоддерживаетСайдбар(): void
    {
        deleteOption('active_theme');
        optionsReset();
        $this->page();

        self::assertTrue(themeSupports('sidebar'));

        $response = Kernel::get('/stranitsa-s-supports');

        self::assertSame(200, $response['status']);
        self::assertStringContainsString('<aside', $response['body'], 'встроенная тема печатает панель');
    }

    private function createTheme(): void
    {
        $root = dirname(__DIR__, 2) . '/themes/' . self::SLUG;
        if (!is_dir($root)) {
            mkdir($root, 0777, true);
        }
        file_put_contents($root . '/theme.json', (string) json_encode([
            'slug' => self::SLUG,
            'name' => 'Без сайдбара',
            'version' => '1.0.0',
            'supports' => [],
        ], JSON_THROW_ON_ERROR));
        file_put_contents($root . '/layout.php', "<?php\n\nif (themeSupports('sidebar')) {\n    echo '<aside data-sidebar=\"yes\">Панель</aside>';\n}\necho \$content;\n");
    }

    private function page(): void
    {
        $created = createPage([
            'title' => 'Страница с supports',
            'slug' => 'stranitsa-s-supports',
            'description' => '',
            'status' => PAGES_STATUS_PUBLISHED,
            'noindex' => '1',
            'layout' => 'sidebar-left',
        ]);

        self::assertTrue($created['ok'], $created['error']);
    }
}
