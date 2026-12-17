<?php

declare(strict_types=1);

namespace Cms\Tests\db;

use Cms\Tests\TestDb;
use PHPUnit\Framework\TestCase;

/**
 * Хранение и правила вкладки SEO. Отдельная строка tbl_page_seo работает и с главной (page_id ''),
 * а проверки не дают в head чужой адрес или негодную картинку.
 */
final class PageSeoTest extends TestCase
{
    public static function setUpBeforeClass(): void
    {
        TestDb::reset();
    }

    protected function setUp(): void
    {
        foreach (['trash', 'page_old_slug', 'page_section', 'page_seo', 'page'] as $table) {
            run('DELETE FROM ' . t($table));
        }
    }

    public function testПустаяСтрокаДаётЗначенияПоУмолчанию(): void
    {
        $seo = pageSeoByPageId('');

        self::assertSame('', $seo['seo_title']);
        self::assertSame('auto', $seo['schema_mode']);
        self::assertSame('index, follow', $seo['robots']);
    }

    public function testПроверкаОтклоняетЧужойКаноникалИНегоднуюКартинку(): void
    {
        $base = [
            'seo_title' => 'Заголовок',
            'seo_description' => 'Описание',
            'canonical' => '',
            'og_image' => '',
            'seo_index' => '1',
            'seo_follow' => '1',
            'schema_mode' => 'auto',
        ];

        $canonical = pageSeoValidate(array_merge($base, ['canonical' => 'https://чужой.сайт/страница']));
        self::assertFalse($canonical['ok']);

        $image = pageSeoValidate(array_merge($base, ['og_image' => '/uploads/bad.exe']));
        self::assertFalse($image['ok']);

        $local = pageSeoValidate(array_merge($base, ['canonical' => '/about', 'og_image' => '/uploads/images/cover.png']));
        self::assertTrue($local['ok'], $local['error']);
        self::assertSame('/about', $local['values']['canonical']);
    }

    public function testСохранениеРаботаетДляСтраницыИГлавной(): void
    {
        $values = [
            'seo_title' => 'SEO заголовок',
            'h1' => 'Заголовок H1',
            'seo_description' => 'SEO описание',
            'canonical' => '/about',
            'robots' => 'index, nofollow',
            'og_title' => 'OG заголовок',
            'og_description' => 'OG описание',
            'og_image' => '/uploads/images/cover.png',
            'schema_mode' => 'auto',
        ];

        $saved = pageSeoSave('', $values);
        self::assertTrue($saved['ok'], $saved['error']);

        $stored = pageSeoByPageId('');
        self::assertSame('SEO заголовок', $stored['seo_title']);
        self::assertSame('Заголовок H1', $stored['h1']);
        self::assertSame('index, nofollow', $stored['robots']);

        self::assertTrue(pageSeoSave('page-2', $values)['ok']);
        self::assertSame('SEO заголовок', pageSeoByPageId('page-2')['seo_title']);
    }

    public function testNoindexСтраницыСильнееФлажковВкладки(): void
    {
        $seo = pageSeoByPageId('');

        self::assertSame('noindex, nofollow', pageSeoRobots($seo, true));
        self::assertSame('index, follow', pageSeoRobots($seo, false));
    }

    /** @return array<string, mixed> */
    private function page(string $slug): array
    {
        $created = createPage([
            'title' => 'Страница ' . $slug,
            'slug' => $slug,
            'description' => 'Описание ' . $slug,
            'status' => PAGES_STATUS_PUBLISHED,
            'noindex' => '0',
        ]);
        self::assertTrue($created['ok'], $created['error']);
        $page = pageById($created['id']);
        self::assertNotNull($page);

        return $page;
    }

    /** @return array<string, string> */
    private function seoValues(): array
    {
        return [
            'seo_title' => 'SEO в ревизии',
            'h1' => 'H1 в ревизии',
            'seo_description' => 'Описание в ревизии',
            'canonical' => '/seo-revision',
            'robots' => 'index, nofollow',
            'og_title' => 'OG в ревизии',
            'og_description' => 'OG описание',
            'og_image' => '/uploads/images/cover.png',
            'schema_mode' => 'auto',
        ];
    }

    public function testРевизияСтраницыВидитЗначенияВкладки(): void
    {
        $page = $this->page('seo-revision');
        $id = (string) $page['id'];
        self::assertTrue(pageSeoSave($id, $this->seoValues())['ok']);

        $snapshot = contentRevisionPageSnapshot($id);

        self::assertSame('SEO в ревизии', $snapshot['seo']['title']);
        self::assertSame('Описание в ревизии', $snapshot['seo']['description']);
        self::assertSame('index, nofollow', $snapshot['seo']['robots']);
        self::assertSame('OG в ревизии', $snapshot['seo']['open_graph']['title']);
    }

    public function testКопияСтраницыНаследуетSEO(): void
    {
        $page = $this->page('seo-original');
        $id = (string) $page['id'];
        self::assertTrue(pageSeoSave($id, $this->seoValues())['ok']);

        $copy = duplicatePage($id);
        self::assertTrue($copy['ok'], $copy['error']);

        self::assertSame('SEO в ревизии', pageSeoByPageId((string) $copy['id'])['seo_title']);
    }

    public function testКорзинаСохраняетSEOПриВосстановлении(): void
    {
        $page = $this->page('seo-trash');
        $id = (string) $page['id'];
        self::assertTrue(pageSeoSave($id, $this->seoValues())['ok']);

        self::assertTrue(trashPage($id)['ok']);
        self::assertSame('', pageSeoByPageId($id)['seo_title']);

        $trash = one('SELECT * FROM ' . t('trash') . ' WHERE entity_id = ? LIMIT 1', [$id]);
        self::assertNotNull($trash);
        $restored = trashRestore((string) $trash['id']);
        self::assertTrue($restored['ok'], $restored['error']);
        self::assertSame('SEO в ревизии', pageSeoByPageId($id)['seo_title']);
    }

    public function testHeadСодержитКаноникалOgИБезопаснуюРазметку(): void
    {
        $seo = pageSeoByPageId('');
        $head = pageSeoHeadTags($seo, 'Знак <greater>', 'Описание "кавычки"', '/');

        self::assertStringContainsString('rel="canonical"', $head);
        self::assertStringContainsString('property="og:title"', $head);
        self::assertStringContainsString('application/ld+json', $head);
        self::assertStringNotContainsString('<greater>', $head);
        self::assertStringNotContainsString('</script><script>', $head);
    }

    public function testПолныйКаноникалСвоегоСайтаНеЗадваиваетДомен(): void
    {
        $site = rtrim((string) configValue('SITE_URL', ''), '/');
        $seo = pageSeoByPageId('');
        $seo['canonical'] = $site . '/about';

        $head = pageSeoHeadTags($seo, 'Заголовок', 'Описание', '/about');

        self::assertStringContainsString('<link rel="canonical" href="' . $site . '/about">', $head);
        self::assertStringNotContainsString($site . '/' . $site, $head);
        self::assertStringContainsString('property="og:url" content="' . $site . '/about"', $head);
    }
}
