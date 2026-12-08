<?php

declare(strict_types=1);

namespace Cms\Tests\unit;

use PHPUnit\Framework\TestCase;

/**
 * Повторяемое поле: несколько значений одного простого вида хранятся списком,
 * а чужие форматы и длинные списки отклоняются до записи.
 */
final class RepeatableFieldsTest extends TestCase
{
    /** @return array<string, mixed> */
    private function field(string $kind = CONTENT_FIELD_TEXT, bool $repeatable = true): array
    {
        return [
            'field_key' => 'tegi',
            'kind' => $kind,
            'label' => 'Теги',
            'required' => 0,
            'options' => (string) json_encode(['choices' => [], 'types' => [], 'repeatable' => $repeatable]),
        ];
    }

    public function testФлагЧитаетсяИзОпцийПоля(): void
    {
        self::assertTrue(contentFieldOptions($this->field())['repeatable']);
        self::assertFalse(contentFieldOptions($this->field(CONTENT_FIELD_TEXT, false))['repeatable']);
    }

    public function testЗначенияПринимаютсяСпискомИПроверяютсяПоКаждойСтроке(): void
    {
        $result = contentEntryInput([$this->field()], [
            'fields' => ['tegi' => ['Первый', ' Второй ', '', 'Третий']],
        ]);

        self::assertSame(['Первый', 'Второй', 'Третий'], $result['data']['tegi']);
        self::assertSame([], $result['errors']);
    }

    public function testОбязательноеПолеБезЗначенийДаётОшибку(): void
    {
        $field = $this->field();
        $field['required'] = 1;

        $result = contentEntryInput([$field], ['fields' => ['tegi' => ['', '']]]);

        self::assertSame([], $result['data']['tegi']);
        self::assertStringContainsString('заполните хотя бы одну строку', $result['errors']['tegi']);
    }

    public function testСлишкомДлинныйСписокОтклоняется(): void
    {
        $rows = array_fill(0, CONTENT_REPEAT_ROWS + 1, 'строка');

        $result = contentEntryInput([$this->field()], ['fields' => ['tegi' => $rows]]);

        self::assertStringContainsString('больше ' . CONTENT_REPEAT_ROWS . ' строк', $result['errors']['tegi']);
    }

    public function testЧтениеЗаписиСохраняетСписокИОтбрасываетВложенныеМассивы(): void
    {
        $data = contentEntryData([
            'data' => (string) json_encode([
                'tegi' => ['А', 'Б'],
                'bio' => 'Текст',
                'lyuhoe' => [['вложенный']],
            ]),
        ]);

        self::assertSame(['А', 'Б'], $data['tegi']);
        self::assertSame('Текст', $data['bio']);
        self::assertArrayNotHasKey('lyuhoe', $data);
    }
}
