<?php

declare(strict_types=1);

namespace Cms\Tests\http;

use Cms\Tests\TestDb;
use PHPUnit\Framework\TestCase;

/**
 * Перенос шаблона Studio файлом: выгрузка отдаёт вложение, ввоз создаёт новый шаблон.
 *
 * Проверяется круг целиком на живом сервере: файл, который отдала выгрузка, обязан приниматься
 * ввозом. Юнит-тест держит правила формата, здесь — что маршруты, права, CSRF и заголовки
 * выгрузки работают вместе.
 */
final class TemplateTransferHttpTest extends TestCase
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
        foreach (['trash', 'page_old_slug', 'page_section', 'page_template', 'page'] as $table) {
            run('DELETE FROM ' . t($table));
        }

        Kernel::freshCookies();
        $page = Kernel::get('/login');
        Kernel::post('/login', [
            '_token' => Kernel::tokenFrom($page['body']),
            'email' => self::ADMIN_EMAIL,
            'password' => self::ADMIN_PASSWORD,
        ]);
    }

    public function testВыгрузкаОтдаётФайлСШаблоном(): void
    {
        $id = $this->studioTemplate();

        $response = Kernel::post('/admin/templates', [
            'op' => 'studio-export',
            'studio_id' => $id,
            '_token' => $this->token('/admin/templates'),
        ]);

        self::assertSame(200, $response['status']);
        self::assertStringContainsString('application/json', $response['headers']['content-type'] ?? '');
        self::assertStringContainsString('attachment', $response['headers']['content-disposition'] ?? '');
        self::assertStringContainsString('no-store', $response['headers']['cache-control'] ?? '');

        $decoded = json_decode($response['body'], true);
        self::assertIsArray($decoded);
        self::assertSame('cms-template', $decoded['format']);
        self::assertCount(1, $decoded['sections']);
        // Идентификаторы страницы-источника в файл не попадают: они чужие на другом сайте.
        self::assertArrayNotHasKey('id', $decoded['sections'][0]);
    }

    public function testВвозСоздаётНовыйШаблон(): void
    {
        $id = $this->studioTemplate();

        $exported = Kernel::post('/admin/templates', [
            'op' => 'studio-export',
            'studio_id' => $id,
            '_token' => $this->token('/admin/templates'),
        ]);
        self::assertSame(200, $exported['status']);

        $payload = json_decode($exported['body'], true);
        self::assertIsArray($payload);
        // Ввоз не перезаписывает существующий: адрес сбрасывается, название задаётся заново.
        $payload['title'] = 'Ввезённый шаблон';
        $payload['slug'] = '';

        $imported = Kernel::postFile(
            '/admin/templates',
            ['op' => 'studio-import', '_token' => $this->token('/admin/templates')],
            'template_file',
            'exported.json',
            (string) json_encode($payload, JSON_UNESCAPED_UNICODE)
        );

        self::assertSame(302, $imported['status']);
        self::assertStringContainsString('notice=studio_imported', $imported['headers']['location'] ?? '');

        $row = one('SELECT title FROM ' . t('page_template') . ' WHERE title = ? LIMIT 1', ['Ввезённый шаблон']);
        self::assertNotNull($row);
    }

    public function testЧужойФайлНеВвозится(): void
    {
        $response = Kernel::postFile(
            '/admin/templates',
            ['op' => 'studio-import', '_token' => $this->token('/admin/templates')],
            'template_file',
            'chuzhoj.json',
            '{"format":"cms-theme","sections":[]}'
        );

        self::assertSame(302, $response['status']);
        self::assertStringContainsString('notice=migration-failed', $response['headers']['location'] ?? '');
        self::assertSame(0, (int) value('SELECT COUNT(*) FROM ' . t('page_template')));
    }

    public function testВвозБезФайлаОтказывает(): void
    {
        $response = Kernel::post('/admin/templates', [
            'op' => 'studio-import',
            '_token' => $this->token('/admin/templates'),
        ]);

        self::assertSame(302, $response['status']);
        self::assertStringContainsString('notice=migration-failed', $response['headers']['location'] ?? '');
        self::assertSame(0, (int) value('SELECT COUNT(*) FROM ' . t('page_template')));
    }

    /** Токен CSRF со страницы: форма несёт его скрытым полем, запрос обязан повторить. */
    private function token(string $path): string
    {
        return Kernel::tokenFrom(Kernel::get($path)['body']);
    }

    /** Свой шаблон Studio из блока отдельной страницы. */
    private function studioTemplate(): string
    {
        $created = createPage([
            'title' => 'Источник шаблона',
            'slug' => 'istochnik-shablona',
            'description' => '',
            'status' => PAGES_STATUS_DRAFT,
            'noindex' => '1',
        ]);
        self::assertTrue($created['ok'], $created['error']);

        $section = createSection((string) $created['id'], [
            'kind' => 'hero',
            'anchor' => '',
            'title' => 'Первый экран',
            'lead_text' => 'Текст первого экрана.',
        ]);
        self::assertTrue($section['ok'], $section['error']);

        $sections = array_map(
            static fn (array $row): array => templateStudioSectionValues($row),
            pageSections((string) $created['id'])
        );
        $saved = templateStudioSave(null, [
            'title' => 'Выгружаемый шаблон',
            'slug' => 'vygruzhaemyj',
            'description' => '',
            'layout' => PAGE_LAYOUT_DEFAULT,
            'sections' => $sections,
        ]);
        self::assertTrue($saved['ok'], $saved['error']);

        return $saved['id'];
    }
}
