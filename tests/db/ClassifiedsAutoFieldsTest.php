<?php

declare(strict_types=1);

namespace Cms\Tests\db;

use PHPUnit\Framework\Attributes\Test;

/**
 * Автомобильные поля объявлений доски: проверка, хранение, копирование, поиск и фильтры.
 */
final class ClassifiedsAutoFieldsTest extends ClassifiedsDbTestCase
{
    /**
     * @param array<string, string> $overrides
     * @return array<string, string>
     */
    private static function post(string $category, array $overrides = []): array
    {
        return array_merge([
            'title' => 'Toyota Camry 2021, 2.5',
            'slug' => '',
            'category' => $category,
            'body' => 'Ухоженный седан, один владелец.',
            'price' => '2500000',
            'negotiable' => '',
            'location' => 'Москва',
            'status' => 'DRAFT',
            'seo_title' => '',
            'seo_description' => '',
            'noindex' => '',
            'views_public' => '1',
            'make' => 'Toyota',
            'model' => 'Camry',
            'year' => '2021',
            'mileage' => '35000',
            'engine_volume' => '2.5',
            'engine_power' => '181',
            'fuel' => 'Бензин',
            'transmission' => 'Автомат',
            'drive' => 'Передний',
            'body_type' => 'Седан',
            'color' => 'Чёрный',
            'condition_type' => 'USED',
            'owners_count' => '1',
            'vin' => 'XW7BF4FK0PA123456',
            'exchange' => '1',
            'seller_type' => 'PRIVATE',
            'salon_name' => '',
        ], $overrides);
    }

    #[Test]
    public function vehicleFieldsAreValidatedStoredCopiedAndSearchable(): void
    {
        $seller = self::makeSeller();
        $category = self::makeCategory('avto', 'Авто');
        $check = classifiedsValidateListing(self::post($category, ['slug' => 'camry-2021', 'status' => 'PUBLISHED']));
        self::assertSame([], $check['errors']);
        self::assertSame(2021, $check['values']['year']);
        self::assertSame(35000, $check['values']['mileage']);
        self::assertSame(2.5, $check['values']['engine_volume']);
        self::assertSame(1, $check['values']['exchange']);

        $created = classifiedsCreateListing($seller, $check['values']);
        self::assertTrue($created['ok'], $created['error']);

        $listing = classifiedsListingById($created['id']);
        self::assertNotNull($listing);
        self::assertSame('Toyota', $listing['make']);
        self::assertSame('Camry', $listing['model']);
        self::assertSame(2021, $listing['year']);
        self::assertSame(35000, $listing['mileage']);
        self::assertSame(2.5, $listing['engine_volume']);
        self::assertSame(181, $listing['engine_power']);
        self::assertSame('Бензин', $listing['fuel']);
        self::assertSame('Автомат', $listing['transmission']);
        self::assertSame('Передний', $listing['drive']);
        self::assertSame('Седан', $listing['body_type']);
        self::assertSame('USED', $listing['condition_type']);
        self::assertTrue($listing['exchange']);
        self::assertSame('PRIVATE', $listing['seller_type']);
        self::assertSame('XW7BF4FK0PA123456', $listing['vin']);

        self::assertCount(1, classifiedsListingFeed(['q' => 'Camry'], 1)['rows']);
        self::assertCount(1, classifiedsListingFeed(['q' => 'XW7BF4FK0PA123456'], 1)['rows']);
        self::assertCount(1, classifiedsListingFeed(['auto' => ['make' => 'Toyota', 'year_from' => '2020', 'year_to' => '2022']], 1)['rows']);

        $clone = classifiedsListingClone($created['id'], $seller);
        self::assertTrue($clone['ok'], $clone['error']);
        $cloned = classifiedsListingById($clone['id']);
        self::assertNotNull($cloned);
        self::assertSame('Toyota', $cloned['make']);
        self::assertSame(35000, $cloned['mileage']);
        self::assertSame('XW7BF4FK0PA123456', $cloned['vin']);
        self::assertTrue($cloned['exchange']);
    }

    #[Test]
    public function invalidVehicleFieldsAreRejected(): void
    {
        $category = self::makeCategory('avto', 'Авто');
        $check = classifiedsValidateListing(self::post($category, [
            'year' => '1800',
            'mileage' => '-10',
            'engine_volume' => '25',
            'engine_power' => '0',
            'fuel' => 'Вода',
            'transmission' => 'Нет',
            'drive' => 'Левый',
            'body_type' => 'Дирижабль',
            'condition_type' => 'BROKEN',
            'owners_count' => '25',
            'vin' => 'XW7BF4FK0PA12345O',
            'seller_type' => 'BROKEN',
            'salon_name' => '',
        ]));

        foreach ([
            'year', 'mileage', 'engine_volume', 'engine_power', 'fuel', 'transmission', 'drive',
            'body_type', 'condition_type', 'owners_count', 'vin', 'seller_type',
        ] as $key) {
            self::assertArrayHasKey($key, $check['errors'], 'Ошибка должна быть у поля ' . $key);
        }

        $salon = classifiedsValidateListing(self::post($category, ['seller_type' => 'SALON', 'salon_name' => '']));
        self::assertArrayHasKey('salon_name', $salon['errors']);

        $private = classifiedsValidateListing(self::post($category, ['seller_type' => 'PRIVATE', 'salon_name' => 'Лишнее']));
        self::assertSame('', $private['values']['salon_name']);
    }

    #[Test]
    public function feedFiltersByAutoParametersAndKeepsThemInUrl(): void
    {
        $seller = self::makeSeller();
        $salon = self::makeSeller('salon@example.ru');
        $category = self::makeCategory('avto', 'Авто');

        foreach ([
            ['title' => 'Toyota Camry 2021', 'slug' => 'camry', 'make' => 'Toyota', 'model' => 'Camry', 'year' => '2021', 'mileage' => '35000', 'price' => '2500000', 'transmission' => 'Автомат', 'fuel' => 'Бензин', 'body_type' => 'Седан', 'seller_type' => 'PRIVATE', 'owner' => $seller],
            ['title' => 'Geely Monjaro 2023', 'slug' => 'monjaro', 'make' => 'Geely', 'model' => 'Monjaro', 'year' => '2023', 'mileage' => '12000', 'price' => '3900000', 'transmission' => 'Автомат', 'fuel' => 'Бензин', 'body_type' => 'Кроссовер', 'seller_type' => 'SALON', 'salon_name' => 'Аврора', 'owner' => $salon],
            ['title' => 'Lada Granta 2018', 'slug' => 'granta', 'make' => 'Lada', 'model' => 'Granta', 'year' => '2018', 'mileage' => '90000', 'price' => '700000', 'transmission' => 'Механика', 'fuel' => 'Бензин', 'body_type' => 'Седан', 'seller_type' => 'PRIVATE', 'owner' => $seller],
        ] as $row) {
            $owner = (string) $row['owner'];
            unset($row['owner']);
            $post = self::post($category, array_map('strval', $row) + ['status' => 'PUBLISHED']);
            $check = classifiedsValidateListing($post);
            self::assertSame([], $check['errors']);
            $created = classifiedsCreateListing($owner, $check['values']);
            self::assertTrue($created['ok'], $created['error']);
        }

        self::assertSame(['camry'], array_column(
            classifiedsListingFeed(['auto' => ['make' => 'Toyota', 'model' => 'Camry']], 1)['rows'],
            'slug'
        ));
        self::assertSame(['monjaro'], array_column(
            classifiedsListingFeed(['auto' => ['make' => 'Geely']], 1)['rows'],
            'slug'
        ));
        self::assertSame(['monjaro'], array_column(
            classifiedsListingFeed(['auto' => ['price_min' => '3000000']], 1)['rows'],
            'slug'
        ));
        self::assertEqualsCanonicalizing(['camry', 'monjaro'], array_column(
            classifiedsListingFeed(['auto' => ['mileage_max' => '40000']], 1)['rows'],
            'slug'
        ));
        self::assertSame(['camry'], array_column(
            classifiedsListingFeed(['auto' => ['body_type' => 'Седан', 'transmission' => 'Автомат']], 1)['rows'],
            'slug'
        ));
        self::assertSame(['granta'], array_column(
            classifiedsListingFeed(['auto' => ['transmission' => 'Механика']], 1)['rows'],
            'slug'
        ));
        self::assertSame(['monjaro'], array_column(
            classifiedsListingFeed(['auto' => ['seller_type' => 'SALON']], 1)['rows'],
            'slug'
        ));

        $state = classifiedsFeedState(['auto' => ['make' => 'Toyota', 'seller_type' => 'SALON', 'fuel' => 'Вода']]);
        self::assertSame(['make' => 'Toyota', 'seller_type' => 'SALON'], $state['auto']);
        $url = classifiedsFeedUrl('/classifieds/c/avto', $state, 2);
        self::assertStringContainsString('auto%5Bmake%5D=Toyota', $url);
        self::assertStringContainsString('auto%5Bseller_type%5D=SALON', $url);
        self::assertStringNotContainsString('fuel', $url);
    }
}
