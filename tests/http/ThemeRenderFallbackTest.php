<?php

declare(strict_types=1);

namespace Cms\Tests\http;

use Cms\Tests\TestDb;
use PHPUnit\Framework\TestCase;

/**
 * Автоматический откат при ошибке рендеринга темы. Каркас активной темы бросает исключение,
 * посетитель обязан увидеть ту же страницу во встроенной теме, а сломанная тема — быть снята.
 */
final class ThemeRenderFallbackTest extends TestCase
{
    private const FOLDER = 'test-broken-render';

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
    }

    protected function tearDown(): void
    {
        deleteOption('active_theme');
        optionsReset();
        $this->removeBrokenTheme();
    }

    public function testСломанныйКаркасОткатываетсяНаВстроеннуюТему(): void
    {
        $root = $this->createBrokenTheme();
        setOption('active_theme', self::FOLDER);
        optionsReset();

        $created = createPage([
            'title' => 'Страница после отказа темы',
            'slug' => 'stranitsa-posle-otkaza',
            'description' => 'Проверка отката.',
            'status' => PAGES_STATUS_PUBLISHED,
            'noindex' => '1',
        ]);
        self::assertTrue($created['ok'], $created['error']);

        $response = Kernel::get('/stranitsa-posle-otkaza');

        self::assertSame(200, $response['status']);
        self::assertStringContainsString('Страница после отказа темы', $response['body']);
        self::assertStringNotContainsString('СЛОМАННЫЙ КАРКАС', $response['body']);
        self::assertSame('', getOption('active_theme'), 'сломанная тема снята автоматически');
        self::assertFileExists($root . '/layout.php', 'файл темы не удаляется, откат — только настройка');
    }

    private function createBrokenTheme(): string
    {
        $root = dirname(__DIR__, 2) . '/themes/' . self::FOLDER;
        if (!is_dir($root)) {
            mkdir($root, 0777, true);
        }
        file_put_contents(
            $root . '/layout.php',
            "<?php\n\ndeclare(strict_types=1);\n\necho 'СЛОМАННЫЙ КАРКАС';\nthrow new RuntimeException('Проверка отката темы');\n"
        );

        return $root;
    }

    private function removeBrokenTheme(): void
    {
        $root = dirname(__DIR__, 2) . '/themes/' . self::FOLDER;
        @unlink($root . '/layout.php');
        @rmdir($root);
    }
}
