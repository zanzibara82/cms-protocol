<?php

declare(strict_types=1);

namespace Cms\Tests\unit;

use PHPUnit\Framework\TestCase;

/**
 * Глобальные наборы данных: варианты проверяются при создании и подставляются в поле выбора.
 */
final class DatasetsTest extends TestCase
{
    protected function tearDown(): void
    {
        deleteOption(DATASETS_OPTION);
        optionsReset();
    }

    public function testНаборПроверяетКлючИВарианты(): void
    {
        $good = datasetValidate('goroda', 'Города', "Москва\nКазань\nМосква\n");
        self::assertTrue($good['ok'], $good['error']);
        self::assertSame(['Москва', 'Казань'], $good['items']);

        self::assertFalse(datasetValidate('../bad', 'Вред', 'Вариант')['ok']);
        self::assertFalse(datasetValidate('goroda', '', 'Вариант')['ok']);
        self::assertFalse(datasetValidate('goroda', 'Города', '')['ok']);
    }

    public function testПолеВыбораИспользуетГлобальныйНабор(): void
    {
        $checked = datasetValidate('goroda', 'Города', "Москва\nКазань");
        datasetSave($checked);
        optionsReset();

        self::assertSame(['Москва', 'Казань'], datasetChoices('goroda'));

        $field = [
            'kind' => CONTENT_FIELD_SELECT,
            'options' => (string) json_encode(['choices' => ['Старый'], 'dataset' => 'goroda']),
        ];
        self::assertSame(['Москва', 'Казань'], contentFieldChoices($field));

        self::assertTrue(datasetDelete('goroda'));
        optionsReset();
        self::assertSame([], datasetChoices('goroda'));
    }
}
