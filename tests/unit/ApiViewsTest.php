<?php

declare(strict_types=1);

namespace Cms\Tests\unit;

use PHPUnit\Framework\TestCase;

/**
 * Пользовательское JSON-представление: поле можно убрать из API и задать ему псевдоним.
 * Старые поля без настройки остаются видимыми — представление меняется только явной правкой.
 */
final class ApiViewsTest extends TestCase
{
    public function testНастройкиПредставленияЧитаютсяИзОпцийПоля(): void
    {
        $options = contentFieldOptions([
            'options' => (string) json_encode(['api' => false, 'apiAlias' => 'subject']),
        ]);

        self::assertFalse($options['api']);
        self::assertSame('subject', $options['apiAlias']);
    }

    public function testПоляБезНастройкиОстаютсяВидимыми(): void
    {
        $options = contentFieldOptions(['options' => '{}']);

        self::assertTrue($options['api']);
        self::assertSame('', $options['apiAlias']);
    }

    public function testНеправильныйПсевдонимОтклоняетсяКонструктором(): void
    {
        $plan = contentFieldsPlan([
            'field_label' => ['Поле'],
            'field_key' => ['pole'],
            'field_original' => [''],
            'field_kind' => [CONTENT_FIELD_TEXT],
            'field_required' => ['0'],
            'field_hint' => [''],
            'field_options' => [''],
            'field_api_alias' => ['Плохой ключ'],
        ], [], []);

        self::assertStringContainsString('Псевдоним API', $plan['error']);
    }
}
