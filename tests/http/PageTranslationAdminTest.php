<?php

declare(strict_types=1);

namespace Cms\Tests\http;

use Cms\Tests\TestDb;
use PHPUnit\Framework\TestCase;

/**
 * Вкладка перевода страницы: форма в редакторе, отдельная таблица и подмена текста на публичной
 * странице при выбранном языке. Оригинал остаётся запасным текстом.
 */
final class PageTranslationAdminTest extends TestCase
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
        foreach (['translation', 'page_section', 'page'] as $table) {
            run('DELETE FROM ' . t($table));
        }
        deleteOption('site_languages');
        optionsReset();
    }

    private function login(): void
    {
        $login = Kernel::get('/login');
        Kernel::post('/login', [
            '_token' => Kernel::tokenFrom($login['body']),
            'email' => self::ADMIN_EMAIL,
            'password' => self::ADMIN_PASSWORD,
        ]);
    }

    /** @return array{id: string, slug: string, section: string, token: string} */
    private function page(): array
    {
        $created = createPage([
            'title' => 'Оригинальный заголовок',
            'slug' => 'stranitsa-perevoda',
            'description' => 'Оригинальное описание',
            'status' => PAGES_STATUS_PUBLISHED,
            'noindex' => '1',
        ], nowUtc());
        self::assertTrue($created['ok'], $created['error']);

        $section = createSection((string) $created['id'], [
            'kind' => 'prose',
            'title' => 'Оригинальный блок',
            'lead_text' => 'Оригинальный текст блока',
        ], nowUtc());
        self::assertTrue($section['ok'], $section['error']);

        $screen = Kernel::get('/admin/pages/' . (string) $created['id'] . '?tab=translate');

        return [
            'id' => (string) $created['id'],
            'slug' => (string) $created['slug'],
            'section' => (string) $section['id'],
            'token' => Kernel::tokenFrom($screen['body']),
        ];
    }

    public function testВкладкаПереводаЕстьВРедакторе(): void
    {
        $this->login();
        $page = $this->page();

        $screen = Kernel::get('/admin/pages/' . $page['id'] . '?tab=translate');
        self::assertSame(200, $screen['status']);
        self::assertStringContainsString('Перевод страницы', $screen['body']);
        self::assertStringContainsString('name="op" value="save-page-translation"', $screen['body']);
        self::assertStringContainsString('?tab=translate&amp;lang=en', $screen['body']);
        self::assertStringContainsString('name="sections[' . $page['section'] . '][title]"', $screen['body']);
        self::assertStringContainsString('aria-label="Вкладки страницы"', $screen['body']);
    }

    public function testПереводСохраняетсяИПоказываетсяНаПубличнойСтранице(): void
    {
        $this->login();
        $page = $this->page();

        $original = Kernel::get('/' . $page['slug']);
        self::assertStringContainsString('Оригинальный заголовок', $original['body']);
        self::assertStringNotContainsString('Translated page title', $original['body']);

        $saved = Kernel::post('/admin/pages/' . $page['id'], [
            '_token' => $page['token'],
            'op' => 'save-page-translation',
            'lang' => 'en',
            'title' => 'Translated page title',
            'description' => 'Translated page description',
            'sections[' . $page['section'] . '][title]' => 'Translated block title',
            'sections[' . $page['section'] . '][lead_text]' => 'Translated block text',
        ]);
        self::assertSame(302, $saved['status']);
        self::assertStringContainsString('notice=translation_saved', $saved['headers']['location']);

        $translated = Kernel::get('/' . $page['slug'] . '?lang=en');
        self::assertSame(200, $translated['status']);
        self::assertStringContainsString('Translated page title', $translated['body']);
        self::assertStringContainsString('Translated block title', $translated['body']);
        self::assertStringContainsString('Translated block text', $translated['body']);
        self::assertStringNotContainsString('Оригинальный заголовок', $translated['body']);

        Kernel::freshCookies();
        $fallback = Kernel::get('/' . $page['slug'] . '?lang=fr');
        self::assertStringContainsString('Оригинальный заголовок', $fallback['body']);
    }

    public function testНеизвестныйЯзыкНеСохраняется(): void
    {
        $this->login();
        $page = $this->page();

        $attempt = Kernel::post('/admin/pages/' . $page['id'], [
            '_token' => $page['token'],
            'op' => 'save-page-translation',
            'lang' => 'zz',
            'title' => 'Чужой перевод',
        ]);
        self::assertSame(302, $attempt['status']);
        self::assertStringNotContainsString('notice=translation_saved', $attempt['headers']['location']);
        self::assertSame([], translationLoad('page', $page['id'], 'zz'));
    }
}
