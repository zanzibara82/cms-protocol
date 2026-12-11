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

    public function testМакетСобираетсяСНуляИзБлокаПалитры(): void
    {
        $created = templateStudioCreate([
            'title' => 'Макет с нуля',
            'slug' => 'maket-s-nulya',
            'layout' => 'default',
            'kind' => 'prose',
        ]);
        self::assertTrue($created['ok'], $created['error']);

        $found = templateStudioFind($created['id']);
        self::assertNotNull($found);
        self::assertCount(1, $found['sections']);
        self::assertSame('prose', $found['sections'][0]['kind']);
        self::assertSame('Текстовый блок', $found['sections'][0]['title']);
        self::assertArrayNotHasKey('anchor', $found['sections'][0]);
        self::assertSame('standard', $found['sections'][0]['width']);

        $target = $this->page('studio-scratch-target');
        $applied = templateStudioApply($created['id'], (string) $target['id']);
        self::assertTrue($applied['ok'], $applied['error']);
        self::assertCount(1, pageSections((string) $target['id']));
    }

    public function testНеизвестныйВидПалитрыОтклоняется(): void
    {
        $created = templateStudioCreate([
            'title' => 'Чужой макет',
            'slug' => 'chuzhoj-maket',
            'layout' => 'default',
            'kind' => 'net-takogo-vida',
        ]);

        self::assertFalse($created['ok']);
        self::assertSame([], templateStudioAll());
    }

    public function testБлокДобавляетсяВКонецИВУказаннуюПозицию(): void
    {
        $created = templateStudioCreate([
            'title' => 'Макет с добавлением',
            'slug' => 'maket-s-dobavleniem',
            'layout' => 'default',
            'kind' => 'hero',
        ]);
        self::assertTrue($created['ok'], $created['error']);
        $id = $created['id'];

        self::assertTrue(templateStudioAddSection($id, 'faq')['ok']);
        self::assertSame(['hero', 'faq'], $this->kinds($id));

        $inserted = templateStudioAddSection($id, 'prose', 1);
        self::assertTrue($inserted['ok'], $inserted['error']);
        self::assertSame('studio_section_added', $inserted['notice']);
        self::assertSame(['hero', 'prose', 'faq'], $this->kinds($id));

        self::assertFalse(templateStudioAddSection($id, 'net-takogo-vida')['ok']);
        self::assertFalse(templateStudioAddSection($id, 'prose', 9)['ok']);
    }

    public function testБлокУбираетсяИзМакетаИПоследнийОстаётся(): void
    {
        $created = templateStudioCreate([
            'title' => 'Макет с удалением',
            'slug' => 'maket-s-udaleniem',
            'layout' => 'default',
            'kind' => 'hero',
        ]);
        self::assertTrue($created['ok'], $created['error']);
        $id = $created['id'];
        self::assertTrue(templateStudioAddSection($id, 'faq')['ok']);

        $removed = templateStudioRemoveSection($id, 0);
        self::assertTrue($removed['ok'], $removed['error']);
        self::assertSame('studio_section_removed', $removed['notice']);
        self::assertSame(['faq'], $this->kinds($id));

        self::assertFalse(templateStudioRemoveSection($id, 0)['ok']);
        self::assertFalse(templateStudioRemoveSection($id, 5)['ok']);
        self::assertSame(['faq'], $this->kinds($id));
    }

    public function testПоляБлокаПравятсяВКарточкеИОбрезаютсяПоПределам(): void
    {
        $created = templateStudioCreate([
            'title' => 'Макет с правкой',
            'slug' => 'maket-s-pravkoj',
            'layout' => 'default',
            'kind' => 'prose',
        ]);
        self::assertTrue($created['ok'], $created['error']);

        $edited = templateStudioEditSection($created['id'], 0, [
            'title' => 'Новый заголовок',
            'badge' => 'Подзаголовок',
            'lead_text' => 'Новый текст',
            'note' => 'Подпись',
            'image' => '/assets/img/test.png',
            'image_alt' => 'Картинка',
            'width' => 'wide',
            'width_custom' => 1400,
        ]);
        self::assertTrue($edited['ok'], $edited['error']);
        self::assertSame('studio_section_edited', $edited['notice']);

        $found = templateStudioFind($created['id']);
        self::assertNotNull($found);
        $section = $found['sections'][0];
        self::assertSame('Новый заголовок', $section['title']);
        self::assertSame('Подзаголовок', $section['badge']);
        self::assertSame('Новый текст', $section['lead_text']);
        self::assertSame('wide', $section['width']);
        self::assertSame(1400, $section['width_custom']);
        self::assertSame('prose', $section['kind'], 'вид блока при правке не меняется');
        self::assertArrayNotHasKey('anchor', $section);

        $long = templateStudioEditSection($created['id'], 0, ['title' => str_repeat('x', 200)]);
        self::assertTrue($long['ok'], $long['error']);
        $found = templateStudioFind($created['id']);
        self::assertNotNull($found);
        self::assertSame(PAGES_FIELDS['sectionTitle']['max'], mb_strlen((string) $found['sections'][0]['title']));

        self::assertFalse(templateStudioEditSection($created['id'], 5, ['title' => 'Титл'])['ok']);
    }

    public function testПалитраНеПревышаетПределБлоков(): void
    {
        $created = templateStudioCreate([
            'title' => 'Полный макет',
            'slug' => 'polnyj-maket',
            'layout' => 'default',
            'kind' => 'prose',
        ]);
        self::assertTrue($created['ok'], $created['error']);

        for ($index = 1; $index < PAGES_SECTIONS_LIMIT; $index++) {
            $added = templateStudioAddSection($created['id'], 'prose');
            self::assertTrue($added['ok'], $added['error']);
        }

        self::assertCount(PAGES_SECTIONS_LIMIT, templateStudioFind($created['id'])['sections']);
        self::assertFalse(templateStudioAddSection($created['id'], 'prose')['ok']);
    }

    /** @return list<string> */
    private function kinds(string $id): array
    {
        $found = templateStudioFind($id);
        self::assertNotNull($found);

        return array_map(static fn (array $row): string => (string) $row['kind'], $found['sections']);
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
