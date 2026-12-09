<?php

declare(strict_types=1);

namespace Cms\Tests\http;

use Cms\Tests\TestDb;
use PHPUnit\Framework\TestCase;

/**
 * Машинное API чтения: опубликованные страницы и записи отдаются JSON без сессии,
 * черновики наружу не попадают, а неверные параметры дают 400.
 */
final class ApiV1Test extends TestCase
{
    private const ADMIN_EMAIL = 'api@school.dev';
    private const ADMIN_PASSWORD = 'верный-пароль';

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
        foreach (['content_entry_relation', 'content_entry_old_slug', 'content_entry', 'content_field', 'content_type_old_slug', 'content_type', 'page_section', 'page_old_slug', 'page', 'content_revisions', 'content_heads'] as $table) {
            TestDb::clearTable($table);
        }

        Kernel::freshCookies();
        $login = Kernel::get('/login');
        $signed = Kernel::post('/login', [
            '_token' => Kernel::tokenFrom($login['body']),
            'email' => self::ADMIN_EMAIL,
            'password' => self::ADMIN_PASSWORD,
        ]);
        self::assertSame(302, $signed['status'], (string) ($signed['body'] ?? ''));

        $page = createPage([
            'title' => 'Страница для API',
            'slug' => 'stranitsa-dlya-api',
            'description' => 'Описание для API',
            'status' => PAGES_STATUS_PUBLISHED,
            'noindex' => '0',
        ]);
        self::assertTrue($page['ok'], $page['error']);
        self::assertTrue(createSection((string) $page['id'], [
            'kind' => 'prose', 'title' => 'Раздел для API', 'lead_text' => 'Текст раздела',
        ])['ok']);

        $typeForm = Kernel::get('/admin/content/types/new');
        $created = Kernel::post('/admin/content/types/new', [
            '_token' => Kernel::tokenFrom($typeForm['body']),
            'op' => 'save-type',
            'name' => 'Заметки',
            'slug' => 'zametki',
            'description' => '',
            'sort' => '1',
            'field_label[0]' => 'Тема',
            'field_key[0]' => 'tema',
            'field_original[0]' => '',
            'field_kind[0]' => CONTENT_FIELD_TEXT,
            'field_required[0]' => '1',
            'field_hint[0]' => '',
            'field_options[0]' => '',
            'field_api_alias[0]' => 'subject',
            'field_label[1]' => 'Секрет',
            'field_key[1]' => 'secret',
            'field_original[1]' => '',
            'field_kind[1]' => CONTENT_FIELD_TEXT,
            'field_required[1]' => '0',
            'field_hint[1]' => '',
            'field_options[1]' => '',
            'field_api_off[1]' => '1',
            'taxonomy_terms' => 'tema | Тема',
        ]);
        self::assertSame(302, $created['status'], substr($created['body'], 0, 200));

        preg_match('~/admin/content/types/([^?]+)~', (string) ($created['headers']['location'] ?? ''), $typeMatch);
        $typeId = $typeMatch[1] ?? '';
        self::assertNotSame('', $typeId);

        $entryForm = Kernel::get('/admin/content/types/' . rawurlencode($typeId) . '/entries/new');
        $saved = Kernel::post('/admin/content/types/' . rawurlencode($typeId) . '/entries/new', [
            '_token' => Kernel::tokenFrom($entryForm['body']),
            'title' => 'Заметка для API',
            'slug' => 'zametka-dlya-api',
            'fields[tema]' => 'Тема заметки',
            'terms[]' => 'tema',
        ]);
        self::assertSame(302, $saved['status']);
        preg_match('~/admin/content/entries/([^?]+)~', (string) ($saved['headers']['location'] ?? ''), $matches);
        $entryId = $matches[1] ?? '';
        self::assertNotSame('', $entryId);

        $editForm = Kernel::get('/admin/content/entries/' . rawurlencode($entryId));
        $published = Kernel::post('/admin/content/entries/' . rawurlencode($entryId), [
            '_token' => Kernel::tokenFrom($editForm['body']),
            'op' => 'status',
            'status' => CONTENT_STATUS_PUBLISHED,
        ]);
        self::assertSame(302, $published['status']);
    }

    public function testСписокСтраницОтдаётсяJSONБезСессии(): void
    {
        Kernel::freshCookies();
        $response = Kernel::get('/api/v1/pages');

        self::assertSame(200, $response['status']);
        self::assertStringContainsString('application/json', (string) ($response['headers']['content-type'] ?? ''));
        self::assertSame('no-store', (string) ($response['headers']['cache-control'] ?? ''));
        self::assertStringContainsString('noindex', (string) ($response['headers']['x-robots-tag'] ?? ''));
        self::assertArrayNotHasKey('set-cookie', $response['headers'], 'машинный адрес не ставит cookie');

        $data = json_decode($response['body'], true);
        self::assertIsArray($data);
        self::assertSame('stranitsa-dlya-api', $data['items'][0]['slug']);
        self::assertSame('/stranitsa-dlya-api', $data['items'][0]['url']);
    }

    public function testКарточкаСтраницыИРазделовДоступна(): void
    {
        $page = Kernel::get('/api/v1/pages/stranitsa-dlya-api');
        self::assertSame(200, $page['status']);

        $data = json_decode($page['body'], true);
        self::assertIsArray($data);
        self::assertSame('Страница для API', $data['title']);
        self::assertSame('Раздел для API', $data['sections'][0]['title']);
        self::assertSame(404, Kernel::get('/api/v1/pages/net-takoj-stranitsy')['status']);
    }

    public function testТипыИЗаписиДоступныПоАдресу(): void
    {
        $types = Kernel::get('/api/v1/types');
        self::assertSame(200, $types['status']);
        $decoded = json_decode($types['body'], true);
        self::assertIsArray($decoded);
        self::assertSame('zametki', $decoded['items'][0]['slug']);

        $type = Kernel::get('/api/v1/types/zametki');
        self::assertSame(200, $type['status']);
        $list = json_decode($type['body'], true);
        self::assertIsArray($list);
        self::assertSame('zametka-dlya-api', $list['items'][0]['slug']);

        $entry = Kernel::get('/api/v1/types/zametki/zametka-dlya-api');
        self::assertSame(200, $entry['status']);
        $one = json_decode($entry['body'], true);
        self::assertIsArray($one);
        self::assertSame('subject', $one['fields'][0]['key'], 'псевдоним поля используется как ключ JSON');
        self::assertSame('tema', $one['fields'][0]['source']);
        self::assertSame('Тема заметки', $one['fields'][0]['value']);
        self::assertSame('tema', $one['terms'][0]['slug']);
        self::assertCount(1, $one['fields'], 'поле, снятое с API, не печатается');
        self::assertStringNotContainsString('secret', $entry['body']);
        self::assertSame(404, Kernel::get('/api/v1/types/zametki/net-takoj-zametki')['status']);
    }

    public function testНеверныеПараметрыИЧерновикиОтклоняются(): void
    {
        $bad = Kernel::get('/api/v1/pages?limit=999');
        self::assertSame(400, $bad['status']);
        self::assertStringContainsString('Недопустимые параметры', $bad['body']);

        $type = contentTypeBySlug('zametki');
        self::assertNotNull($type);

        $form = Kernel::get('/admin/content/types/' . rawurlencode((string) $type['id']) . '/entries/new');
        $draft = Kernel::post('/admin/content/types/' . rawurlencode((string) $type['id']) . '/entries/new', [
            '_token' => Kernel::tokenFrom($form['body']),
            'title' => 'Черновик',
            'slug' => 'chernovik-api',
            'fields[tema]' => 'Скрытая тема',
        ]);
        self::assertSame(302, $draft['status']);
        self::assertSame(404, Kernel::get('/api/v1/types/zametki/chernovik-api')['status']);
    }
}
