<?php

declare(strict_types=1);

namespace Cms\Tests\db;

use Cms\Tests\TestDb;
use PHPUnit\Framework\TestCase;

/**
 * Template Studio: пользовательский шаблон сохраняется из блоков страницы и применяется через
 * createSection(), то есть с теми же пределами и правилами, что и ручная сборка.
 */
final class TemplateStudioTest extends TestCase
{
    public static function setUpBeforeClass(): void
    {
        TestDb::reset();
    }

    protected function setUp(): void
    {
        foreach (['trash', 'page_old_slug', 'page_section', 'page_template', 'page'] as $table) {
            run('DELETE FROM ' . t($table));
        }
    }

    public function testШаблонСохраняетсяИПрименяетсяКДругойСтранице(): void
    {
        $source = $this->page('studio-source');
        $this->section((string) $source['id'], 'hero', 'Первый блок');
        $this->section((string) $source['id'], 'faq', 'Вопросы');

        $sections = array_map(static fn (array $row): array => templateStudioSectionValues($row), pageSections((string) $source['id']));
        $saved = templateStudioSave(null, [
            'title' => 'Мой шаблон',
            'slug' => 'moj-shablon',
            'description' => 'Проверка Studio',
            'layout' => 'default',
            'sections' => $sections,
        ]);

        self::assertTrue($saved['ok'], $saved['error']);
        $found = templateStudioFind($saved['id']);
        self::assertNotNull($found);
        self::assertCount(2, $found['sections']);
        self::assertSame('hero', $found['sections'][0]['kind']);

        $target = $this->page('studio-target');
        $applied = templateStudioApply($saved['id'], (string) $target['id']);

        self::assertTrue($applied['ok'], $applied['error']);
        self::assertSame(2, $applied['created']);
        self::assertCount(2, pageSections((string) $target['id']));
    }

    public function testЗаменаУбираетПрежниеБлокиВКорзину(): void
    {
        $source = $this->page('studio-replace-source');
        $this->section((string) $source['id'], 'prose', 'Новый блок');
        $sections = array_map(static fn (array $row): array => templateStudioSectionValues($row), pageSections((string) $source['id']));
        $saved = templateStudioSave(null, [
            'title' => 'Шаблон замены',
            'slug' => 'shablon-zameny',
            'layout' => 'default',
            'sections' => $sections,
        ]);
        self::assertTrue($saved['ok'], $saved['error']);

        $target = $this->page('studio-replace-target');
        $old = $this->section((string) $target['id'], 'prose', 'Старый блок');

        $applied = templateStudioApply($saved['id'], (string) $target['id'], true);
        self::assertTrue($applied['ok'], $applied['error']);
        self::assertCount(1, pageSections((string) $target['id']));

        $trashed = one('SELECT id FROM ' . t('trash') . ' WHERE entity_id = ? LIMIT 1', [$old['id']]);
        self::assertNotNull($trashed);
    }

    public function testЗаменаРаботаетПриПолнойСтранице(): void
    {
        $source = $this->page('studio-full-source');
        $this->section((string) $source['id'], 'prose', 'Новый блок');
        $sections = array_map(static fn (array $row): array => templateStudioSectionValues($row), pageSections((string) $source['id']));
        $saved = templateStudioSave(null, [
            'title' => 'Шаблон для полной страницы',
            'slug' => 'shablon-dlya-polnoj',
            'layout' => 'default',
            'sections' => $sections,
        ]);
        self::assertTrue($saved['ok'], $saved['error']);

        $target = $this->page('studio-full-target');
        for ($index = 0; $index < PAGES_SECTIONS_LIMIT - 2; $index++) {
            $this->section((string) $target['id'], 'prose', 'Старый блок ' . $index);
        }

        $applied = templateStudioApply($saved['id'], (string) $target['id'], true);
        self::assertTrue($applied['ok'], $applied['error']);
        self::assertCount(1, pageSections((string) $target['id']));
    }

    public function testЯкорьИсточникаНеПереноситсяНаЦелевуюСтраницу(): void
    {
        $source = $this->page('studio-anchor-source');
        $created = createSection((string) $source['id'], [
            'kind' => 'faq', 'anchor' => 'obshchij-yakor', 'title' => 'Вопросы', 'items' => [['title' => 'В', 'text' => 'О']],
        ]);
        self::assertTrue($created['ok'], $created['error']);

        $sections = array_map(static fn (array $row): array => templateStudioSectionValues($row), pageSections((string) $source['id']));
        self::assertArrayNotHasKey('anchor', $sections[0]);
        $saved = templateStudioSave(null, [
            'title' => 'Шаблон без якоря',
            'slug' => 'shablon-bez-yakorya',
            'layout' => 'default',
            'sections' => $sections,
        ]);
        self::assertTrue($saved['ok'], $saved['error']);

        $target = $this->page('studio-anchor-target');
        $existing = createSection((string) $target['id'], [
            'kind' => 'prose', 'anchor' => 'obshchij-yakor', 'title' => 'Другой блок', 'lead_text' => 'Текст',
        ]);
        self::assertTrue($existing['ok'], $existing['error']);

        $applied = templateStudioApply($saved['id'], (string) $target['id']);
        self::assertTrue($applied['ok'], $applied['error']);
        self::assertCount(2, pageSections((string) $target['id']));
    }

    public function testУдалениеШаблонаИЗанятыйАдрес(): void
    {
        $source = $this->page('studio-delete');
        $this->section((string) $source['id'], 'prose', 'Блок');
        $sections = array_map(static fn (array $row): array => templateStudioSectionValues($row), pageSections((string) $source['id']));
        $values = ['title' => 'Удаляемый', 'slug' => 'udalyaemyj', 'layout' => 'default', 'sections' => $sections];

        $first = templateStudioSave(null, $values);
        self::assertTrue($first['ok'], $first['error']);

        $second = templateStudioSave(null, $values);
        self::assertFalse($second['ok']);

        self::assertTrue(templateStudioDelete($first['id'])['ok']);
        self::assertNull(templateStudioFind($first['id']));
    }

    public function testПеретаскиваниеМеняетПорядокБлоковШаблона(): void
    {
        $source = $this->page('studio-move-source');
        $this->section((string) $source['id'], 'hero', 'Первый');
        $this->section((string) $source['id'], 'faq', 'Второй');
        $this->section((string) $source['id'], 'prose', 'Третий');

        $sections = array_map(static fn (array $row): array => templateStudioSectionValues($row), pageSections((string) $source['id']));
        $saved = templateStudioSave(null, [
            'title' => 'Перетаскиваемый',
            'slug' => 'peretaskivaemyj',
            'layout' => 'default',
            'sections' => $sections,
        ]);
        self::assertTrue($saved['ok'], $saved['error']);

        $moved = templateStudioMove($saved['id'], 2, 0);
        self::assertTrue($moved['ok'], $moved['error']);
        self::assertSame('studio_moved', $moved['notice']);

        $found = templateStudioFind($saved['id']);
        self::assertNotNull($found);
        self::assertSame(['prose', 'hero', 'faq'], array_map(
            static fn (array $row): string => (string) $row['kind'],
            $found['sections']
        ));

        $bad = templateStudioMove($saved['id'], 5, 0);
        self::assertFalse($bad['ok']);
    }

    /** @return array<string, mixed> */
    private function page(string $slug): array
    {
        $created = createPage([
            'title' => 'Страница ' . $slug,
            'slug' => $slug,
            'description' => '',
            'status' => PAGES_STATUS_DRAFT,
            'noindex' => '1',
        ]);
        self::assertTrue($created['ok'], $created['error']);
        $page = pageById($created['id']);
        self::assertNotNull($page);

        return $page;
    }

    /** @return array{id: string, error: string} */
    private function section(string $pageId, string $kind, string $title): array
    {
        $result = createSection($pageId, [
            'kind' => $kind,
            'anchor' => '',
            'title' => $title,
            'lead_text' => 'Текст блока.',
            'note' => '',
        ]);
        self::assertTrue($result['ok'], $result['error']);

        return ['id' => $result['id'], 'error' => ''];
    }
}
