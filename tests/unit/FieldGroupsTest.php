<?php

declare(strict_types=1);

namespace Cms\Tests\unit;

use PHPUnit\Framework\TestCase;

/**
 * Группы полей: подпись группы живёт в опциях поля и не меняет сами значения.
 */
final class FieldGroupsTest extends TestCase
{
    public function testПодписьГруппыЧитаетсяИзОпций(): void
    {
        $field = ['options' => (string) json_encode(['group' => 'Основные сведения'])];

        self::assertSame('Основные сведения', contentFieldOptions($field)['group']);
        self::assertSame('', contentFieldOptions(['options' => ''])['group']);
    }

    public function testКонструкторСохраняетГруппуПоля(): void
    {
        $plan = contentFieldsPlan([
            'field_label' => ['Название'],
            'field_key' => ['name'],
            'field_original' => [''],
            'field_kind' => [CONTENT_FIELD_TEXT],
            'field_required' => ['1'],
            'field_hint' => [''],
            'field_options' => [''],
            'field_group' => ['Основные'],
        ], [], []);

        self::assertSame('', $plan['error']);
        $options = json_decode((string) $plan['rows'][0]['options'], true);
        self::assertSame('Основные', $options['group']);
    }
}
