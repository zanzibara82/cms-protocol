<?php

declare(strict_types=1);

/**
 * Форма товара: создание и правка. Отказ сохранения возвращает набранное.
 *
 * @var string $nav
 * @var string $notice
 * @var string $alertTitle
 * @var string $alertReason
 * @var string $mode
 * @var array<string, mixed>|null $product
 * @var array<string, string> $form
 * @var array<string, string> $errors
 * @var array<string, mixed> $values
 * @var list<array{id: string, slug: string, title: string, order_index: int}> $categories
 * @var list<string> $chosen
 * @var list<array{id: string, slug: string, label: string, type: string, unit: ?string, choices: list<string>, value: string}> $attributes
 * @var list<array{title: string, text: string}> $formBody
 * @var string $heading
 */
$isEdit = $mode === 'edit';
$action = $isEdit
    ? '/commerce/admin/products/' . rawurlencode((string) ($product['id'] ?? ''))
    : '/commerce/admin/products/new';
$cancel = $isEdit ? $action : '/commerce/admin/products';

/**
 * Значение поля: при отказе — введённое, при открытии — из строки базы.
 *
 * @param string $field
 */
$value = static function (string $field) use ($isEdit, $product, $form): string {
    if ((string) ($form[$field] ?? '') !== '') {
        return (string) $form[$field];
    }

    if ($isEdit && $product !== null && array_key_exists($field, $product)) {
        $raw = $product[$field];

        return $raw === null ? '' : (string) $raw;
    }

    if (!$isEdit && $field === 'currency') {
        return COMMERCE_CURRENCY_DEFAULT;
    }

    if (!$isEdit && $field === 'status') {
        return 'DRAFT';
    }

    if (!$isEdit && $field === 'part_condition') {
        return 'NEW';
    }

    return '';
};

/** Поле цены: пустое значение в строке базы показывается пустым полем. */
$priceValue = static function (string $field) use ($isEdit, $product, $form): string {
    if ((string) ($form[$field] ?? '') !== '') {
        return (string) $form[$field];
    }

    if ($isEdit && $product !== null) {
        $raw = $product[$field] ?? null;

        return $raw === null ? '' : number_format((float) $raw, 2, ',', ' ');
    }

    return '';
};

/** Класс поля ввода: красная рамка на поле с причиной отказа. */
$fieldClass = static function (string $field) use ($errors): string {
    return (string) ($errors[$field] ?? '') !== '' ? ' border-red-400' : ' border-ink/20';
};

/** Причина отказа под полем. */
$fieldError = static function (string $field) use ($errors): string {
    $message = (string) ($errors[$field] ?? '');

    return $message === '' ? '' : '<span class="mt-1.5 block text-sm text-red-700">' . e($message) . '</span>';
};

/** Абзацы тела: из базы при открытии, из отказа при правке. */
$paragraphs = (array) ($formBody ?? []);
if ($paragraphs === [] && $isEdit && $product !== null) {
    $paragraphs = commerceProductBody($product['body'] ?? null);
}
$paragraphs = array_slice($paragraphs, 0, 64);

/**
 * Пара «подпись + поле»: класс собирается строкой, чтобы страж касания видел литеральные
 * классы, а причина отказа печаталась под полем.
 *
 * @param string $max
 */
$textField = static function (string $id, string $label, string $name, string $max, bool $multiline = false) use ($value, $errors): string {
    $message = (string) ($errors[$id] ?? '');
    $border = $message !== '' ? ' border-red-400' : ' border-ink/20';
    $maxAttr = $max !== '' ? ' maxlength="' . e($max) . '"' : '';

    $control = $multiline
        ? '<textarea class="mt-1.5 w-full min-h-[44px] rounded-lg border' . $border . ' px-3 py-2" id="' . e($id) . '"'
            . ' name="' . e($name) . '" rows="3"' . $maxAttr . '>' . e($value($id)) . '</textarea>'
        : '<input class="mt-1.5 w-full min-h-[44px] rounded-lg border' . $border . ' px-3 py-2" id="' . e($id) . '"'
            . ' name="' . e($name) . '"' . $maxAttr . ' value="' . e($value($id)) . '">';

    return '<label class="block" for="' . e($id) . '">'
        . '<span class="text-sm text-ink/70">' . e($label) . '</span>'
        . $control
        . ($message === '' ? '' : '<span class="mt-1.5 block text-sm text-red-700">' . e($message) . '</span>')
        . '</label>';
};

$isError = static fn (string $field): string => (string) ($errors[$field] ?? '') !== '' ? ' border-red-400' : ' border-ink/20';

$coverBlock = partial('partials/file-picker', [
    'name' => 'cover',
    'fileKey' => 'cover_file',
    'value' => $value('cover'),
    'label' => '<span class="font-normal text-ink/70">Картинка товара</span>',
    'hint' => 'Необязательно: jpg, png или webp до 5 МБ. Можно вписать путь на сайте.',
    'preview' => adminImagePreview($value('cover'), 'Картинка товара'),
    'maxLength' => COMMERCE_COVER_MAX,
    'buttonTitle' => 'Выбрать картинку товара',
]) . $fieldError('cover');

$formHead = '<form class="space-y-6 rounded-xl border border-ink/10 bg-white p-6" method="post" action="'
    . e($action) . '" enctype="multipart/form-data">'
    . csrfField()
    . '<div class="grid gap-4 sm:grid-cols-2">'
    . $textField('title', 'Название', 'title', (string) COMMERCE_TITLE_MAX)
    . $textField('sku', 'Артикул (SKU)', 'sku', (string) COMMERCE_SKU_MAX)
    . $textField('slug', 'Адрес страницы (пусто — соберётся из названия)', 'slug', (string) COMMERCE_SLUG_MAX)
    . $textField('brand', 'Бренд (необязательно)', 'brand', '120')
    . $textField('barcode', 'Штрихкод (необязательно)', 'barcode', '64')
    . $textField('lead_text', 'Краткое описание (необязательно)', 'lead_text', (string) COMMERCE_LEAD_MAX, true)
    . '</div>';

$formPrices = '<div class="grid gap-4 sm:grid-cols-3">';
foreach (['price_retail' => 'Цена', 'price_promo' => 'Промо-цена (ниже обычной)', 'price_cost' => 'Себестоимость служебная'] as $name => $label) {
    $formPrices .= '<label class="block" for="' . e($name) . '">'
        . '<span class="text-sm text-ink/70">' . e($label) . '</span>'
        . '<input class="mt-1.5 w-full min-h-[44px] rounded-lg border' . $isError($name)
        . ' px-3 py-2" id="' . e($name) . '" name="' . e($name) . '" inputmode="decimal"'
        . ' value="' . e($priceValue($name)) . '">'
        . $fieldError($name)
        . '</label>';
}

$formPrices .= '<label class="block" for="currency">'
    . '<span class="text-sm text-ink/70">Валюта</span>'
    . '<select class="mt-1.5 w-full min-h-[44px] rounded-lg border' . $isError('currency')
    . ' px-3 py-2" id="currency" name="currency">';
foreach (COMMERCE_CURRENCIES as $code) {
    $formPrices .= '<option value="' . e($code) . '"' . ($value('currency') === $code ? ' selected' : '') . '>'
        . e($code) . '</option>';
}
$formPrices .= '</select>' . $fieldError('currency') . '</label>';

$formPrices .= '<label class="block" for="stock">'
    . '<span class="text-sm text-ink/70">Остаток</span>'
    . '<input class="mt-1.5 w-full min-h-[44px] rounded-lg border' . $isError('stock')
    . ' px-3 py-2" id="stock" name="stock" type="number" min="0" max="'
    . e((string) COMMERCE_QTY_MAX) . '" value="'
    . e($value('stock') !== '' ? (string) $value('stock') : '0') . '">'
    . $fieldError('stock')
    . '</label>';

$formPrices .= '<label class="block" for="status">'
    . '<span class="text-sm text-ink/70">Состояние</span>'
    . '<select class="mt-1.5 w-full min-h-[44px] rounded-lg border' . $isError('status')
    . ' px-3 py-2" id="status" name="status">';
foreach (COMMERCE_PRODUCT_STATUSES as $key) {
    $formPrices .= '<option value="' . e($key) . '"' . ($value('status') === $key ? ' selected' : '') . '>'
        . e((string) COMMERCE_PRODUCT_STATUS_LABELS[$key]) . '</option>';
}
$formPrices .= '</select>' . $fieldError('status') . '</label>';

$formPrices .= '</div>';

$fieldset = '<fieldset class="space-y-2 mt-6">'
    . '<legend class="text-sm text-ink/70">Рубрики товара</legend>'
    . '<div class="flex flex-wrap gap-x-4">';
foreach ($categories as $row) {
    $fieldset .= adminCheckbox(
        'categories[]',
        (string) $row['title'],
        (string) $row['id'],
        in_array((string) $row['id'], (array) $chosen, true)
    );
}

$fieldset .= '</div></fieldset>';

$autoBlock = '<fieldset class="space-y-3 mt-6 rounded-lg border border-ink/10 bg-cream/40 p-4">'
    . '<legend class="text-sm font-medium">Для автозапчастей</legend>'
    . '<p class="text-sm text-ink/70">Заполните, если товар — автозапчасть: OEM и применяемость появятся в карточке и участвуют в поиске витрины.</p>'
    . '<div class="grid gap-4 sm:grid-cols-3">'
    . $textField('oem', 'OEM-номер (необязательно)', 'oem', (string) COMMERCE_OEM_MAX)
    . '<label class="block" for="part_condition">'
    . '<span class="text-sm text-ink/70">Состояние запчасти</span>'
    . '<select class="mt-1.5 w-full min-h-[44px] rounded-lg border' . $isError('part_condition') . ' px-3 py-2" id="part_condition" name="part_condition">';
foreach (COMMERCE_PART_CONDITION_LABELS as $code => $label) {
    $autoBlock .= '<option value="' . e($code) . '"' . ($value('part_condition') === $code ? ' selected' : '') . '>'
        . e($label) . '</option>';
}
$autoBlock .= '</select>' . $fieldError('part_condition') . '</label>'
    . $textField('car_make', 'Марка автомобиля (необязательно)', 'car_make', (string) COMMERCE_CAR_MAKE_MAX)
    . $textField('car_model', 'Модель автомобиля (необязательно)', 'car_model', (string) COMMERCE_CAR_MODEL_MAX)
    . $textField('year_from', 'Год выпуска от', 'year_from', '4')
    . $textField('year_to', 'Год выпуска до', 'year_to', '4')
    . $textField('warranty_months', 'Гарантия, месяцев', 'warranty_months', '3')
    . '</div>'
    . $textField('fitment_notes', 'Примечание по применяемости (необязательно)', 'fitment_notes', (string) COMMERCE_FITMENT_MAX, true)
    . '</fieldset>';

$indexBlock = '<fieldset class="space-y-2 mt-6">'
    . '<legend class="text-sm text-ink/70">Индексация</legend>'
    . '<div class="flex flex-wrap gap-x-4">'
    . adminCheckbox('noindex', 'Не индексировать в поисковиках', '1', $value('noindex') === '1')
    . '</div></fieldset>';

// Характеристики рубрик: набор приходит из выбранных рубрик; значение CHOICE выбирается
// из справочника рубрики, NUMBER печатается числом без единицы (единица — подпись).
$attributesBlock = '';
if ($attributes !== []) {
    $attributesBlock .= '<fieldset class="space-y-3 mt-6">'
        . '<legend class="text-sm text-ink/70">Характеристики рубрик</legend>';

    foreach ($attributes as $attribute) {
        $attrId = (string) $attribute['id'];
        $name = 'attr_' . $attrId;
        $current = (string) $attribute['value'];

        if ((string) $attribute['type'] === 'CHOICE') {
            $choices = $attribute['choices'];

            if ($current !== '' && !in_array($current, $choices, true)) {
                // Значение из базы, которого ещё нет в справочнике: пользователь должен
                // увидеть то, что уже записано, а не «пусто».
                $choices[] = $current;
            }

            $options = '<option value="">— не указано</option>';
            foreach ($choices as $choice) {
                $options .= '<option value="' . e($choice) . '"' . ($current === $choice ? ' selected' : '')
                    . '>' . e($choice) . '</option>';
            }

            $attributesBlock .= '<label class="block" for="attr_' . $attrId . '">'
                . '<span class="text-sm text-ink/70">' . e((string) $attribute['label']) . '</span>'
                . '<select class="mt-1.5 w-full min-h-[44px] rounded-lg border border-ink/20 px-3 py-2"'
                . ' id="attr_' . $attrId . '" name="' . e($name) . '">'
                . $options
                . '</select></label>';
        } else {
            $unitSuffix = $attribute['unit'] !== null && (string) $attribute['unit'] !== ''
                ? ' (' . e((string) $attribute['unit']) . ')' : '';

            $attributesBlock .= '<label class="block" for="attr_' . $attrId . '">'
                . '<span class="text-sm text-ink/70">' . e((string) $attribute['label']) . $unitSuffix . '</span>'
                . '<input class="mt-1.5 w-full min-h-[44px] rounded-lg border border-ink/20 px-3 py-2"'
                . ' id="attr_' . $attrId . '" name="' . e($name) . '" inputmode="decimal"'
                . ' value="' . e($current) . '">'
                . '</label>';
        }
    }

    $attributesBlock .= '</fieldset>';
}

$seoBlock = '<fieldset class="space-y-2 mt-6">'
    . '<legend class="text-sm text-ink/70">SEO (необязательно)</legend>'
    . '<div class="grid gap-4 sm:grid-cols-2">'
    . $textField('seo_title', 'SEO-заголовок', 'seo_title', '120')
    . $textField('seo_description', 'SEO-описание', 'seo_description', '300')
    . '</div></fieldset>';

$bodyBlock = '<fieldset class="space-y-3 mt-6">'
    . '<legend class="text-sm text-ink/70">Описание</legend>'
    . '<p class="text-sm text-ink/70">Заголовок абзаца необязателен, пустые абзацы не сохраняются. '
    . 'В тексте абзаца доступны выделение и курсив.</p>';

$paragraphCount = max(3, count($paragraphs) + 1);
for ($i = 0; $i < $paragraphCount; $i++) {
    $paragraph = $paragraphs[$i] ?? null;
    $bodyBlock .= '<div class="rounded-lg border border-ink/10 p-3">'
        . '<input class="mb-2 w-full min-h-[44px] rounded-lg border border-ink/20 px-3 py-2" name="body_title[]" maxlength="120"'
        . ' value="' . e((string) ($paragraph['title'] ?? '')) . '" placeholder="Заголовок абзаца"'
        . ' aria-label="Заголовок абзаца (необязательно)">'
        . '<textarea class="w-full min-h-[44px] rounded-lg border border-ink/20 px-3 py-2" name="body_text[]" rows="3"'
        . ' data-text-editor="rich" placeholder="Текст абзаца" aria-label="Текст абзаца">'
        . e((string) ($paragraph['text'] ?? '')) . '</textarea>'
        . '</div>';
}

$bodyMessage = (string) ($errors['body'] ?? '');
if ($bodyMessage !== '') {
    $bodyBlock .= '<p class="text-sm text-red-700">' . e($bodyMessage) . '</p>';
}

$bodyBlock .= '</fieldset>';

$content = $nav
    . ($isEdit
        ? '<header class="flex flex-wrap items-center justify-end gap-3">'
            . '<a class="inline-flex min-h-[44px] items-center rounded-lg border border-ink/20 px-4 py-2 text-sm hover:bg-ink/5" href="'
            . e($action . '/variants') . '">Варианты товара</a></header>'
        : '')
    . $formHead
    . $coverBlock
    . $formPrices
    . $fieldset
    . $autoBlock
    . $attributesBlock
    . $indexBlock
    . $seoBlock
    . $bodyBlock
    . '<div class="mt-6 flex flex-wrap gap-3">'
    . '<button class="inline-flex min-h-[44px] items-center rounded-lg bg-ink px-5 py-2 text-sm font-medium text-cream hover:bg-ink/90" type="submit">Сохранить</button>'
    . '<a class="inline-flex min-h-[44px] items-center rounded-lg border border-ink/20 px-4 py-2 text-sm hover:bg-ink/5" href="'
    . e($cancel) . '">Отмена</a>'
    . '</div>'
    . '</form>';

$notice = $notice === '' ? null : $notice;
/* @safe html */ echo partial('admin/alert', ['title' => $alertTitle, 'reason' => $alertReason]) . adminShell($heading, $content, $notice);
