<?php

declare(strict_types=1);

namespace Cms\Tests\http;

use Cms\Tests\TestDb;
use PHPUnit\Framework\TestCase;

/**
 * Автомобильные поля через HTTP: форма товара и объявления, сохранение, публичные
 * страницы и фильтры подбора.
 */
final class AutoFieldsHttpTest extends TestCase
{
    private const EDITOR_EMAIL = 'editor-auto@school.dev';
    private const EDITOR_PASSWORD = 'password-editor-1';
    private const SELLER_EMAIL = 'seller-auto@example.ru';
    private const SELLER_PASSWORD = 'password-seller-1';

    private static string $commerceCategoryId = '';
    private static string $classifiedsRootId = '';
    private static string $classifiedsChildId = '';

    public static function setUpBeforeClass(): void
    {
        TestDb::reset();
        TestDb::clearTable('user');
        $commerce = installApp('commerce');
        $classifieds = installApp('classifieds');

        if (($commerce['ok'] ?? false) !== true || ($classifieds['ok'] ?? false) !== true) {
            self::fail('Не удалось установить приложения для HTTP-теста.');
        }

        $moment = utcStamp(nowUtc());
        self::$commerceCategoryId = newId();
        insert('commerce_category', [
            'id' => self::$commerceCategoryId,
            'slug' => 'zapchasti',
            'title' => 'Автозапчасти',
            'order_index' => 0,
            'visible' => 1,
            'created_at' => $moment,
            'updated_at' => $moment,
        ]);

        self::$classifiedsRootId = newId();
        insert('classifieds_category', [
            'id' => self::$classifiedsRootId,
            'parent_id' => null,
            'slug' => 'avto',
            'title' => 'Авто',
            'order_index' => 0,
            'visible' => 1,
            'created_at' => $moment,
            'updated_at' => $moment,
        ]);
        self::$classifiedsChildId = newId();
        insert('classifieds_category', [
            'id' => self::$classifiedsChildId,
            'parent_id' => self::$classifiedsRootId,
            'slug' => 'avto-legkovye',
            'title' => 'Легковые автомобили',
            'order_index' => 0,
            'visible' => 1,
            'created_at' => $moment,
            'updated_at' => $moment,
        ]);

        TestDb::seedUser(self::EDITOR_EMAIL, self::EDITOR_PASSWORD, 'editor');
        TestDb::seedUser(self::SELLER_EMAIL, self::SELLER_PASSWORD, 'seller');

        Kernel::start();
    }

    public static function tearDownAfterClass(): void
    {
        Kernel::stop();
    }

    protected function setUp(): void
    {
        Kernel::freshCookies();
        run('DELETE FROM ' . t('login_attempt'));
    }

    private function token(string $body): string
    {
        preg_match('/name="_token" value="([^"]+)"/', $body, $matches);

        return $matches[1] ?? '';
    }

    private function login(string $email, string $password): void
    {
        $form = Kernel::get('/login');
        $response = Kernel::post('/login', [
            '_token' => $this->token($form['body']),
            'email' => $email,
            'password' => $password,
        ]);
        self::assertSame(302, $response['status']);
    }

    public function testAutoPartCreatedInAdminIsShownAndFoundInShop(): void
    {
        $this->login(self::EDITOR_EMAIL, self::EDITOR_PASSWORD);
        $form = Kernel::get('/commerce/admin/products/new');

        self::assertSame(200, $form['status']);
        self::assertStringContainsString('name="oem"', $form['body']);
        self::assertStringContainsString('data-collapse-id="product-auto"', $form['body'], 'Автомобильные поля товара сворачиваются');
        self::assertStringContainsString('src="/assets/js/admin-collapse.js"', $form['body'], 'Состояние блоков запоминает скрипт');
        self::assertStringContainsString('name="part_condition"', $form['body']);
        self::assertStringContainsString('name="car_make"', $form['body']);
        self::assertStringContainsString('name="fitment_notes"', $form['body']);

        $saved = Kernel::post('/commerce/admin/products/new', [
            '_token' => $this->token($form['body']),
            'title' => 'Тормозные колодки передние',
            'slug' => 'kolodki-camry',
            'sku' => 'BRK-CAMRY-1',
            'lead_text' => 'Колодки на переднюю ось.',
            'cover' => '',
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
            'categories' => [self::$commerceCategoryId],
        ]);

        self::assertSame(302, $saved['status']);
        self::assertSame('1', (string) value(
            'SELECT COUNT(*) FROM ' . t('commerce_product') . ' WHERE slug = ? AND oem = ? AND car_model = ?',
            ['kolodki-camry', '04465-0K290', 'Camry']
        ));

        $product = Kernel::get('/shop/kolodki-camry');
        self::assertSame(200, $product['status']);
        self::assertStringContainsString('04465-0K290', $product['body']);
        self::assertStringContainsString('Toyota Camry', $product['body']);
        self::assertStringContainsString('2018–2025', $product['body']);
        self::assertStringContainsString('12 мес.', $product['body']);
        self::assertStringContainsString('Передняя ось, без датчика износа', $product['body']);

        $search = Kernel::get('/shop?q=04465');
        self::assertSame(200, $search['status']);
        self::assertStringContainsString('Тормозные колодки передние', $search['body']);
    }

    public function testCarListingFormSavesAutoFieldsAndFiltersWork(): void
    {
        $this->login(self::SELLER_EMAIL, self::SELLER_PASSWORD);
        $form = Kernel::get('/classifieds/cabinet/new?category=' . rawurlencode(self::$classifiedsChildId));

        self::assertSame(200, $form['status']);
        self::assertStringContainsString('data-collapse-id="listing-auto"', $form['body'], 'Автомобильные поля объявления сворачиваются');
        self::assertStringContainsString('src="/assets/js/admin-collapse.js"', $form['body'], 'Состояние блоков запоминает скрипт');
        foreach (['make', 'model', 'year', 'mileage', 'engine_volume', 'fuel', 'transmission', 'drive', 'body_type', 'condition_type', 'vin', 'seller_type', 'salon_name'] as $field) {
            self::assertStringContainsString('name="' . $field . '"', $form['body'], 'В форме нет поля ' . $field);
        }

        $saved = Kernel::post('/classifieds/cabinet/new', [
            '_token' => $this->token($form['body']),
            'title' => 'Toyota Camry 2021, 2.5',
            'slug' => 'toyota-camry-2021',
            'category' => self::$classifiedsChildId,
            'body' => 'Ухоженный седан, один владелец.',
            'price' => '2500000',
            'location' => 'Москва',
            'status' => 'PUBLISHED',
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
            'seller_type' => 'SALON',
            'salon_name' => 'Аврора',
        ]);

        self::assertSame(302, $saved['status']);
        self::assertSame('1', (string) value(
            'SELECT COUNT(*) FROM ' . t('classifieds_listing') . ' WHERE slug = ? AND status = ? AND make = ? AND vin = ? AND seller_type = ?',
            ['toyota-camry-2021', 'PENDING_REVIEW', 'Toyota', 'XW7BF4FK0PA123456', 'SALON']
        ));

        // Модерация одобряет объявление; для проверки публичной выдачи статус ставим напрямую.
        run(
            'UPDATE ' . t('classifieds_listing') . ' SET status = ?, expires_at = ? WHERE slug = ?',
            ['PUBLISHED', utcStamp(nowUtc()->modify('+30 days')), 'toyota-camry-2021']
        );

        $page = Kernel::get('/classifieds/toyota-camry-2021');
        self::assertSame(200, $page['status']);
        self::assertStringContainsString('Автомобиль', $page['body']);
        self::assertStringContainsString('XW7BF4FK0PA123456', $page['body']);
        self::assertStringContainsString('Автосалон: Аврора', $page['body']);
        self::assertStringContainsString('Возможен обмен', $page['body']);
        self::assertStringContainsString('2,5 л', $page['body']);

        $bySalon = Kernel::get('/classifieds/c/avto?auto%5Bseller_type%5D=SALON');
        self::assertSame(200, $bySalon['status']);
        self::assertStringContainsString('Toyota Camry 2021, 2.5', $bySalon['body']);
        self::assertStringContainsString('name="auto[make]"', $bySalon['body']);

        $byOtherMake = Kernel::get('/classifieds/c/avto?auto%5Bmake%5D=Lada');
        self::assertSame(200, $byOtherMake['status']);
        self::assertStringNotContainsString('Toyota Camry 2021, 2.5', $byOtherMake['body']);

        $search = Kernel::get('/classifieds/search?auto%5Bmake%5D=Toyota');
        self::assertSame(200, $search['status']);
        self::assertStringContainsString('Toyota Camry 2021, 2.5', $search['body']);
    }
}
