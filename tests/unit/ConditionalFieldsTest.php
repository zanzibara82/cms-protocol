<?php

declare(strict_types=1);

namespace Cms\Tests\unit;

use PHPUnit\Framework\TestCase;

/**
 * Условная видимость поля: условие читается из опций и проверяется по значениям формы.
 */
final class ConditionalFieldsTest extends TestCase
{
    /** @return array<string, mixed> */
    private function field(string $condition = '', string $value = ''): array
    {
        return [
            'field_key' => 'detali',
            'label' => 'Детали',
            'options' => (string) json_encode(['conditionField' => $condition, 'conditionValue' => $value]),
        ];
    }

    public function testПолеБезУсловияВсегдаВидимо(): void
    {
        self::assertTrue(contentFieldVisible($this->field(), []));
    }

    public function testУсловиеСверяетСтрокуИСписокЗначений(): void
    {
        $field = $this->field('tip', 'да');

        self::assertTrue(contentFieldVisible($field, ['tip' => 'да']));
        self::assertFalse(contentFieldVisible($field, ['tip' => 'нет']));
        self::assertFalse(contentFieldVisible($field, []));
        self::assertTrue(contentFieldVisible($field, ['tip' => ['нет', 'да']]));
    }

    public function testУсловиеНесовпаденияПрячетПоле(): void
    {
        self::assertFalse(contentFieldVisible($this->field('net_polya', 'да'), []));
    }
}
