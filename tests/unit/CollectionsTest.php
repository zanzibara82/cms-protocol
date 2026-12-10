<?php

declare(strict_types=1);

namespace Cms\Tests\unit;

use PHPUnit\Framework\TestCase;

/**
 * Коллекции: связь родительской записи с дочерними лежит в данных и не требует новой таблицы.
 */
final class CollectionsTest extends TestCase
{
    public function testТипКоллекцииЧитаетсяИзНастроек(): void
    {
        $type = ['settings' => (string) json_encode(['collectionOf' => 'lessons'])];

        self::assertSame('lessons', contentTypeCollectionOf($type));
        self::assertSame('', contentTypeCollectionOf(['settings' => '']));
    }

    public function testСписокДочернихЗаписейЧитаетсяИзДанных(): void
    {
        $entry = ['data' => (string) json_encode(['__children' => ['01a', '01b', 42]])];

        self::assertSame(['01a', '01b', '42'], contentEntryChildren($entry));
        self::assertSame([], contentEntryChildren(['data' => '{}']));
    }
}
