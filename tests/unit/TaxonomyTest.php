<?php

declare(strict_types=1);

namespace Cms\Tests\unit;

use PHPUnit\Framework\TestCase;

/**
 * Таксономия пользовательского типа: словарь терминов хранится в настройках типа,
 * а выбранные slug'ы записи — в её данных.
 */
final class TaxonomyTest extends TestCase
{
    public function testСловарьПринимаетТолькоПравильныеСтроки(): void
    {
        $terms = taxonomyTermsPlan("novosti | Новости\nsport | Спорт\n../bad | Вред\nsport | Повтор\n");

        self::assertSame([
            ['slug' => 'novosti', 'label' => 'Новости'],
            ['slug' => 'sport', 'label' => 'Спорт'],
        ], $terms);
    }

    public function testСловарьИВыборЧитаютсяИзНастроекИДанных(): void
    {
        $type = ['settings' => (string) json_encode([
            'terms' => [['slug' => 'sport', 'label' => 'Спорт']],
        ])];
        $entry = ['data' => (string) json_encode(['__terms' => ['sport', 'нет-в-словаре']])];

        self::assertSame([['slug' => 'sport', 'label' => 'Спорт']], contentTypeTerms($type));
        self::assertSame('sport | Спорт', contentTypeTermsText($type));
        self::assertSame(['sport', 'нет-в-словаре'], contentEntryTermSlugs($entry));
    }
}
