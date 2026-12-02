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
        run('DELETE FROM ' . t('page_seo'));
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
}
