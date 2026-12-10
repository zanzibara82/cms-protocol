<?php

declare(strict_types=1);

namespace Cms\Tests\http;

use Cms\Tests\TestDb;
use PHPUnit\Framework\TestCase;

/**
 * RELEASE 2.3 настоящими запросами: вход и права, CSRF, создание типа и записи, публикация,
 * черновик-предпросмотр и 404 неизвестного раздела. Доменные сценарии проверены в db-наборе.
 */
final class Release23HttpTest extends TestCase
{
    private const PASSWORD = 'длинный-тестовый-пароль';

    public static function setUpBeforeClass(): void
    {
        TestDb::reset();
        TestDb::clearTable('user');
        TestDb::seedUser('admin23@school.dev', self::PASSWORD, 'admin');
        TestDb::seedUser('editor23@school.dev', self::PASSWORD, 'editor');

        Kernel::start();
    }

    public static function tearDownAfterClass(): void
    {
        Kernel::stop();
    }

    protected function setUp(): void
    {
        Kernel::freshCookies();

        foreach (['content_entry_relation', 'content_entry_old_slug', 'content_entry', 'content_field', 'content_type_old_slug', 'content_type', 'global_block', 'content_revisions', 'content_heads', 'audit_log'] as $table) {
            TestDb::clearTable($table);
        }
    }

    public function testАнонимНеПопадаетВУправлениеКонтентом(): void
    {
        foreach (['/admin/content', '/admin/content/types/new', '/admin/content/blocks'] as $path) {
            $page = Kernel::get($path);
            self::assertSame(302, $page['status'], 'Аноним получает редирект с ' . $path);
            self::assertStringContainsString('/login', (string) ($page['headers']['location'] ?? ''));
        }
    }

    public function testРедакторВидитКонтентНоНеУправляетТипами(): void
    {
        $this->enter('editor23@school.dev');

        self::assertSame(200, Kernel::get('/admin/content')['status']);
        self::assertSame(403, Kernel::get('/admin/content/types/new')['status'], 'Типами управляет только администратор');
    }

    public function testНеизвестныеПубличныеАдресаОтвечают404(): void
    {
        self::assertSame(404, Kernel::get('/net-type')['status']);
        self::assertSame(404, Kernel::get('/net-type/zapis')['status']);
    }

    public function testТипИЗаписьПроходятПолныйПутьОтЧерновикаДоПубликации(): void
    {
        $this->enter();

        $form = Kernel::get('/admin/content/types/new');
        self::assertSame(200, $form['status']);
        self::assertStringContainsString('Поля типа', $form['body']);

        $created = Kernel::post('/admin/content/types/new', [
            '_token' => Kernel::tokenFrom($form['body']),
            'op' => 'save-type',
            'name' => 'Статьи',
            'slug' => 'statyi',
            'description' => 'Раздел статей',
            'sort' => '1',
            'field_label[0]' => 'Описание',
            'field_key[0]' => 'opisanie',
            'field_original[0]' => '',
            'field_kind[0]' => CONTENT_FIELD_TEXT,
            'field_required[0]' => '1',
            'field_hint[0]' => '',
            'field_options[0]' => '',
        ]);
        self::assertSame(302, $created['status']);
        $location = (string) ($created['headers']['location'] ?? '');
        self::assertStringContainsString('notice=content_type_created', $location);
        preg_match('~/admin/content/types/([^?]+)~', $location, $matches);
        $typeId = $matches[1] ?? '';
        self::assertNotSame('', $typeId);

        $newForm = Kernel::get('/admin/content/types/' . rawurlencode($typeId) . '/entries/new');
        self::assertSame(200, $newForm['status']);
        self::assertStringContainsString('Описание', $newForm['body']);
        self::assertStringContainsString('enctype="multipart/form-data"', $newForm['body'], 'Форма поля-картинки обязана уметь принимать файл');

        $entrySaved = Kernel::post('/admin/content/types/' . rawurlencode($typeId) . '/entries/new', [
            '_token' => Kernel::tokenFrom($newForm['body']),
            'title' => 'Первая статья',
            'slug' => 'pervaya-statya',
            'fields[opisanie]' => 'Текст первой статьи',
        ]);
        self::assertSame(302, $entrySaved['status']);
        self::assertStringContainsString('notice=content_entry_created', (string) ($entrySaved['headers']['location'] ?? ''));
        preg_match('~/admin/content/entries/([^?]+)~', (string) ($entrySaved['headers']['location'] ?? ''), $entryMatches);
        $entryId = $entryMatches[1] ?? '';
        self::assertNotSame('', $entryId);

        // Черновик гостю недоступен; сотрудник видит его как предпросмотр с noindex.
        Kernel::freshCookies();
        self::assertSame(404, Kernel::get('/statyi/pervaya-statya')['status']);

        $this->enter();
        $draft = Kernel::get('/statyi/pervaya-statya');
        self::assertSame(200, $draft['status']);
        self::assertStringContainsString('Предпросмотр черновика', $draft['body']);
        self::assertStringContainsString('content="noindex, nofollow"', $draft['body']);

        $statusForm = Kernel::get('/admin/content/entries/' . rawurlencode($entryId));
        $published = Kernel::post('/admin/content/entries/' . rawurlencode($entryId), [
            '_token' => Kernel::tokenFrom($statusForm['body']),
            'op' => 'status',
            'status' => CONTENT_STATUS_PUBLISHED,
        ]);
        self::assertSame(302, $published['status']);
        self::assertStringContainsString('notice=content_entry_published', (string) ($published['headers']['location'] ?? ''));

        Kernel::freshCookies();
        $public = Kernel::get('/statyi/pervaya-statya');
        self::assertSame(200, $public['status']);
        self::assertStringContainsString('Текст первой статьи', $public['body']);

        $list = Kernel::get('/statyi');
        self::assertSame(200, $list['status']);
        self::assertStringContainsString('Первая статья', $list['body']);
    }

    public function testПовторяемоеПолеПечатаетСписокНаПубличнойСтранице(): void
    {
        $this->enter();

        $typeForm = Kernel::get('/admin/content/types/new');
        $created = Kernel::post('/admin/content/types/new', [
            '_token' => Kernel::tokenFrom($typeForm['body']),
            'op' => 'save-type',
            'name' => 'Заметки',
            'slug' => 'zametki',
            'description' => '',
            'sort' => '1',
            'field_label[0]' => 'Теги',
            'field_key[0]' => 'tegi',
            'field_original[0]' => '',
            'field_kind[0]' => CONTENT_FIELD_TEXT,
            'field_required[0]' => '0',
            'field_repeatable[0]' => '1',
            'field_hint[0]' => '',
            'field_options[0]' => '',
        ]);
        self::assertSame(302, $created['status']);
        preg_match('~/admin/content/types/([^?]+)~', (string) ($created['headers']['location'] ?? ''), $matches);
        $typeId = $matches[1] ?? '';
        self::assertNotSame('', $typeId);

        $newForm = Kernel::get('/admin/content/types/' . rawurlencode($typeId) . '/entries/new');
        self::assertStringContainsString('data-repeat-editor="tegi"', $newForm['body']);
        self::assertStringContainsString('data-repeat-add', $newForm['body']);
        self::assertStringContainsString('/assets/js/admin-content-repeatable.js', $newForm['body']);

        $saved = Kernel::post('/admin/content/types/' . rawurlencode($typeId) . '/entries/new', [
            '_token' => Kernel::tokenFrom($newForm['body']),
            'title' => 'Заметка со списком',
            'slug' => 'zametka-so-spiskom',
            'fields[tegi][]' => ['Первый тег', 'Второй тег'],
        ]);
        self::assertSame(302, $saved['status']);
        preg_match('~/admin/content/entries/([^?]+)~', (string) ($saved['headers']['location'] ?? ''), $entryMatches);
        $entryId = $entryMatches[1] ?? '';
        self::assertNotSame('', $entryId);

        $editForm = Kernel::get('/admin/content/entries/' . rawurlencode($entryId));
        self::assertStringContainsString('value="Первый тег"', $editForm['body']);
        self::assertStringContainsString('value="Второй тег"', $editForm['body']);

        Kernel::post('/admin/content/entries/' . rawurlencode($entryId), [
            '_token' => Kernel::tokenFrom($editForm['body']),
            'op' => 'status',
            'status' => CONTENT_STATUS_PUBLISHED,
        ]);
        Kernel::freshCookies();

        $public = Kernel::get('/zametki/zametka-so-spiskom');
        self::assertSame(200, $public['status']);
        self::assertStringContainsString('Первый тег', $public['body']);
        self::assertStringContainsString('Второй тег', $public['body']);
        self::assertStringContainsString('<ul class="mt-2 list-disc space-y-1 pl-5">', $public['body']);
    }

    public function testУсловноеПоленеТребуетОтветПокаУсловиеНеВыполнено(): void
    {
        $this->enter();

        $form = Kernel::get('/admin/content/types/new');
        $created = Kernel::post('/admin/content/types/new', [
            '_token' => Kernel::tokenFrom($form['body']),
            'op' => 'save-type',
            'name' => 'Условные',
            'slug' => 'uslovnye',
            'description' => '',
            'sort' => '1',
            'field_label[0]' => 'Тип',
            'field_key[0]' => 'tip',
            'field_original[0]' => '',
            'field_kind[0]' => CONTENT_FIELD_TEXT,
            'field_required[0]' => '0',
            'field_hint[0]' => '',
            'field_options[0]' => '',
            'field_label[1]' => 'Детали',
            'field_key[1]' => 'detali',
            'field_original[1]' => '',
            'field_kind[1]' => CONTENT_FIELD_TEXT,
            'field_required[1]' => '1',
            'field_hint[1]' => '',
            'field_options[1]' => '',
            'field_condition_field[1]' => 'tip',
            'field_condition_value[1]' => 'да',
            'field_group[0]' => 'Основные',
        ]);
        self::assertSame(302, $created['status'], substr($created['body'], 0, 200));
        preg_match('~/admin/content/types/([^?]+)~', (string) ($created['headers']['location'] ?? ''), $matches);
        $typeId = $matches[1] ?? '';
        self::assertNotSame('', $typeId);

        $entryForm = Kernel::get('/admin/content/types/' . rawurlencode($typeId) . '/entries/new');
        self::assertStringContainsString('data-condition-field="tip"', $entryForm['body']);
        self::assertStringContainsString('data-condition-value="да"', $entryForm['body']);
        self::assertStringContainsString('/assets/js/admin-content-conditions.js', $entryForm['body']);
        self::assertStringContainsString('>Основные</h3>', $entryForm['body']);

        $hidden = Kernel::post('/admin/content/types/' . rawurlencode($typeId) . '/entries/new', [
            '_token' => Kernel::tokenFrom($entryForm['body']),
            'title' => 'Без деталей',
            'slug' => 'bez-detalej',
            'fields[tip]' => 'нет',
        ]);
        self::assertSame(302, $hidden['status']);

        $visible = Kernel::post('/admin/content/types/' . rawurlencode($typeId) . '/entries/new', [
            '_token' => Kernel::tokenFrom(Kernel::get('/admin/content/types/' . rawurlencode($typeId) . '/entries/new')['body']),
            'title' => 'С деталями',
            'slug' => 's-detalyami',
            'fields[tip]' => 'да',
            'fields[detali]' => '',
        ]);
        self::assertNotSame(302, $visible['status'], 'показанное обязательное поле не даёт сохранить пустоту');
        self::assertStringContainsString('обязательно', $visible['body']);
    }

    public function testТаксономияФильтруетПубличныйСписок(): void
    {
        $this->enter();

        $form = Kernel::get('/admin/content/types/new');
        $created = Kernel::post('/admin/content/types/new', [
            '_token' => Kernel::tokenFrom($form['body']),
            'op' => 'save-type',
            'name' => 'События',
            'slug' => 'sobytiya',
            'description' => '',
            'sort' => '1',
            'taxonomy_terms' => "sport | Спорт\nkultura | Культура",
            'field_label[0]' => 'Описание',
            'field_key[0]' => 'opisanie',
            'field_original[0]' => '',
            'field_kind[0]' => CONTENT_FIELD_TEXT,
            'field_required[0]' => '0',
            'field_hint[0]' => '',
            'field_options[0]' => '',
        ]);
        self::assertSame(302, $created['status']);
        preg_match('~/admin/content/types/([^?]+)~', (string) ($created['headers']['location'] ?? ''), $matches);
        $typeId = $matches[1] ?? '';
        self::assertNotSame('', $typeId);

        foreach ([['sport', 'Игра', 'igra'], ['kultura', 'Выставка', 'vystavka']] as [$term, $title, $slug]) {
            $newForm = Kernel::get('/admin/content/types/' . rawurlencode($typeId) . '/entries/new');
            self::assertStringContainsString('name="terms[]"', $newForm['body']);

            $saved = Kernel::post('/admin/content/types/' . rawurlencode($typeId) . '/entries/new', [
                '_token' => Kernel::tokenFrom($newForm['body']),
                'title' => $title,
                'slug' => $slug,
                'fields[opisanie]' => 'Описание ' . $title,
                'terms[]' => $term,
            ]);
            self::assertSame(302, $saved['status']);

            preg_match('~/admin/content/entries/([^?]+)~', (string) ($saved['headers']['location'] ?? ''), $entryMatch);
            $entryId = $entryMatch[1] ?? '';
            $editForm = Kernel::get('/admin/content/entries/' . rawurlencode($entryId));
            Kernel::post('/admin/content/entries/' . rawurlencode($entryId), [
                '_token' => Kernel::tokenFrom($editForm['body']),
                'op' => 'status',
                'status' => CONTENT_STATUS_PUBLISHED,
            ]);
        }

        Kernel::freshCookies();
        $list = Kernel::get('/sobytiya');
        self::assertStringContainsString('Игра', $list['body']);
        self::assertStringContainsString('Выставка', $list['body']);
        self::assertStringContainsString('?term=sport', $list['body']);

        $filtered = Kernel::get('/sobytiya?term=sport');
        self::assertStringContainsString('Игра', $filtered['body']);
        self::assertStringNotContainsString('Выставка', $filtered['body']);

        $card = Kernel::get('/sobytiya/igra');
        self::assertStringContainsString('?term=sport', $card['body']);
    }

    public function testГлобальныйНаборИспользуетсяВПолеВыбора(): void
    {
        $this->enter();

        $contentScreen = Kernel::get('/admin/content');
        self::assertStringContainsString('Глобальные наборы данных', $contentScreen['body']);

        $savedDataset = Kernel::post('/admin/content', [
            '_token' => Kernel::tokenFrom($contentScreen['body']),
            'op' => 'save-dataset',
            'dataset_key' => 'goroda',
            'dataset_title' => 'Города',
            'dataset_items' => "Москва\nКазань",
        ]);
        self::assertSame(302, $savedDataset['status']);
        self::assertStringContainsString('notice=dataset_saved', (string) ($savedDataset['headers']['location'] ?? ''));

        $form = Kernel::get('/admin/content/types/new');
        $created = Kernel::post('/admin/content/types/new', [
            '_token' => Kernel::tokenFrom($form['body']),
            'op' => 'save-type',
            'name' => 'Города',
            'slug' => 'goroda-tip',
            'description' => '',
            'sort' => '1',
            'field_label[0]' => 'Город',
            'field_key[0]' => 'gorod',
            'field_original[0]' => '',
            'field_kind[0]' => CONTENT_FIELD_SELECT,
            'field_required[0]' => '1',
            'field_hint[0]' => '',
            'field_options[0]' => 'Старый вариант',
            'field_dataset[0]' => 'goroda',
        ]);
        self::assertSame(302, $created['status'], substr($created['body'], 0, 200));
        preg_match('~/admin/content/types/([^?]+)~', (string) ($created['headers']['location'] ?? ''), $matches);
        $typeId = $matches[1] ?? '';

        $entryForm = Kernel::get('/admin/content/types/' . rawurlencode($typeId) . '/entries/new');
        self::assertStringContainsString('<option value="Москва"', $entryForm['body']);
        self::assertStringNotContainsString('Старый вариант', $entryForm['body']);

        $entry = Kernel::post('/admin/content/types/' . rawurlencode($typeId) . '/entries/new', [
            '_token' => Kernel::tokenFrom($entryForm['body']),
            'title' => 'Московская заметка',
            'slug' => 'moskovskaya-zametka',
            'fields[gorod]' => 'Москва',
        ]);
        self::assertSame(302, $entry['status']);
    }

    public function testКоллекцияПоказываетДочерниеЗаписиНаКарточке(): void
    {
        $this->enter();

        $form = Kernel::get('/admin/content/types/new');
        $childType = Kernel::post('/admin/content/types/new', [
            '_token' => Kernel::tokenFrom($form['body']),
            'op' => 'save-type',
            'name' => 'Уроки',
            'slug' => 'lessons',
            'description' => '',
            'sort' => '1',
            'field_label[0]' => 'Тема',
            'field_key[0]' => 'tema',
            'field_original[0]' => '',
            'field_kind[0]' => CONTENT_FIELD_TEXT,
            'field_required[0]' => '0',
            'field_hint[0]' => '',
            'field_options[0]' => '',
        ]);
        self::assertSame(302, $childType['status']);
        preg_match('~/admin/content/types/([^?]+)~', (string) ($childType['headers']['location'] ?? ''), $childMatch);
        $childTypeId = $childMatch[1] ?? '';
        self::assertNotSame('', $childTypeId);

        $childForm = Kernel::get('/admin/content/types/' . rawurlencode($childTypeId) . '/entries/new');
        $lesson = Kernel::post('/admin/content/types/' . rawurlencode($childTypeId) . '/entries/new', [
            '_token' => Kernel::tokenFrom($childForm['body']),
            'title' => 'Урок первый',
            'slug' => 'urok-pervyj',
            'fields[tema]' => 'Введение',
        ]);
        self::assertSame(302, $lesson['status']);
        preg_match('~/admin/content/entries/([^?]+)~', (string) ($lesson['headers']['location'] ?? ''), $lessonMatch);
        $lessonId = $lessonMatch[1] ?? '';
        self::assertNotSame('', $lessonId);

        $lessonEdit = Kernel::get('/admin/content/entries/' . rawurlencode($lessonId));
        Kernel::post('/admin/content/entries/' . rawurlencode($lessonId), [
            '_token' => Kernel::tokenFrom($lessonEdit['body']),
            'op' => 'status',
            'status' => CONTENT_STATUS_PUBLISHED,
        ]);

        $form = Kernel::get('/admin/content/types/new');
        $parentType = Kernel::post('/admin/content/types/new', [
            '_token' => Kernel::tokenFrom($form['body']),
            'op' => 'save-type',
            'name' => 'Курсы',
            'slug' => 'courses',
            'description' => '',
            'sort' => '2',
            'collection_of' => 'lessons',
            'field_label[0]' => 'Название',
            'field_key[0]' => 'name',
            'field_original[0]' => '',
            'field_kind[0]' => CONTENT_FIELD_TEXT,
            'field_required[0]' => '0',
            'field_hint[0]' => '',
            'field_options[0]' => '',
        ]);
        self::assertSame(302, $parentType['status'], substr($parentType['body'], 0, 200));
        preg_match('~/admin/content/types/([^?]+)~', (string) ($parentType['headers']['location'] ?? ''), $parentMatch);
        $parentTypeId = $parentMatch[1] ?? '';

        $parentForm = Kernel::get('/admin/content/types/' . rawurlencode($parentTypeId) . '/entries/new');
        self::assertStringContainsString('name="children[]"', $parentForm['body']);

        $course = Kernel::post('/admin/content/types/' . rawurlencode($parentTypeId) . '/entries/new', [
            '_token' => Kernel::tokenFrom($parentForm['body']),
            'title' => 'Курс первый',
            'slug' => 'kurs-pervyj',
            'fields[name]' => 'Курс',
            'children[]' => $lessonId,
        ]);
        self::assertSame(302, $course['status']);

        preg_match('~/admin/content/entries/([^?]+)~', (string) ($course['headers']['location'] ?? ''), $courseMatch);
        $courseId = $courseMatch[1] ?? '';
        self::assertNotSame('', $courseId);

        $courseEdit = Kernel::get('/admin/content/entries/' . rawurlencode($courseId));
        Kernel::post('/admin/content/entries/' . rawurlencode($courseId), [
            '_token' => Kernel::tokenFrom($courseEdit['body']),
            'op' => 'status',
            'status' => CONTENT_STATUS_PUBLISHED,
        ]);

        Kernel::freshCookies();
        $public = Kernel::get('/courses/kurs-pervyj');
        self::assertSame(200, $public['status']);
        self::assertStringContainsString('Состав коллекции', $public['body']);
        self::assertStringContainsString('Урок первый', $public['body']);
        self::assertStringContainsString('/lessons/urok-pervyj', $public['body']);
    }

    private function enter(string $email = 'admin23@school.dev'): void
    {
        Kernel::freshCookies();
        $page = Kernel::get('/login');
        Kernel::post('/login', [
            '_token' => Kernel::tokenFrom($page['body']),
            'email' => $email,
            'password' => self::PASSWORD,
        ]);
    }
}
