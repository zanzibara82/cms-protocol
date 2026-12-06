<?php

declare(strict_types=1);

namespace Cms\Tests\http;

use Cms\Tests\TestDb;
use PHPUnit\Framework\TestCase;

/**
 * Вкладка «ИИ» в настройках и иконки генерации: ключ не уходит в разметку,
 * запрос к модели защищён CSRF и не работает без настроек.
 */
final class AiAgentAdminTest extends TestCase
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
        $this->clearOptions();
    }

    protected function tearDown(): void
    {
        $this->clearOptions();
    }

    private function clearOptions(): void
    {
        foreach (['ai_model', 'ai_api_key', 'ai_base_url'] as $key) {
            deleteOption($key);
        }
        optionsReset();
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

    public function testВкладкаИИЕстьВНастройкахИКлючНеПечатается(): void
    {
        $this->login();

        $site = Kernel::get('/admin/settings');
        self::assertStringContainsString('aria-label="Вкладки настроек"', $site['body']);
        self::assertStringContainsString('/admin/settings?tab=ai', $site['body']);
        self::assertStringContainsString('data-ai-target="header_text"', $site['body']);
        self::assertStringNotContainsString('name="ai_model"', $site['body'], 'ИИ-форма только на своей вкладке');

        $ai = Kernel::get('/admin/settings?tab=ai');
        self::assertStringContainsString('name="op" value="save-ai"', $ai['body']);
        self::assertStringContainsString('name="ai_model"', $ai['body']);
        self::assertStringContainsString('name="ai_api_key"', $ai['body']);
        self::assertStringContainsString('name="ai_base_url"', $ai['body']);

        $saved = Kernel::post('/admin/settings', [
            '_token' => Kernel::tokenFrom($ai['body']),
            'op' => 'save-ai',
            'ai_model' => 'gpt-4o-mini',
            'ai_base_url' => 'https://api.openai.com/v1',
            'ai_api_key' => 'sk-test-1234',
        ]);
        self::assertSame(302, $saved['status']);
        self::assertStringContainsString('notice=ai_saved', $saved['headers']['location']);

        $screen = Kernel::get('/admin/settings?tab=ai');
        self::assertStringContainsString('••••1234', $screen['body'], 'показывается только хвост ключа');
        self::assertStringNotContainsString('sk-test-1234', $screen['body'], 'полный ключ в разметку не попадает');
    }

    public function testЧужойАдресAPIОтклоняется(): void
    {
        $this->login();
        $screen = Kernel::get('/admin/settings?tab=ai');

        $saved = Kernel::post('/admin/settings', [
            '_token' => Kernel::tokenFrom($screen['body']),
            'op' => 'save-ai',
            'ai_model' => 'gpt-4o-mini',
            'ai_base_url' => 'http://127.0.0.1:8080',
        ]);

        self::assertSame(302, $saved['status']);
        self::assertStringNotContainsString('ai_saved', $saved['headers']['location']);
        optionsReset();
        self::assertSame('', getOption('ai_model', ''));
    }

    public function testГенерацияТребуетТокенИНастройки(): void
    {
        $this->login();
        $screen = Kernel::get('/admin/settings?tab=ai');

        $noToken = Kernel::post('/admin/ai/generate', [
            'prompt' => 'Напишите текст', 'value' => '',
        ]);
        self::assertSame(403, $noToken['status']);

        $empty = Kernel::post('/admin/ai/generate', [
            '_token' => Kernel::tokenFrom($screen['body']),
            'prompt' => 'Напишите текст',
            'value' => 'Текущий текст',
        ]);
        self::assertSame(400, $empty['status']);
        $decoded = json_decode($empty['body'], true);
        self::assertIsArray($decoded);
        self::assertFalse($decoded['ok']);
        self::assertStringContainsString('модель', mb_strtolower((string) $decoded['error']));
    }

    public function testИконкиЕстьНаСтраницеИВSEO(): void
    {
        $this->login();
        $created = createPage([
            'title' => 'Страница с ИИ',
            'slug' => 'stranitsa-s-ii',
            'description' => '',
            'status' => PAGES_STATUS_DRAFT,
            'noindex' => '1',
        ]);
        self::assertTrue($created['ok'], $created['error']);

        $page = Kernel::get('/admin/pages/' . (string) $created['id']);
        self::assertStringContainsString('/assets/js/admin-ai.js', $page['body']);
        self::assertStringContainsString('data-ai-target="title"', $page['body']);
        self::assertStringContainsString('data-ai-target="description"', $page['body']);

        $seo = Kernel::get('/admin/pages/' . (string) $created['id'] . '?tab=seo');
        self::assertStringContainsString('data-ai-target="seo_title"', $seo['body']);
        self::assertStringContainsString('data-ai-target="seo_description"', $seo['body']);
    }
}
