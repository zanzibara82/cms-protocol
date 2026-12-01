<?php

declare(strict_types=1);

namespace Cms\Tests\http;

use Cms\Tests\TestDb;
use PHPUnit\Framework\TestCase;

/**
 * Несколько каркасов внутри одной темы. Манифест «Школы» объявляет макет `landing`, а тема
 * кладёт `layout-landing.php`: страница с этим макетом обязана печатать метку варианта.
 * Для прочих макетов и для встроенной темы остаётся основной `layout.php`.
 */
final class ThemeLayoutOverrideTest extends TestCase
{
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
        setOption('active_theme', 'school');
    }

    protected function tearDown(): void
    {
        deleteOption('active_theme');
    }

    public function testМакетЛендингаБерётСвойКаркасТемы(): void
    {
        $page = $this->page('landing', 'theme-landing');
        $response = Kernel::get('/theme-landing');

        self::assertSame(200, $response['status']);
        self::assertStringContainsString('data-theme-layout="landing"', $response['body']);
    }

    public function testОбычныйМакетОстаётсяНаОсновномКаркасе(): void
    {
        $page = $this->page('default', 'theme-default');
        $response = Kernel::get('/theme-default');

        self::assertSame(200, $response['status']);
        self::assertStringNotContainsString('data-theme-layout=', $response['body']);
        unset($page);
    }

    public function testБезАктивнойТемыВариантНеПрименяется(): void
    {
        $this->page('landing', 'theme-fallback');
        deleteOption('active_theme');

        $response = Kernel::get('/theme-fallback');

        self::assertSame(200, $response['status']);
        self::assertStringNotContainsString('data-theme-layout=', $response['body']);
    }

    /** @return array<string, mixed> */
    private function page(string $layout, string $slug): array
    {
        $created = createPage([
            'title' => 'Страница ' . $slug,
            'slug' => $slug,
            'description' => '',
            'status' => PAGES_STATUS_PUBLISHED,
            'noindex' => '1',
            'layout' => $layout,
        ]);

        self::assertTrue($created['ok'], $created['error']);

        $page = pageById($created['id']);
        self::assertNotNull($page);

        return $page;
    }
}
