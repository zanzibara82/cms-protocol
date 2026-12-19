<?php

declare(strict_types=1);

namespace Cms\Tests\db;

use PHPUnit\Framework\Attributes\Test;

/**
 * Автозапчасти в магазине: проверка полей, хранение, поиск по OEM и применяемости.
 */
final class CommerceAutoPartsTest extends CommerceDbTestCase
{
    /**
     * @param array<string, string> $overrides
     * @return array<string, mixed>
     */
    private static function post(array $overrides = []): array
    {
        return array_merge([
            'title' => 'Тормозные колодки передние, Toyota Camry',
            'slug' => 'kolodki-camry',
            'sku' => 'BRK-CAMRY-1',
            'lead_text' => 'Колодки на переднюю ось.',
            'brand' => 'StopTech',
            'barcode' => '',
            'oem' => '04465-0K290',
            'part_condition' => 'NEW',
            'car_make' => 'Toyota',
            'car_model' => 'Camry',
            'year_from' => '2018',
            'year_to' => '2025',
            'warranty_months' => '12',
            'fitment_notes' => 'Передняя ось, без датчика износа',
            'price_retail' => '5490',
            'price_promo' => '',
            'price_cost' => '',
            'currency' => 'RUB',
            'stock' => '12',
            'status' => 'PUBLISHED',
            'seo_title' => '',
            'seo_description' => '',
            'noindex' => '',
        ], $overrides);
    }

    #[Test]
    public function autoPartFieldsAreValidatedStoredAndFoundBySearch(): void
    {
        $category = self::makeCategory('zapchasti', 'Автозапчасти');
        $check = commerceValidateProduct(
            self::post(),
            '',
            [['id' => $category, 'title' => 'Автозапчасти']],
            static fn (string $slug): bool => false
        );

        self::assertSame([], $check['errors']);
        self::assertSame('04465-0K290', $check['values']['fields']['oem']);
        self::assertSame('NEW', $check['values']['fields']['part_condition']);

        $created = commerceCreateProduct($check['values']);
        self::assertTrue($created['ok'], $created['error']);

        $row = commerceProductById($created['id']);
        self::assertNotNull($row);
        self::assertSame('04465-0K290', (string) $row['oem']);
        self::assertSame('NEW', (string) $row['part_condition']);
        self::assertSame('Toyota', (string) $row['car_make']);
        self::assertSame('Camry', (string) $row['car_model']);
        self::assertSame(2018, (int) $row['year_from']);
        self::assertSame(2025, (int) $row['year_to']);
        self::assertSame(12, (int) $row['warranty_months']);
        self::assertSame('Передняя ось, без датчика износа', (string) $row['fitment_notes']);

        self::assertSame(1, commerceProductList(['q' => '04465', 'published_only' => true])['total']);
        self::assertSame(1, commerceProductList(['q' => 'Camry', 'published_only' => true])['total']);
        self::assertSame(1, commerceProductList(['q' => 'Toyota', 'published_only' => true])['total']);
    }

    #[Test]
    public function invalidAutoPartValuesAreRejectedAndConditionDefaultsToNew(): void
    {
        $category = self::makeCategory('zapchasti', 'Автозапчасти');
        $options = [['id' => $category, 'title' => 'Автозапчасти']];
        $check = commerceValidateProduct(
            self::post([
                'part_condition' => 'BROKEN',
                'year_from' => '2030',
                'year_to' => '2020',
                'warranty_months' => '121',
                'fitment_notes' => str_repeat('а', 256),
            ]),
            '',
            $options,
            static fn (string $slug): bool => false
        );

        self::assertArrayHasKey('part_condition', $check['errors']);
        self::assertArrayHasKey('year_to', $check['errors']);
        self::assertArrayHasKey('warranty_months', $check['errors']);
        self::assertArrayHasKey('fitment_notes', $check['errors']);
        self::assertSame('NEW', $check['values']['fields']['part_condition']);

        $plain = commerceValidateProduct(
            self::post(['slug' => 'prostoy-tovar', 'sku' => 'PLAIN-1', 'oem' => '', 'car_make' => '', 'car_model' => '', 'year_from' => '', 'year_to' => '', 'warranty_months' => '', 'fitment_notes' => '', 'part_condition' => '']),
            '',
            $options,
            static fn (string $slug): bool => false
        );
        self::assertSame([], $plain['errors']);
        self::assertSame('NEW', $plain['values']['fields']['part_condition']);
    }

    #[Test]
    public function productUpdatePersistsAutoPartFields(): void
    {
        $category = self::makeCategory('zapchasti', 'Автозапчасти');
        $options = [['id' => $category, 'title' => 'Автозапчасти']];
        $check = commerceValidateProduct(self::post(), '', $options, static fn (string $slug): bool => false);
        $created = commerceCreateProduct($check['values']);
        self::assertTrue($created['ok'], $created['error']);

        $changed = commerceValidateProduct(
            self::post([
                'slug' => 'kolodki-camry',
                'oem' => '04465-0K291',
                'part_condition' => 'USED',
                'car_model' => 'Camry XV70',
                'year_from' => '2019',
                'year_to' => '2024',
                'warranty_months' => '',
            ]),
            'kolodki-camry',
            $options,
            static fn (string $slug): bool => false,
            $created['id']
        );
        self::assertSame([], $changed['errors']);
        $updated = commerceUpdateProduct($created['id'], $changed['values'], 'kolodki-camry');
        self::assertTrue($updated['ok'], $updated['error']);

        $row = commerceProductById($created['id']);
        self::assertNotNull($row);
        self::assertSame('04465-0K291', (string) $row['oem']);
        self::assertSame('USED', (string) $row['part_condition']);
        self::assertSame('Camry XV70', (string) $row['car_model']);
        self::assertNull($row['warranty_months']);
    }
}
