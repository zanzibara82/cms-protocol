<?php

declare(strict_types=1);

namespace Cms\Tests\db;

use Cms\Tests\TestDb;
use PHPUnit\Framework\TestCase;

/**
 * Переводы страниц и блоков: пустая строка или отсутствующая запись означают «оригинал».
 */
final class TranslationTest extends TestCase
{
    public static function setUpBeforeClass(): void
    {
        TestDb::reset();
    }

    protected function setUp(): void
    {
        foreach (['translation', 'page_section', 'page'] as $table) {
            run('DELETE FROM ' . t($table));
        }
    }

    public function testПереводПодменяетТекстСтраницыИБлока(): void
    {
        $page = $this->page('translate-target');
        $section = $this->section((string) $page['id']);

        self::assertTrue(translationSave('page', (string) $page['id'], 'en', [
            'title' => 'Translated title',
            'description' => 'Translated description',
        ])['ok']);
        self::assertTrue(translationSave('section', $section, 'en', [
            'title' => 'Translated block',
            'lead_text' => 'Translated text',
        ])['ok']);

        $translated = translationApplyPage($page, 'en');
        self::assertSame('Translated title', $translated['title']);
        self::assertSame('Translated description', $translated['description']);
        self::assertSame((string) $page['slug'], $translated['slug'], 'адрес не переводится');

        $sections = translationApplySections(pageSections((string) $page['id']), 'en');
        self::assertCount(1, $sections);
        self::assertSame('Translated block', $sections[0]['title']);
        self::assertSame('Translated text', $sections[0]['lead_text']);
        self::assertSame('Оригинальная подпись', $sections[0]['note'], 'непереведённое поле осталось');

        $original = translationApplyPage($page, 'fr');
        self::assertSame($page['title'], $original['title'], 'язык без перевода показывает оригинал');
    }

    public function testПустыеПоляПереводаНеПодменяютОригинал(): void
    {
        $page = $this->page('translate-empty');
        $section = $this->section((string) $page['id']);

        self::assertTrue(translationSave('section', $section, 'en', [
            'title' => '',
            'lead_text' => 'Только текст',
        ])['ok']);

        $sections = translationApplySections(pageSections((string) $page['id']), 'en');
        self::assertSame('Оригинальный блок', $sections[0]['title']);
        self::assertSame('Только текст', $sections[0]['lead_text']);

        // Полностью пустая форма убирает запись: запасной текст и без неё работает.
        self::assertTrue(translationSave('section', $section, 'en', ['title' => '', 'lead_text' => ''])['ok']);
        self::assertSame([], translationLoad('section', $section, 'en'));
    }

    public function testНеизвестныйЯзыкОтклоняетсяАДлинныеПоляОбрезаются(): void
    {
        $page = $this->page('translate-limits');

        $bad = translationSave('page', (string) $page['id'], 'zz', ['title' => 'Заголовок']);
        self::assertFalse($bad['ok']);

        self::assertTrue(translationSave('page', (string) $page['id'], 'en', [
            'title' => str_repeat('x', 300),
        ])['ok']);
        $loaded = translationLoad('page', (string) $page['id'], 'en');
        self::assertSame(PAGES_FIELDS['title']['max'], mb_strlen($loaded['title']));

        $section = $this->section((string) $page['id']);
        self::assertTrue(translationSave('section', $section, 'en', [
            'title' => str_repeat('y', 300),
            'foreign' => 'не попадёт в перевод',
        ])['ok']);
        $loaded = translationLoad('section', $section, 'en');
        self::assertSame(PAGES_FIELDS['sectionTitle']['max'], mb_strlen($loaded['title']));
        self::assertArrayNotHasKey('foreign', $loaded);
    }

    public function testГлавнаяСтраницаПереводитсяПоПустомуИдентификатору(): void
    {
        self::assertTrue(translationSave('page', PAGES_HOME_ID, 'en', [
            'description' => 'Home description',
        ])['ok']);

        $loaded = translationLoad('page', PAGES_HOME_ID, 'en');
        self::assertSame('Home description', $loaded['description']);
        self::assertSame([], translationLoad('page', PAGES_HOME_ID, 'fr'));
    }

    /** @return array<string, mixed> */
    private function page(string $slug): array
    {
        $created = createPage([
            'title' => 'Оригинальный заголовок',
            'slug' => $slug,
            'description' => 'Оригинальное описание',
            'status' => PAGES_STATUS_PUBLISHED,
            'noindex' => '1',
        ], nowUtc());
        self::assertTrue($created['ok'], $created['error']);
        $page = pageById($created['id']);
        self::assertNotNull($page);

        return $page;
    }

    private function section(string $pageId): string
    {
        $created = createSection($pageId, [
            'kind' => 'prose',
            'title' => 'Оригинальный блок',
            'lead_text' => 'Оригинальный текст',
            'note' => 'Оригинальная подпись',
        ], nowUtc());
        self::assertTrue($created['ok'], $created['error']);

        return (string) $created['id'];
    }
}
