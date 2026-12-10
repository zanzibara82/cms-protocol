<?php

declare(strict_types=1);

namespace Cms\Tests\unit;

use PHPUnit\Framework\TestCase;

/**
 * Перенос шаблона Studio между сайтами: выгрузка в JSON и проверка ввезённого файла.
 *
 * Круг «выгрузил → ввезено» обязан сходиться: файл, собранный выгрузкой, проходит проверку
 * ввоза. Иначе перенос между сайтами ломался бы молча — экран сказал бы «неверный формат» на
 * собственном файле.
 */
final class TemplateTransferTest extends TestCase
{
    /** @return array<string, mixed> */
    private function template(): array
    {
        return [
            'slug' => 'kursovyj-lending',
            'title' => 'Лендинг курса',
            'description' => 'Первый экран, программа и тарифы',
            'layout' => 'landing',
            'sections' => [
                ['kind' => 'hero', 'title' => 'Курс английского', 'lead_text' => 'Говорите с первого занятия.'],
                ['kind' => 'pricing', 'title' => 'Тарифы', 'items' => [['title' => 'Месяц', 'note' => '5 000 ₽']]],
            ],
        ];
    }

    public function testВыгруженныйШаблонПроходитПроверкуВвоза(): void
    {
        $json = templateTransferJson($this->template());
        $checked = templateTransferValidate($json);

        self::assertSame('', $checked['error']);
        self::assertSame('kursovyj-lending', $checked['payload']['slug']);
        self::assertSame('Лендинг курса', $checked['payload']['title']);
        self::assertSame('landing', $checked['payload']['layout']);
        self::assertCount(2, $checked['payload']['sections']);
        self::assertSame('hero', $checked['payload']['sections'][0]['kind']);
    }

    public function testЧужойФайлОтклоняется(): void
    {
        $notJson = templateTransferValidate('не json');
        self::assertNotSame('', $notJson['error']);

        $wrongFormat = templateTransferValidate((string) json_encode(['format' => 'cms-theme', 'sections' => []]));
        self::assertStringContainsString('cms-template', $wrongFormat['error']);

        $noSections = templateTransferValidate((string) json_encode(['format' => 'cms-template', 'title' => 'Пусто', 'sections' => []]));
        self::assertNotSame('', $noSections['error']);
    }

    public function testНеизвестныйВидБлокаИПереборБлоковОтклоняются(): void
    {
        $unknown = $this->template();
        $unknown['sections'] = [['kind' => 'chuzhoj-vid', 'title' => 'Нет такого']];
        $checked = templateTransferValidate(templateTransferJson($unknown));
        self::assertNotSame('', $checked['error']);

        $many = $this->template();
        $many['sections'] = array_fill(0, PAGES_SECTIONS_LIMIT + 1, ['kind' => 'prose', 'title' => 'Блок']);
        $checked = templateTransferValidate(templateTransferJson($many));
        self::assertNotSame('', $checked['error']);
    }

    public function testНегодныйМакетЗаменяетсяСтандартным(): void
    {
        $broken = $this->template();
        $broken['layout'] = 'nesushchestvuyushchij';
        $checked = templateTransferValidate(templateTransferJson($broken));

        self::assertSame('', $checked['error']);
        // Неизвестный макет — не повод отклонять шаблон: оформление страницы важнее одного поля,
        // но и применить его как есть нельзя — получился бы каркас без шапки на весь сайт.
        self::assertSame(PAGE_LAYOUT_DEFAULT, $checked['payload']['layout']);
    }

    public function testЛишниеКлючиБлокаНеПереносятся(): void
    {
        $withJunk = $this->template();
        $withJunk['sections'] = [[
            'kind' => 'prose',
            'title' => 'Текст',
            'id' => 'podstavlennyj-id',
            'page_id' => 'chuzhaya-stranica',
            'created_at' => '2026-01-01 00:00:00',
        ]];
        $checked = templateTransferValidate(templateTransferJson($withJunk));

        self::assertSame('', $checked['error']);
        $section = $checked['payload']['sections'][0];
        // Идентификаторы и даты принадлежат странице-источнику: перенос их не несёт, иначе
        // ввоз на другом сайте столкнулся бы с чужими ключами.
        self::assertArrayNotHasKey('id', $section);
        self::assertArrayNotHasKey('page_id', $section);
        self::assertArrayNotHasKey('created_at', $section);
    }

    public function testИмяФайлаБезопасно(): void
    {
        self::assertSame('template-kursovyj-lending.json', templateTransferFilename('kursovyj-lending'));
        self::assertSame('template-export.json', templateTransferFilename('../../etc/passwd'));
    }
}
