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
            'note' => 'Примечание карты покрытия',
            'image' => '/assets/demo/themashina/geo.png',
            'image_alt' => 'Карта России',
            'items' => [['title' => 'Москва', 'text' => 'Каждый день', 'note' => '']],
        ])['ok']);

        $response = Kernel::get('/karta-pokrytiya');

        self::assertSame(200, $response['status']);
        self::assertStringContainsString('geo.png', $response['body']);
        self::assertStringContainsString('Москва', $response['body']);
        self::assertStringContainsString('Примечание карты покрытия', $response['body'], 'примечание карты напечатано');
    }

    public function testПримечанияСекцийПечатаютсяВоВсехВидах(): void
    {
        $page = $this->page('primechaniya-sekciy');
        $cases = [
            [
                'kind' => 'cards_slider',
                'anchor' => 'podborki',
                'note' => 'Примечание карусели карточек',
                'items' => [
                    ['image' => '/assets/demo/themashina/best-1.png', 'title' => 'Карточка', 'text' => 'Текст', 'href' => '/', 'note' => 'Надпись'],
                ],
            ],
            [
                'kind' => 'promo',
                'anchor' => 'promo',
                'note' => 'Примечание промо',
                'items' => [
                    ['title' => 'ЛЕТО', 'text' => '2027-01-01T00:00', 'note' => 'Скидка'],
                ],
            ],
            [
                'kind' => 'press_carousel',
                'anchor' => 'pressa',
                'note' => 'Примечание карусели публикаций',
                'items' => [
                    ['image' => '/assets/demo/themashina/logo-vedomosti.png', 'title' => 'Издание', 'text' => 'Цитата', 'href' => 'https://example.com/'],
                ],
            ],
            [
                'kind' => 'steps',
                'anchor' => 'shagi',
                'note' => 'Примечание шагов',
                'items' => [
                    ['image' => '', 'title' => 'Шаг', 'text' => 'Текст шага'],
                ],
            ],
        ];

        foreach ($cases as $case) {
            $created = createSection((string) $page['id'], [
                'kind' => $case['kind'],
                'anchor' => $case['anchor'],
                'badge' => '',
                'title' => 'Заголовок',
                'lead_text' => '',
                'note' => $case['note'],
                'image' => '',
                'image_alt' => '',
                'buttons' => [],
                'items' => $case['items'],
                'settings' => [],
                'visible' => true,
            ]);
            self::assertTrue($created['ok'], (string) $created['error']);
        }

        $response = Kernel::get('/primechaniya-sekciy');
        self::assertSame(200, $response['status']);

        foreach ($cases as $case) {
            self::assertStringContainsString($case['note'], $response['body'], 'примечание вида ' . $case['kind'] . ' напечатано');
        }
    }

    public function testГлобальныйБлокПечатаетШапкуСекцииИПримечание(): void
    {
        $moment = utcStamp(nowUtc());
        insert('global_block', [
            'id' => newId(),
            'slug' => 'spravka-sekcii',
            'title' => 'Заголовок глобального блока',
            'subtitle' => 'Подзаголовок блока',
            'text' => 'Текст глобального блока.',
            'image' => '/assets/demo/themashina/best-1.png',
            'image_alt' => 'Картинка глобального блока',
            'link' => '/o-nas',
            'link_label' => 'Кнопка глобального блока',
            'layout' => 'media-left',
            'active' => 1,
            'created_at' => $moment,
            'updated_at' => $moment,
        ]);

        $page = $this->page('global-block-sekciya');
        self::assertTrue(createSection((string) $page['id'], [
            'kind' => 'global_block',
            'anchor' => 'blok',
            'badge' => 'Справка',
            'title' => 'Заголовок секции',
            'lead_text' => "Первый абзац лида.\n\nВторой абзац лида.",
            'note' => 'Примечание секции глобального блока',
            'settings' => ['block' => 'spravka-sekcii'],
        ])['ok']);

        $response = Kernel::get('/global-block-sekciya');
        self::assertSame(200, $response['status']);
        $body = $response['body'];

        foreach ([
            'Справка',
            'Заголовок секции',
            'Первый абзац лида.',
            'Второй абзац лида.',
            'Заголовок глобального блока',
            'Подзаголовок блока',
            'Текст глобального блока.',
            'Кнопка глобального блока',
            'Примечание секции глобального блока',
        ] as $text) {
            self::assertStringContainsString($text, $body);
        }
        self::assertStringContainsString('src="/assets/demo/themashina/best-1.png"', $body);
        self::assertStringContainsString('alt="Картинка глобального блока"', $body);
        self::assertStringContainsString('href="/o-nas"', $body);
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
