<?php

declare(strict_types=1);

namespace Cms\Tests\http;

use Cms\Tests\TestDb;
use PHPUnit\Framework\TestCase;

/**
 * Вкладка SEO на странице раздела «Страницы»: форма отделена от формы полей, сохранение пишет
 * tbl_page_seo, а публичная страница получает каноникал, Open Graph и разметку.
 */
final class PageSeoAdminTest extends TestCase
{
    private const ADMIN_EMAIL = 'admin@school.dev';
    private const ADMIN_PASSWORD = 'админ-пароль';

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
        deleteOption('active_theme');
        optionsReset();

        foreach (['trash', 'page_old_slug', 'page_section', 'page_seo', 'page'] as $table) {
            run('DELETE FROM ' . t($table));
        }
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

    /** @return array{id: string, token: string, version: int} */
    private function pageAndForm(string $slug): array
    {
        $created = createPage([
            'title' => 'Страница ' . $slug,
            'slug' => $slug,
            'description' => 'Обычное описание страницы.',
            'status' => PAGES_STATUS_PUBLISHED,
            'noindex' => '0',
        ]);
        self::assertTrue($created['ok'], $created['error']);

        $screen = Kernel::get('/admin/pages/' . (string) $created['id']);
        self::assertSame(200, $screen['status']);
        preg_match('/data-content-version="(\d+)"/', $screen['body'], $matches);
        $version = isset($matches[1]) ? (int) $matches[1] : 0;

        return ['id' => (string) $created['id'], 'token' => Kernel::tokenFrom($screen['body']), 'version' => $version];
    }

    public function testФормаSEOЕстьНаСтраницеИНаГлавной(): void
    {
        $this->login();
        $page = $this->pageAndForm('seo-forma');

        $screen = Kernel::get('/admin/pages/' . $page['id'] . '?tab=seo');
        self::assertStringContainsString('aria-label="Вкладки страницы"', $screen['body']);
        self::assertStringContainsString('<h2 class="font-semibold">SEO</h2>', $screen['body']);
        self::assertStringContainsString('name="seo_title"', $screen['body']);
        self::assertStringContainsString('name="seo_h1"', $screen['body']);
        self::assertStringContainsString('name="og_image_file"', $screen['body']);
        self::assertStringContainsString('name="seo_schema"', $screen['body']);
        self::assertStringContainsString('Предпросмотр Title', $screen['body']);

        // Подсказки обязаны показывать реальные настройки сайта, а не пример «Далее».
        $site = rtrim((string) configValue('SITE_URL', ''), '/');
        $name = trim((string) configValue('SITE_NAME', 'Сайт'));
        self::assertStringContainsString('placeholder="' . $site . '/"', $screen['body'], 'пример канонического адреса — домен сайта');
        self::assertStringContainsString('Название сайта: «' . $name . '»', $screen['body'], 'подсказка показывает имя сайта');
        self::assertStringNotContainsString('далее.ру', $screen['body']);
        self::assertStringNotContainsString('| Далее', $screen['body'], 'суффикс не добавляется движком — предпросмотр не врёт');

        $home = Kernel::get('/admin/pages/home?tab=seo');
        self::assertStringContainsString('name="op" value="save-page-seo"', $home['body']);

        $content = Kernel::get('/admin/pages/' . $page['id']);
        self::assertStringNotContainsString('name="seo_title"', $content['body'], 'SEO живёт на своей вкладке');
    }

    public function testСохранениеSEOМеняетПубличнуюСтраницу(): void
    {
        $this->login();
        $page = $this->pageAndForm('seo-public');

        $saved = Kernel::post('/admin/pages/' . $page['id'], [
            '_token' => $page['token'],
            'op' => 'save-page-seo',
            'expected_version' => (string) $page['version'],
            'seo_title' => 'SEO заголовок страницы',
            'seo_h1' => 'Заголовок из SEO',
            'seo_description' => 'Новое описание для поисковика.',
            'seo_canonical' => '/seo-public',
            'seo_index' => '1',
            'seo_follow' => '1',
            'og_title' => 'Социальный заголовок',
            'og_description' => 'Социальное описание',
            'og_image' => '/assets/img/brand/og-default.png',
            'seo_schema' => 'auto',
        ]);

        self::assertSame(302, $saved['status']);
        self::assertStringContainsString('notice=page_saved', $saved['headers']['location']);

        $public = Kernel::get('/seo-public');
        self::assertSame(200, $public['status']);
        self::assertStringContainsString('<title>SEO заголовок страницы</title>', $public['body']);
        self::assertStringContainsString('rel="canonical"', $public['body']);
        self::assertStringContainsString('property="og:title" content="Социальный заголовок"', $public['body']);
        self::assertStringContainsString('application/ld+json', $public['body']);
        self::assertStringContainsString('Заголовок из SEO', $public['body']);
    }

    public function testОтказИндексацииСтавитNoindex(): void
    {
        $this->login();
        $page = $this->pageAndForm('seo-noindex');

        Kernel::post('/admin/pages/' . $page['id'], [
            '_token' => $page['token'],
            'op' => 'save-page-seo',
            'expected_version' => (string) $page['version'],
            'seo_title' => 'Скрытая страница',
            'seo_index' => '',
            'seo_follow' => '',
            'seo_schema' => 'none',
        ]);

        $public = Kernel::get('/seo-noindex');
        self::assertSame(200, $public['status']);
        self::assertStringContainsString('name="robots" content="noindex, nofollow"', $public['body']);
        self::assertStringNotContainsString('application/ld+json', $public['body']);
    }
}
