<?php

declare(strict_types=1);

// Валидаторы магазина: правила здесь, формы их печатают. Каждая проверка возвращает
// человеческую причину отказа, и вместе с formValues() из ядра правило одно:
// отказ сохранения обязан вернуть человеку набранный текст.

/**
 * Путь к картинке товара: от корня сайта (без выхода из каталога) или внешний http(s)-адрес.
 * Пустая строка — картинки нет.
 */
function commerceCoverPath(string $raw): string
{
    $value = trim($raw);

    if ($value === '' || mb_strlen($value) > COMMERCE_COVER_MAX) {
        return '';
    }

    if (preg_match('#[\x00-\x1f\x7f\\\\]#', $value) === 1 || str_starts_with($value, '//')) {
        return '';
    }

    if (str_starts_with($value, '/')) {
        foreach (explode('/', $value) as $segment) {
            if (in_array(strtolower($segment), ['.', '..', '%2e', '%2e%2e'], true)) {
                return '';
            }
        }

        return $value;
    }

    return preg_match('#^https?://[^\s]+$#iu', $value) === 1 ? $value : '';
}

/**
 * Числовые поля товара приходят из формы строками: приём «строка → число» сосредоточен
 * здесь, а контроллер получает уже проверенные значения.
 *
 * Адрес и SKU правимого товара приходят контроллером из строки базы, а не из POST: POST —
 * это ввод человека, служебный идентификатор строки формы не несёт и не обязан.
 *
 * @param array<string, string> $post
 * @param list<array{id: string, title: string}> $categoryOptions
 * @param callable(string): bool $slugTaken
 * @param string $currentId идентификатор правимого товара; при создании — ''
 * @return array{errors: array<string, string>, values: array<string, mixed>, slug_error: string}
 */
function commerceValidateProduct(array $post, string $currentSlug, array $categoryOptions, callable $slugTaken, string $currentId = ''): array
{
    $errors = [];
    $coverRaw = trim((string) ($post['cover'] ?? ''));
    $fields = [
        'title' => str_replace("\r", '', trim((string) ($post['title'] ?? ''))),
        'slug' => trim((string) ($post['slug'] ?? '')),
        'sku' => trim((string) ($post['sku'] ?? '')),
        'lead_text' => str_replace("\r", '', trim((string) ($post['lead_text'] ?? ''))),
        'cover' => commerceCoverPath($coverRaw),
        'brand' => trim((string) ($post['brand'] ?? '')),
        'barcode' => trim((string) ($post['barcode'] ?? '')),
        'oem' => trim((string) ($post['oem'] ?? '')),
        'part_condition' => strtoupper(trim((string) ($post['part_condition'] ?? ''))),
        'car_make' => trim((string) ($post['car_make'] ?? '')),
        'car_model' => trim((string) ($post['car_model'] ?? '')),
        'year_from' => trim((string) ($post['year_from'] ?? '')),
        'year_to' => trim((string) ($post['year_to'] ?? '')),
        'warranty_months' => trim((string) ($post['warranty_months'] ?? '')),
        'fitment_notes' => trim((string) ($post['fitment_notes'] ?? '')),
        'price_retail' => trim((string) ($post['price_retail'] ?? '')),
        'price_promo' => trim((string) ($post['price_promo'] ?? '')),
        'price_cost' => trim((string) ($post['price_cost'] ?? '')),
        'currency' => strtoupper(trim((string) ($post['currency'] ?? ''))),
        'stock' => trim((string) ($post['stock'] ?? '')),
        'status' => strtoupper(trim((string) ($post['status'] ?? ''))),
        'seo_title' => trim((string) ($post['seo_title'] ?? '')),
        'seo_description' => trim((string) ($post['seo_description'] ?? '')),
        'noindex' => isOn($post['noindex'] ?? '') ? '1' : '0',
    ];

    if ($fields['title'] === '') {
        $errors['title'] = 'Укажите название товара.';
    } elseif (mb_strlen($fields['title']) > COMMERCE_TITLE_MAX) {
        $errors['title'] = 'Название не длиннее ' . COMMERCE_TITLE_MAX . ' символов.';
    }

    if ($fields['sku'] === '') {
        $errors['sku'] = 'Укажите артикул (SKU) — по нему товар ищут и учитывают.';
    } elseif (mb_strlen($fields['sku']) > COMMERCE_SKU_MAX) {
        $errors['sku'] = 'Артикул не длиннее ' . COMMERCE_SKU_MAX . ' символов.';
    }

    $skuSeen = $fields['sku'] === ''
        ? null
        : one(
            'SELECT id FROM ' . t('commerce_product') . ' WHERE sku = ?',
            [$fields['sku']]
        );
    // Свой SKU собственной строки не создаёт: правка товара с неизменным артикулом обязана
    // проходить, как и правка с неизменным адресом ($currentSlug выше по коду).
    if ($skuSeen !== null && $currentId !== (string) $skuSeen['id']) {
        $errors['sku'] = 'Такой артикул уже занят другим товаром.';
    }

    if ($fields['currency'] === '') {
        $fields['currency'] = COMMERCE_CURRENCY_DEFAULT;
    }
    if (!in_array($fields['currency'], COMMERCE_CURRENCIES, true)) {
        $errors['currency'] = 'Валюта выбирается из списка.';
    }

    $prices = [];
    foreach (['price_retail' => 'Укажите цену товара.', 'price_promo' => 'Промо-цена не разобрана.', 'price_cost' => 'Себестоимость не разобрана.'] as $priceField => $emptyMessage) {
        $raw = $fields[$priceField];
        if ($priceField !== 'price_retail' && $raw === '') {
            $prices[$priceField] = null;

            continue;
        }

        if ($raw === '' || !preg_match('/^\d+([.,]\d{1,2})?$/', str_replace(' ', '', $raw))) {
            $errors[$priceField] = $emptyMessage;

            continue;
        }

        $amount = (float) str_replace(',', '.', str_replace(' ', '', $raw));
        if ($amount <= 0 || $amount > COMMERCE_PRICE_MAX) {
            $errors[$priceField] = 'Цена должна быть больше нуля и не выше ' . number_format(COMMERCE_PRICE_MAX, 2, ',', ' ') . '.';

            continue;
        }

        $prices[$priceField] = $amount;
    }

    if (isset($prices['price_retail']) && isset($prices['price_promo'])
        && $prices['price_promo'] >= $prices['price_retail']) {
        $errors['price_promo'] = 'Промо-цена должна быть ниже обычной.';
    }

    if ($fields['status'] !== '' && !in_array($fields['status'], COMMERCE_PRODUCT_STATUSES, true)) {
        $errors['status'] = 'Статус выбирается из списка.';
    }
    if ($fields['status'] === '') {
        $fields['status'] = 'DRAFT';
    }

    $stock = (int) $fields['stock'];
    if ($fields['stock'] !== '' && ($stock < 0 || $stock > COMMERCE_QTY_MAX)) {
        $errors['stock'] = 'Остаток — целое число от 0 до ' . COMMERCE_QTY_MAX . '.';
    }

    if (mb_strlen($fields['brand']) > 120) {
        $errors['brand'] = 'Наименование бренда не длиннее 120 символов.';
    }
    if (mb_strlen($fields['barcode']) > 64) {
        $errors['barcode'] = 'Штрихкод не длиннее 64 символов.';
    }

    // Поля автозапчасти: необязательные, но заполненные значения проверяются по границам.
    if ($fields['part_condition'] === '') {
        $fields['part_condition'] = 'NEW';
    }
    if (!in_array($fields['part_condition'], COMMERCE_PART_CONDITIONS, true)) {
        $errors['part_condition'] = 'Состояние запчасти — выберите «Новый» или «Б/у».';
        $fields['part_condition'] = 'NEW';
    }
    if (mb_strlen($fields['oem']) > COMMERCE_OEM_MAX) {
        $errors['oem'] = 'OEM-номер не длиннее ' . COMMERCE_OEM_MAX . ' символов.';
    }
    if (mb_strlen($fields['car_make']) > COMMERCE_CAR_MAKE_MAX) {
        $errors['car_make'] = 'Марка автомобиля не длиннее ' . COMMERCE_CAR_MAKE_MAX . ' символов.';
    }
    if (mb_strlen($fields['car_model']) > COMMERCE_CAR_MODEL_MAX) {
        $errors['car_model'] = 'Модель автомобиля не длиннее ' . COMMERCE_CAR_MODEL_MAX . ' символов.';
    }
    if (mb_strlen($fields['fitment_notes']) > COMMERCE_FITMENT_MAX) {
        $errors['fitment_notes'] = 'Примечание по применяемости не длиннее ' . COMMERCE_FITMENT_MAX . ' символов.';
    }

    $years = [];
    foreach (['year_from' => 'Год выпуска «от»', 'year_to' => 'Год выпуска «до»'] as $yearField => $yearLabel) {
        $raw = $fields[$yearField];

        if ($raw === '') {
            $years[$yearField] = null;

            continue;
        }

        if (preg_match('/^\d{4}$/', $raw) !== 1 || (int) $raw < COMMERCE_AUTO_YEAR_MIN || (int) $raw > COMMERCE_AUTO_YEAR_MAX) {
            $errors[$yearField] = $yearLabel . ' — четыре цифры от ' . COMMERCE_AUTO_YEAR_MIN . ' до ' . COMMERCE_AUTO_YEAR_MAX . '.';
            $years[$yearField] = null;

            continue;
        }

        $years[$yearField] = (int) $raw;
    }

    if ($years['year_from'] !== null && $years['year_to'] !== null && $years['year_from'] > $years['year_to']) {
        $errors['year_to'] = 'Год «до» не может быть меньше года «от».';
    }

    if ($fields['warranty_months'] !== '') {
        if (preg_match('/^\d{1,3}$/', $fields['warranty_months']) !== 1
            || (int) $fields['warranty_months'] > COMMERCE_WARRANTY_MAX_MONTHS) {
            $errors['warranty_months'] = 'Гарантия — целое число месяцев от 0 до ' . COMMERCE_WARRANTY_MAX_MONTHS . '.';
        }
    }

    if (mb_strlen($fields['lead_text']) > COMMERCE_LEAD_MAX) {
        $errors['lead_text'] = 'Краткое описание не длиннее ' . COMMERCE_LEAD_MAX . ' символов.';
    }
    if ($coverRaw !== '' && mb_strlen($coverRaw) > COMMERCE_COVER_MAX) {
        $errors['cover'] = 'Путь к картинке не длиннее ' . COMMERCE_COVER_MAX . ' символов.';
    } elseif ($coverRaw !== '' && $fields['cover'] === '') {
        $errors['cover'] = 'Путь к картинке — от корня сайта, например /uploads/images/…, или адрес http(s)://.';
    }
    if (mb_strlen($fields['seo_title']) > 120) {
        $errors['seo_title'] = 'SEO-заголовок не длиннее 120 символов.';
    }
    if (mb_strlen($fields['seo_description']) > 300) {
        $errors['seo_description'] = 'SEO-описание не длиннее 300 символов.';
    }

    // Абзацы описания приходят параллельными полями формы body_title[] и body_text[].
    $body = [];
    $bodyTitles = array_slice((array) ($post['body_title'] ?? []), 0, 64);
    $bodyTexts = array_slice((array) ($post['body_text'] ?? []), 0, 64);
    foreach ($bodyTexts as $i => $text) {
        $text = str_replace("\r", '', trim((string) $text));
        $heading = trim((string) ($bodyTitles[$i] ?? ''));
        if ($text === '' && $heading === '') {
            continue;
        }
        if (mb_strlen($text) > 20000 || mb_strlen($heading) > 120) {
            $errors['body'] = 'Абзац описания слишком длинный.';

            break;
        }
        $body[] = ['title' => $heading, 'text' => $text];
    }

    $plan = commerceSlugPlan(
        $fields['slug'],
        $fields['title'],
        static function (string $candidate) use ($slugTaken, $currentSlug): bool {
            return $candidate === $currentSlug ? false : $slugTaken($candidate);
        },
        'product'
    );
    if ($plan['error'] !== '') {
        $errors['slug'] = $plan['error'];
    }

    $categories = [];
    $known = [];
    foreach ($categoryOptions as $option) {
        $known[(string) $option['id']] = true;
    }
    $chosen = (array) ($post['categories'] ?? []);
    foreach (array_slice($chosen, 0, 12) as $categoryId) {
        $categoryId = (string) $categoryId;
        if (isset($known[$categoryId])) {
            $categories[] = $categoryId;
        }
    }

    return [
        'errors' => $errors,
        'values' => [
            'fields' => $fields,
            'prices' => $prices,
            'stock' => $stock,
            'body' => $body,
            'slug' => $plan['slug'],
            'categories' => $categories,
        ],
        'slug_error' => $plan['error'],
    ];
}

/**
 * Данные гостевого заказа с витрины. Сплошной trim, границы длины и один формат e-mail:
 * от имени человека зависит доставка счёта, а не внутренние дела базы.
 *
 * @param array<string, string> $post
 * @return array{errors: array<string, string>, values: array<string, string>}
 */
function commerceValidateCheckout(array $post): array
{
    $errors = [];
    $getField = static function (string $key) use ($post): string {
        return str_replace("\r", '', trim((string) ($post[$key] ?? '')));
    };

    $name = $getField('customer_name');
    $email = $getField('customer_email');
    $phone = $getField('customer_phone');
    $address = $getField('address');
    $comment = $getField('comment');

    if ($name === '') {
        $errors['customer_name'] = 'Укажите имя — как к вам обратиться.';
    } elseif (mb_strlen($name) > COMMERCE_NAME_MAX) {
        $errors['customer_name'] = 'Имя не длиннее ' . COMMERCE_NAME_MAX . ' символов.';
    }

    if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || mb_strlen($email) > COMMERCE_EMAIL_MAX) {
        $errors['customer_email'] = 'Укажите корректный e-mail — на него придёт подтверждение.';
    }

    if ($phone !== '' && mb_strlen($phone) > COMMERCE_PHONE_MAX) {
        $errors['customer_phone'] = 'Телефон не длиннее ' . COMMERCE_PHONE_MAX . ' символов.';
    }

    if (mb_strlen($address) > COMMERCE_ADDRESS_MAX) {
        $errors['address'] = 'Адрес доставки не длиннее ' . COMMERCE_ADDRESS_MAX . ' символов.';
    }

    if (mb_strlen($comment) > COMMERCE_ORDER_COMMENT_MAX) {
        $errors['comment'] = 'Комментарий не длиннее ' . COMMERCE_ORDER_COMMENT_MAX . ' символов.';
    }

    return [
        'errors' => $errors,
        'values' => [
            'customer_name' => $name,
            'customer_email' => $email,
            'customer_phone' => $phone,
            'address' => $address,
            'comment' => $comment,
        ],
    ];
}

/**
 * Гостевой вход к заказу: номер — целое число больше нуля (можно набрать с «№» и
 * пробелами, как в письме), e-mail — корректный адрес. Совпадение с базой — дело
 * вызывающей стороны.
 *
 * @param array<string, string> $post
 * @return array{errors: array<string, string>, values: array{number: string, customer_email: string}}
 */
function commerceValidateLookup(array $post): array
{
    $errors = [];

    $number = trim((string) str_replace(
        ["\r", "\n", '№', ' '],
        ['', '', '', ''],
        (string) ($post['number'] ?? '')
    ));
    $email = trim((string) ($post['customer_email'] ?? ''));

    if ($number === '' || ctype_digit($number) === false || (int) $number <= 0) {
        $errors['number'] = 'Номер заказа — целое число из письма о заказе.';
    }

    if ($email === '' || filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
        $errors['customer_email'] = 'Укажите e-mail — тот же, что содержит письмо о заказе.';
    }

    return [
        'errors' => $errors,
        'values' => ['number' => $number, 'customer_email' => $email],
    ];
}

/**
 * Рубрики магазина. Своё правило заголовка: он несет адрес страницы и печатается в
 * хлебных крошках, поэтому пустой или безразмерный заголовок недопустим.
 *
 * @param array<string, string> $post
 * @param callable(string): bool $slugTaken
 * @return array{errors: array<string, string>, values: array<string, mixed>}
 */
function commerceValidateCategory(array $post, string $currentSlug, callable $slugTaken, int $nextOrderIndex): array
{
    $errors = [];
    $title = trim((string) ($post['title'] ?? ''));
    $typoSlug = trim((string) ($post['slug'] ?? ''));

    if ($title === '') {
        $errors['title'] = 'Укажите название рубрики.';
    } elseif (mb_strlen($title) > 120) {
        $errors['title'] = 'Название не длиннее 120 символов.';
    }

    $plan = commerceSlugPlan(
        $typoSlug,
        $title,
        static function (string $candidate) use ($slugTaken, $currentSlug): bool {
            return $candidate === $currentSlug ? false : $slugTaken($candidate);
        },
        'category'
    );
    if ($plan['error'] !== '') {
        $errors['slug'] = $plan['error'];
    }

    return [
        'errors' => $errors,
        'values' => [
            'title' => $title,
            'slug' => $plan['slug'],
            'order_index' => $nextOrderIndex,
        ],
    ];
}
