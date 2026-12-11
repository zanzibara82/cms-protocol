<?php

declare(strict_types=1);

namespace Cms\Tests\guard;

use PHPUnit\Framework\TestCase;

/**
 * Правила строки пользовательского шаблона: якорь не переносится, а служебные поля не теряются.
 */
final class StudioCatalogTest extends TestCase
{
    public function testСтрокаШаблонаНеНесётЯкорьИСохраняетПоля(): void
    {
        $values = templateStudioSectionValues([
            'kind' => 'cards',
            'anchor' => 'zanyatoe-mesto',
            'badge' => 'Подзаголовок',
            'title' => 'Карточки',
            'lead_text' => 'Текст',
            'buttons' => [['label' => 'Кнопка', 'href' => '/']],
            'items' => [['title' => 'Карточка', 'text' => 'Описание']],
            'settings' => ['key' => 'value'],
            'layout' => '',
            'width' => 'wide',
            'width_custom' => 1400,
        ]);

        self::assertArrayNotHasKey('anchor', $values);
        self::assertSame('cards', $values['kind']);
        self::assertSame('wide', $values['width']);
        self::assertSame(1400, $values['width_custom']);
        self::assertCount(1, $values['buttons']);
        self::assertCount(1, $values['items']);
        self::assertSame(['key' => 'value'], $values['settings']);
    }

    public function testПустаяСтрокаДаётПустыеСписки(): void
    {
        $values = templateStudioSectionValues(['kind' => 'prose', 'title' => 'Текст']);

        self::assertSame([], $values['buttons']);
        self::assertSame([], $values['items']);
        self::assertSame([], $values['settings']);
        self::assertSame('standard', $values['width']);
    }

    public function testЗаготовкаИзПалитрыНеНесётЯкорьИДаётПодписьВида(): void
    {
        $prose = templateStudioBlankSection('prose');

        self::assertSame('prose', $prose['kind']);
        self::assertSame('Текстовый блок', $prose['title']);
        self::assertArrayNotHasKey('anchor', $prose);
        self::assertSame('standard', $prose['width']);
        self::assertSame([], $prose['items']);

        self::assertSame('Текстовый блок', templateStudioKindName('prose'));
        self::assertSame('neizvestnyj', templateStudioKindName('neizvestnyj'), 'чужой вид остаётся собой');

        // У видов с вёрсткой заготовка берёт первый вариант селекта: он же значение по умолчанию.
        $files = templateStudioBlankSection('files');
        self::assertSame('', $files['layout']);
        self::assertSame('', PAGES_KIND_LAYOUTS['files'][0]['value']);
    }
}
