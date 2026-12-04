<?php

declare(strict_types=1);

namespace Cms\Tests\http;

use Cms\Tests\TestDb;
use PHPUnit\Framework\TestCase;

/**
 * Карта покрытия и живая подборка популярных записей.
 */
final class CatalogBlocksTest extends TestCase
{
    public static function setUpBeforeClass(): void
    {
        TestDb::reset();
        installApp('news');

        Kernel::start();
    }

    public static function tearDownAfterClass(): void
    {
        Kernel::stop();
    }

    protected function setUp(): void
    {
        foreach (['trash', 'page_old_slug', 'page_section', 'page_seo', 'news_item', 'page'] as $table) {
            run('DELETE FROM ' . t($table));
        }
    }

    /** @return array<string, mixed> */
    private function page(string $slug): array
    {
        $created = createPage([
            'title' => 'Страница ' . $slug,
            'slug' => $slug,
            'description' => '',
            'status' => PAGES_STATUS_PUBLISHED,
            'noindex' => '1',
        ]);
        self::assertTrue($created['ok'], $created['error']);
        $page = pageById($created['id']);
        self::assertNotNull($page);

        return $page;
    }

    public function testКартаПокрытияПечатаетКартинкуИРегионы(): void
    {
        $page = $this->page('karta-pokrytiya');
        self::assertTrue(createSection((string) $page['id'], [
            'kind' => 'coverage_map',
            'anchor' => 'geografiya',
            'title' => 'География',
            'image' => '/assets/demo/themashina/geo.png',
            'image_alt' => 'Карта России',
            'items' => [['title' => 'Москва', 'text' => 'Каждый день', 'note' => '']],
        ])['ok']);

        $response = Kernel::get('/karta-pokrytiya');

        self::assertSame(200, $response['status']);
        self::assertStringContainsString('geo.png', $response['body']);
        self::assertStringContainsString('Москва', $response['body']);
    }

    public function testЧекбоксАвтопрокруткиСохраняетсяИВключаетСкрипт(): void
    {
        TestDb::clearTable('user');
        TestDb::seedUser('admin@school.dev', 'админ-пароль', 'admin');
        $login = Kernel::get('/login');
        Kernel::post('/login', [
            '_token' => Kernel::tokenFrom($login['body']),
            'email' => 'admin@school.dev',
            'password' => 'админ-пароль',
        ]);

        $page = $this->page('slider-avto');

        self::assertTrue(createSection((string) $page['id'], [
            'kind' => 'slider',
            'anchor' => '',
            'title' => 'Карусель',
            'items' => [
                ['image' => '/assets/demo/themashina/best-1.png', 'title' => 'Первый', 'text' => '', 'note' => ''],
            ],
            'settings' => ['autoplay' => '1'],
        ])['ok']);

        $screen = Kernel::get('/admin/pages/' . (string) $page['id']);
        self::assertStringContainsString('name="settings[autoplay]"', $screen['body']);

        $public = Kernel::get('/slider-avto');
        self::assertStringContainsString('data-carousel-autoplay="1"', $public['body']);
        self::assertStringContainsString('/assets/js/carousel.js', $public['body']);
        self::assertStringContainsString('no-scrollbar', $public['body']);
    }

    public function testКарусельПубликацийИмеетКнопкиИСкрипт(): void
    {
        $page = $this->page('karusel-publicacij');
        self::assertTrue(createSection((string) $page['id'], [
            'kind' => 'press_carousel',
            'anchor' => 'pressa',
            'title' => 'Про нас пишут',
            'items' => [
                ['image' => '/assets/demo/themashina/logo-vedomosti.png', 'title' => 'Ведомости', 'text' => 'Цитата', 'href' => 'https://www.vedomosti.ru/'],
            ],
        ])['ok']);

        $response = Kernel::get('/karusel-publicacij');

        self::assertSame(200, $response['status']);
        self::assertStringContainsString('data-carousel-track', $response['body']);
        self::assertStringContainsString('data-carousel-prev', $response['body']);
        self::assertStringContainsString('data-carousel-next', $response['body']);
        self::assertStringContainsString('/assets/js/carousel.js', $response['body']);
    }

    public function testПриАвтопрокруткеКнопкиКаруселиНеПечатаются(): void
    {
        $page = $this->page('press-avto');
        self::assertTrue(createSection((string) $page['id'], [
            'kind' => 'press_carousel',
            'anchor' => '',
            'title' => 'Про нас пишут',
            'items' => [
                ['image' => '/assets/demo/themashina/logo-vedomosti.png', 'title' => 'Ведомости', 'text' => 'Цитата', 'href' => 'https://www.vedomosti.ru/'],
            ],
            'settings' => ['autoplay' => '1'],
        ])['ok']);

        $response = Kernel::get('/press-avto');

        self::assertSame(200, $response['status']);
        self::assertStringContainsString('data-carousel-autoplay="1"', $response['body']);
        self::assertStringNotContainsString('data-carousel-prev', $response['body']);
        self::assertStringNotContainsString('data-carousel-next', $response['body']);
    }

    public function testПопулярныеЗаписиБерутОпубликованныеМатериалы(): void
    {
        $category = one('SELECT id FROM ' . t('news_category') . ' ORDER BY id LIMIT 1');
        self::assertNotNull($category);
        $moment = utcStamp(nowUtc());
        insert('news_item', [
            'id' => newId(),
            'slug' => 'popular-material',
            'title' => 'Популярный материал',
            'lead_text' => 'Короткий лид.',
            'cover' => '',
            'category_id' => (string) $category['id'],
            'body' => '[]',
            'status' => 'PUBLISHED',
            'published_at' => $moment,
            'pinned' => 0,
            'created_at' => $moment,
            'updated_at' => $moment,
        ]);

        $page = $this->page('popularnye-zapisi');
        self::assertTrue(createSection((string) $page['id'], [
            'kind' => 'popular_entries',
            'anchor' => '',
            'title' => 'Читают чаще',
            'settings' => ['source' => 'news', 'limit' => '3'],
        ])['ok']);

        $response = Kernel::get('/popularnye-zapisi');

        self::assertSame(200, $response['status']);
        self::assertStringContainsString('Читают чаще', $response['body']);
        self::assertStringContainsString('Популярный материал', $response['body']);
        self::assertStringContainsString('href="/news/popular-material"', $response['body']);
    }
}
