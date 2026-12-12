<?php

declare(strict_types=1);

namespace Cms\Tests\http;

use Cms\Tests\TestDb;
use PHPUnit\Framework\TestCase;

/**
 * Машинная запись: ключ в заголовке, JSON-ответы с запретом кэша и сессионных cookie.
 */
final class ApiV1WriteTest extends TestCase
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
        Kernel::freshCookies();
        foreach (['api_key', 'page_section', 'page'] as $table) {
            run('DELETE FROM ' . t($table));
        }
    }

    /**
     * @param array<string, string> $fields
     * @return array{status: int, body: string, headers: array<string, string>, redirects: list<string>}
     */
    private function post(string $path, array $fields, string $key = ''): array
    {
        $headers = $key !== '' ? ['Authorization' => 'Bearer ' . $key] : [];

        return Kernel::post($path, $fields, ['headers' => $headers]);
    }

    /**
     * @param array{status: int, body: string, headers: array<string, string>, redirects: list<string>} $response
     * @return array<string, mixed>
     */
    private function json(array $response): array
    {
        $decoded = json_decode((string) $response['body'], true);

        return is_array($decoded) ? $decoded : [];
    }

    private function key(): string
    {
        $created = apiKeyCreate('Тестовый интегратор');
        self::assertTrue($created['ok'], $created['error']);

        return (string) $created['key'];
    }

    public function testБезКлючаЗаписьОтклоняетсяСЗаголовкамиAPI(): void
    {
        $response = $this->post('/api/v1/pages', [
            'title' => 'Чужая страница',
            'slug' => 'chuzhaya-stranitsa',
        ]);

        self::assertSame(401, $response['status']);
        self::assertFalse($this->json($response)['ok'] ?? true);
        self::assertSame('no-store', (string) ($response['headers']['cache-control'] ?? ''));
        self::assertStringContainsString('noindex', (string) ($response['headers']['x-robots-tag'] ?? ''));
        self::assertArrayNotHasKey('set-cookie', $response['headers'], 'машинный адрес не открывает сессию');
        self::assertNull(findPage('chuzhaya-stranitsa'));
    }

    public function testКлючПозволяетСоздатьИОбновитьСтраницу(): void
    {
        $key = $this->key();
        $created = $this->post('/api/v1/pages', [
            'title' => 'Страница через API',
            'slug' => 'cherez-api',
            'description' => 'Описание через API',
            'status' => PAGES_STATUS_PUBLISHED,
            'layout' => 'default',
        ], $key);

        self::assertSame(201, $created['status'], $created['body']);
        $payload = $this->json($created);
        self::assertTrue($payload['ok'] ?? false);
        self::assertSame('cherez-api', $payload['slug'] ?? '');
        $page = findPage('cherez-api');
        self::assertNotNull($page);
        self::assertSame('Описание через API', $page['description']);

        $version = contentRevisionVersion('page', (string) $page['id']);
        $updated = $this->post('/api/v1/pages/cherez-api', [
            'title' => 'Обновлённая через API',
            'slug' => 'cherez-api',
            'description' => 'Новое описание',
            'status' => PAGES_STATUS_PUBLISHED,
            'expected_version' => (string) $version,
            'idempotency_key' => 'api-write-1',
        ], $key);
        self::assertSame(200, $updated['status'], $updated['body']);

        $page = findPage('cherez-api');
        self::assertNotNull($page);
        self::assertSame('Обновлённая через API', $page['title']);

        $stale = $this->post('/api/v1/pages/cherez-api', [
            'title' => 'Устаревшая правка',
            'slug' => 'cherez-api',
            'expected_version' => '1',
            'idempotency_key' => 'api-write-2',
        ], $key);
        self::assertSame(409, $stale['status'], $stale['body']);
        self::assertArrayHasKey('conflict', $this->json($stale));
    }

    public function testКлючПозволяетДобавитьБлокИПроверяетВид(): void
    {
        $key = $this->key();
        $created = $this->post('/api/v1/pages', [
            'title' => 'Страница с блоком',
            'slug' => 'stranitsa-s-blokom',
        ], $key);
        self::assertSame(201, $created['status'], $created['body']);

        $section = $this->post('/api/v1/pages/stranitsa-s-blokom/sections', [
            'kind' => 'prose',
            'title' => 'Блок через API',
            'lead_text' => 'Текст через API',
        ], $key);
        self::assertSame(201, $section['status'], $section['body']);
        $target = findPage('stranitsa-s-blokom');
        self::assertNotNull($target);
        $sections = pageSections((string) $target['id']);
        self::assertCount(1, $sections);
        self::assertSame('prose', $sections[0]['kind']);
        self::assertSame('Блок через API', $sections[0]['title']);

        $bad = $this->post('/api/v1/pages/stranitsa-s-blokom/sections', [
            'kind' => 'net-takogo-vida',
            'title' => 'Чужой блок',
        ], $key);
        self::assertSame(400, $bad['status']);
    }

    public function testОтозванныйКлючНеПропускаетЗапись(): void
    {
        $key = $this->key();
        $created = apiKeyCreate('Второй интегратор');
        self::assertTrue($created['ok']);
        self::assertTrue(apiKeyRevoke((string) $created['id'])['ok']);

        $response = $this->post('/api/v1/pages', [
            'title' => 'Отозванный ключ',
            'slug' => 'otozvannyj-klyuch',
        ], (string) $created['key']);
        self::assertSame(401, $response['status']);
        self::assertNull(findPage('otozvannyj-klyuch'));
        self::assertNotNull(apiKeyAuthenticate('Bearer ' . $key), 'другой ключ продолжает работать');
    }
}
