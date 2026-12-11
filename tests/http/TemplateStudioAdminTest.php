<?php

declare(strict_types=1);

namespace Cms\Tests\http;

use Cms\Tests\TestDb;
use PHPUnit\Framework\TestCase;

/**
 * Template Studio в админке: форма сохранения из страницы, карточка со структурой и применение
 * к другой странице через существующий обработчик /admin/templates.
 */
final class TemplateStudioAdminTest extends TestCase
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
        foreach (['trash', 'page_old_slug', 'page_section', 'page_template', 'page'] as $table) {
            run('DELETE FROM ' . t($table));
        }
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

    /** @return array{id: string, token: string} */
    private function sourcePage(): array
    {
        $created = createPage([
            'title' => 'Страница для Studio',
            'slug' => 'stranitsa-dlya-studio',
            'description' => '',
            'status' => PAGES_STATUS_DRAFT,
            'noindex' => '1',
        ]);
        self::assertTrue($created['ok'], $created['error']);
        self::assertTrue(createSection((string) $created['id'], [
            'kind' => 'prose', 'title' => 'Блок источника', 'lead_text' => 'Текст.',
        ])['ok']);

        $screen = Kernel::get('/admin/templates');

        return ['id' => (string) $created['id'], 'token' => Kernel::tokenFrom($screen['body'])];
    }

    public function testФормаStudioЕстьНаЭкранеШаблонов(): void
    {
        $this->login();
        $this->sourcePage();

        $screen = Kernel::get('/admin/templates');

        self::assertSame(200, $screen['status']);
        self::assertStringContainsString('Template Studio', $screen['body']);
        self::assertStringContainsString('name="source_page"', $screen['body']);
        self::assertStringContainsString('name="studio_title"', $screen['body']);
    }

    public function testПеретаскиваниеБлоковВКарточкеStudioРаботает(): void
    {
        $this->login();
        $source = $this->sourcePage();
        self::assertTrue(createSection($source['id'], [
            'kind' => 'faq', 'title' => 'Второй блок', 'lead_text' => 'Текст.',
        ])['ok']);

        $saved = Kernel::post('/admin/templates', [
            '_token' => $source['token'],
            'op' => 'studio-save',
            'source_page' => $source['id'],
            'studio_title' => 'Шаблон для перетаскивания',
            'studio_slug' => 'shablon-dlya-peretaskivaniya',
            'studio_layout' => 'default',
        ]);
        self::assertSame(302, $saved['status']);
        $studio = templateStudioAll()[0] ?? null;
        self::assertNotNull($studio);

        $screen = Kernel::get('/admin/templates');
        self::assertStringContainsString('/assets/js/admin-studio-dnd.js', $screen['body']);
        self::assertStringContainsString('data-studio-handle', $screen['body']);
        self::assertStringContainsString('name="op" value="studio-move"', $screen['body']);
        self::assertStringContainsString('Выше', $screen['body']);

        $moved = Kernel::post('/admin/templates', [
            '_token' => Kernel::tokenFrom($screen['body']),
            'op' => 'studio-move',
            'studio_id' => $studio['id'],
            'from' => '1',
            'to' => '0',
        ]);
        self::assertSame(302, $moved['status']);
        self::assertStringContainsString('notice=studio_moved', $moved['headers']['location']);

        $found = templateStudioFind($studio['id']);
        self::assertNotNull($found);
        self::assertSame(['faq', 'prose'], array_map(
            static fn (array $row): string => (string) $row['kind'],
            $found['sections']
        ));
    }

    public function testВкладкаШаблонаВРедактореСохраняетИВозвращаетНаНеё(): void
    {
        $this->login();
        $created = createPage([
            'title' => 'Страница с вкладкой шаблона',
            'slug' => 'stranitsa-s-vkladkoj-shablona',
            'description' => 'Описание',
            'status' => PAGES_STATUS_DRAFT,
            'noindex' => '1',
        ]);
        self::assertTrue($created['ok'], $created['error']);
        $pageId = (string) $created['id'];
        self::assertTrue(createSection($pageId, [
            'kind' => 'prose', 'title' => 'Блок страницы', 'lead_text' => 'Текст.',
        ])['ok']);

        $screen = Kernel::get('/admin/pages/' . $pageId . '?tab=template');
        self::assertSame(200, $screen['status']);
        self::assertStringContainsString('aria-label="Вкладки страницы"', $screen['body']);
        self::assertStringContainsString('name="source_page" value="' . $pageId . '"', $screen['body']);
        self::assertStringContainsString('name="studio_title"', $screen['body']);

        $saved = Kernel::post('/admin/templates', [
            '_token' => Kernel::tokenFrom($screen['body']),
            'op' => 'studio-save',
            'source_page' => $pageId,
            'back' => '/admin/pages/' . $pageId,
            'studio_title' => 'Шаблон из вкладки',
            'studio_slug' => 'shablon-iz-vkladki',
            'studio_layout' => 'default',
        ]);
        self::assertSame(302, $saved['status']);
        self::assertStringContainsString('notice=studio_saved', $saved['headers']['location']);
        self::assertStringContainsString('tab=template', $saved['headers']['location']);

        $studio = templateStudioAll()[0] ?? null;
        self::assertNotNull($studio);

        $screen = Kernel::get('/admin/pages/' . $pageId . '?tab=template');
        self::assertStringContainsString('name="op" value="studio-apply"', $screen['body']);

        $applied = Kernel::post('/admin/templates', [
            '_token' => Kernel::tokenFrom($screen['body']),
            'op' => 'studio-apply',
            'page' => $pageId,
            'back' => '/admin/pages/' . $pageId,
            'studio_template' => $studio['id'],
        ]);
        self::assertSame(302, $applied['status']);
        self::assertStringContainsString('tab=template', $applied['headers']['location']);
    }

    public function testСохранениеИПрименениеЧерезАдминку(): void
    {
        $this->login();
        $source = $this->sourcePage();

        $saved = Kernel::post('/admin/templates', [
            '_token' => $source['token'],
            'op' => 'studio-save',
            'source_page' => $source['id'],
            'studio_title' => 'Шаблон из админки',
            'studio_slug' => 'shablon-iz-adminki',
            'studio_description' => 'Набор блоков',
            'studio_layout' => 'default',
        ]);
        self::assertSame(302, $saved['status']);
        self::assertStringContainsString('notice=studio_saved', $saved['headers']['location']);

        $studio = templateStudioAll()[0] ?? null;
        self::assertNotNull($studio);
        self::assertSame('Шаблон из админки', $studio['title']);

        $screen = Kernel::get('/admin/templates');
        self::assertStringContainsString('Шаблон из админки', $screen['body']);
        self::assertStringContainsString('Текстовый блок', $screen['body'], 'визуальная карточка показывает структуру');
        self::assertStringContainsString('name="studio_template"', $screen['body']);

        $target = createPage([
            'title' => 'Цель Studio',
            'slug' => 'tsel-studio',
            'description' => '',
            'status' => PAGES_STATUS_DRAFT,
            'noindex' => '1',
        ]);
        self::assertTrue($target['ok'], $target['error']);

        $applied = Kernel::post('/admin/templates', [
            '_token' => Kernel::tokenFrom(Kernel::get('/admin/templates')['body']),
            'op' => 'studio-apply',
            'page' => (string) $target['id'],
            'studio_template' => $studio['id'],
        ]);
        self::assertSame(302, $applied['status']);
        self::assertStringContainsString('notice=studio_applied', $applied['headers']['location']);
        self::assertCount(1, pageSections((string) $target['id']));
    }

    public function testПалитраИФормыСборкиЕстьНаЭкранеШаблонов(): void
    {
        $this->login();

        $created = Kernel::post('/admin/templates', [
            '_token' => Kernel::tokenFrom(Kernel::get('/admin/templates')['body']),
            'op' => 'studio-create',
            'studio_title' => 'Макет для палитры',
            'studio_slug' => 'maket-dlya-palitry',
            'studio_layout' => 'default',
            'studio_kind' => 'hero',
        ]);
        self::assertSame(302, $created['status']);

        // Удалить можно только блок из макета, где есть ещё хотя бы один: проверяем разметку
        // на двух блоках, чтобы кнопка «Убрать» была на месте.
        $studio = templateStudioAll()[0] ?? null;
        self::assertNotNull($studio);
        $added = Kernel::post('/admin/templates', [
            '_token' => Kernel::tokenFrom(Kernel::get('/admin/templates')['body']),
            'op' => 'studio-add',
            'studio_id' => $studio['id'],
            'kind' => 'faq',
        ]);
        self::assertSame(302, $added['status']);

        $screen = Kernel::get('/admin/templates');
        self::assertSame(200, $screen['status']);
        self::assertStringContainsString('Палитра блоков', $screen['body']);
        self::assertStringContainsString('data-studio-kind="prose"', $screen['body']);
        self::assertStringContainsString('name="studio_kind"', $screen['body']);
        self::assertStringContainsString('name="op" value="studio-create"', $screen['body']);
        self::assertStringContainsString('data-studio-target="', $screen['body']);
        self::assertStringContainsString('name="op" value="studio-add"', $screen['body']);
        self::assertStringContainsString('name="op" value="studio-remove"', $screen['body']);
        self::assertStringContainsString('data-studio-handle', $screen['body'], 'перетаскивание порядка сохранено');
    }

    public function testСборкаМакетаСНуляИПравкаБлоковЧерезАдминку(): void
    {
        $this->login();

        $created = Kernel::post('/admin/templates', [
            '_token' => Kernel::tokenFrom(Kernel::get('/admin/templates')['body']),
            'op' => 'studio-create',
            'studio_title' => 'Собранный макет',
            'studio_slug' => 'sobrannyj-maket',
            'studio_layout' => 'default',
            'studio_kind' => 'prose',
        ]);
        self::assertSame(302, $created['status']);
        self::assertStringContainsString('notice=studio_created', $created['headers']['location']);

        $studio = templateStudioAll()[0] ?? null;
        self::assertNotNull($studio);
        self::assertSame('Текстовый блок', templateStudioFind($studio['id'])['sections'][0]['title']);

        $added = Kernel::post('/admin/templates', [
            '_token' => Kernel::tokenFrom(Kernel::get('/admin/templates')['body']),
            'op' => 'studio-add',
            'studio_id' => $studio['id'],
            'kind' => 'faq',
        ]);
        self::assertSame(302, $added['status']);
        self::assertStringContainsString('notice=studio_section_added', $added['headers']['location']);
        self::assertSame(['prose', 'faq'], $this->kinds($studio['id']));

        $removed = Kernel::post('/admin/templates', [
            '_token' => Kernel::tokenFrom(Kernel::get('/admin/templates')['body']),
            'op' => 'studio-remove',
            'studio_id' => $studio['id'],
            'index' => '0',
        ]);
        self::assertSame(302, $removed['status']);
        self::assertStringContainsString('notice=studio_section_removed', $removed['headers']['location']);
        self::assertSame(['faq'], $this->kinds($studio['id']));
    }

    public function testПравкаПолейБлокаЧерезАдминку(): void
    {
        $this->login();

        Kernel::post('/admin/templates', [
            '_token' => Kernel::tokenFrom(Kernel::get('/admin/templates')['body']),
            'op' => 'studio-create',
            'studio_title' => 'Макет для правки',
            'studio_slug' => 'maket-dlya-pravki',
            'studio_layout' => 'default',
            'studio_kind' => 'prose',
        ]);
        $studio = templateStudioAll()[0] ?? null;
        self::assertNotNull($studio);

        $screen = Kernel::get('/admin/templates');
        self::assertStringContainsString('name="op" value="studio-edit"', $screen['body']);
        self::assertStringContainsString('Править поля блока', $screen['body']);

        $edited = Kernel::post('/admin/templates', [
            '_token' => Kernel::tokenFrom($screen['body']),
            'op' => 'studio-edit',
            'studio_id' => $studio['id'],
            'index' => '0',
            'title' => 'Заголовок из формы',
            'lead_text' => 'Текст из формы',
            'width' => 'wide',
            'width_custom' => '1400',
        ]);
        self::assertSame(302, $edited['status']);
        self::assertStringContainsString('notice=studio_section_edited', $edited['headers']['location']);

        $found = templateStudioFind($studio['id']);
        self::assertNotNull($found);
        self::assertSame('Заголовок из формы', $found['sections'][0]['title']);
        self::assertSame('Текст из формы', $found['sections'][0]['lead_text']);
        self::assertSame('wide', $found['sections'][0]['width']);
    }

    public function testГостьНеСобираетМакеты(): void
    {
        Kernel::freshCookies();

        $login = Kernel::get('/login');
        $attempt = Kernel::post('/admin/templates', [
            '_token' => Kernel::tokenFrom($login['body']),
            'op' => 'studio-create',
            'studio_title' => 'Чужой макет',
            'studio_slug' => 'chuzhoj-maket',
            'studio_layout' => 'default',
            'studio_kind' => 'prose',
        ]);
        self::assertSame(403, $attempt['status']);
        self::assertSame([], templateStudioAll());
    }

    /** @return list<string> */
    private function kinds(string $id): array
    {
        $found = templateStudioFind($id);
        self::assertNotNull($found);

        return array_map(static fn (array $row): string => (string) $row['kind'], $found['sections']);
    }
}
