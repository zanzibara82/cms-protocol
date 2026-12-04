<?php

declare(strict_types=1);

namespace Cms\Tests\http;

use Cms\Tests\TestDb;
use PHPUnit\Framework\TestCase;

/**
 * Блок «Навигация по странице»: ссылки собираются из якорей секций, полоса липкая.
 */
final class PageNavBlockTest extends TestCase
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
        foreach (['trash', 'page_old_slug', 'page_section', 'page_seo', 'page'] as $table) {
            run('DELETE FROM ' . t($table));
        }
    }

    public function testНавигацияСобираетЯкоряСекций(): void
    {
        $created = createPage([
            'title' => 'Страница с навигацией',
            'slug' => 'stranitsa-s-navigatsiej',
            'description' => '',
            'status' => PAGES_STATUS_PUBLISHED,
            'noindex' => '1',
        ]);
        self::assertTrue($created['ok'], $created['error']);
        $pageId = (string) $created['id'];

        self::assertTrue(createSection($pageId, [
            'kind' => 'prose', 'anchor' => 'pervyj-razdel', 'title' => 'Первый раздел', 'lead_text' => 'Текст.',
        ])['ok']);
        self::assertTrue(createSection($pageId, [
            'kind' => 'prose', 'anchor' => 'vtoroj-razdel', 'title' => 'Второй раздел', 'lead_text' => 'Текст.',
        ])['ok']);
        self::assertTrue(createSection($pageId, [
            'kind' => 'page_nav', 'anchor' => 'navigaciya', 'title' => 'Разделы страницы', 'lead_text' => '',
        ])['ok']);

        $response = Kernel::get('/stranitsa-s-navigatsiej');

        self::assertSame(200, $response['status']);
        self::assertStringContainsString('aria-label="Навигация по странице"', $response['body']);
        self::assertStringContainsString('sticky top-4 z-20', $response['body']);
        self::assertStringContainsString('href="#pervyj-razdel"', $response['body']);
        self::assertStringContainsString('href="#vtoroj-razdel"', $response['body']);
        self::assertStringNotContainsString('href="#navigaciya"', $response['body'], 'навигация не ссылается на себя');
    }

    public function testШагиПечатаютКартинкуИЛинию(): void
    {
        $created = createPage([
            'title' => 'Страница с шагами',
            'slug' => 'stranitsa-s-shagami',
            'description' => '',
            'status' => PAGES_STATUS_PUBLISHED,
            'noindex' => '1',
        ]);
        self::assertTrue($created['ok'], $created['error']);

        self::assertTrue(createSection((string) $created['id'], [
            'kind' => 'steps',
            'anchor' => 'shagi',
            'title' => 'Шаги',
            'items' => [
                ['image' => '/assets/demo/themashina/step1.png', 'title' => 'Первый', 'text' => 'Описание'],
                ['image' => '/assets/demo/themashina/step2-v2.png', 'title' => 'Второй', 'text' => 'Описание'],
            ],
        ])['ok']);

        $response = Kernel::get('/stranitsa-s-shagami');

        self::assertSame(200, $response['status']);
        self::assertStringContainsString('step1.png', $response['body']);
        self::assertStringContainsString('step2-v2.png', $response['body']);
        self::assertStringContainsString('bg-ink/10', $response['body'], 'соединительная линия');
    }
}
