<?php

declare(strict_types=1);

/**
 * Панель поиска и фильтров ленты: слова, характеристики ветки, сортировка и вид
 * сохраняются между применениями. Без JavaScript — обычная GET-форма.
 *
 * @var list<array{id: string, category_id: string, key_slug: string, title: string, kind: string, unit: string, options: list<string>, required: bool, filterable: bool, order_index: int}> $attributes
 * @var array{q: string, sort: string, view: string, filters: array<string, array{kind: string, value?: string, min?: string, max?: string}>, auto?: array<string, string>} $state
 * @var string $base
 * @var bool $showAuto
 */
$showAuto = !empty($showAuto);
$auto = is_array($state['auto'] ?? null) ? $state['auto'] : [];
$autoValue = static fn (string $key): string => (string) ($auto[$key] ?? '');
$inputStyle = 'w-full rounded-lg border border-ink/20 bg-white px-3 py-2';
?>
<form class="space-y-4 rounded-xl border border-ink/10 bg-white p-4" method="get" action="<?= e($base) ?>">
    <div class="flex flex-wrap items-end gap-3">
        <label class="block min-w-56 flex-1" for="feed-q">
            <span class="mb-1 block text-sm text-ink/70">Слова</span>
            <input class="min-h-[44px] w-full rounded-lg border border-ink/20 bg-white px-3 py-2" id="feed-q" name="q"
                   maxlength="<?= e((string) CLASSIFIEDS_SEARCH_MAX) ?>" value="<?= e($state['q']) ?>" placeholder="Например, стол">
        </label>
        <input type="hidden" name="sort" value="<?= e($state['sort']) ?>">
        <input type="hidden" name="view" value="<?= e($state['view']) ?>">
        <button class="inline-flex min-h-[44px] items-center rounded-lg bg-ink px-4 py-2 text-sm font-medium text-cream hover:bg-ink/90" type="submit">Показать</button>
        <a class="inline-flex min-h-[44px] items-center rounded-lg border border-ink/20 px-3 py-2 text-sm hover:bg-ink/5" href="<?= e($base) ?>">Сбросить</a>
    </div>

    <?php if ($showAuto): ?>
        <details class="rounded-lg border border-ink/10 bg-cream/40 p-4"<?php if ($auto !== []): ?> open<?php endif; ?>>
            <summary class="flex min-h-[44px] cursor-pointer items-center text-sm font-medium">Подбор автомобиля</summary>
            <div class="mt-3 grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
                <label class="block" for="auto-make">
                    <span class="mb-1 block text-sm text-ink/70">Марка</span>
                    <input class="min-h-[44px] <?= e($inputStyle) ?>" id="auto-make" name="auto[make]" maxlength="<?= e((string) CLASSIFIEDS_MAKE_MAX) ?>" value="<?= e($autoValue('make')) ?>" placeholder="Toyota">
                </label>
                <label class="block" for="auto-model">
                    <span class="mb-1 block text-sm text-ink/70">Модель</span>
                    <input class="min-h-[44px] <?= e($inputStyle) ?>" id="auto-model" name="auto[model]" maxlength="<?= e((string) CLASSIFIEDS_MODEL_MAX) ?>" value="<?= e($autoValue('model')) ?>" placeholder="Camry">
                </label>
                <label class="block" for="auto-year-from">
                    <span class="mb-1 block text-sm text-ink/70">Год от</span>
                    <input class="min-h-[44px] <?= e($inputStyle) ?>" id="auto-year-from" name="auto[year_from]" inputmode="numeric" maxlength="4" value="<?= e($autoValue('year_from')) ?>" placeholder="2018">
                </label>
                <label class="block" for="auto-year-to">
                    <span class="mb-1 block text-sm text-ink/70">Год до</span>
                    <input class="min-h-[44px] <?= e($inputStyle) ?>" id="auto-year-to" name="auto[year_to]" inputmode="numeric" maxlength="4" value="<?= e($autoValue('year_to')) ?>" placeholder="2024">
                </label>
                <label class="block" for="auto-price-min">
                    <span class="mb-1 block text-sm text-ink/70">Цена от, ₽</span>
                    <input class="min-h-[44px] <?= e($inputStyle) ?>" id="auto-price-min" name="auto[price_min]" inputmode="decimal" value="<?= e($autoValue('price_min')) ?>" placeholder="1000000">
                </label>
                <label class="block" for="auto-price-max">
                    <span class="mb-1 block text-sm text-ink/70">Цена до, ₽</span>
                    <input class="min-h-[44px] <?= e($inputStyle) ?>" id="auto-price-max" name="auto[price_max]" inputmode="decimal" value="<?= e($autoValue('price_max')) ?>" placeholder="3000000">
                </label>
                <label class="block" for="auto-mileage">
                    <span class="mb-1 block text-sm text-ink/70">Пробег до, км</span>
                    <input class="min-h-[44px] <?= e($inputStyle) ?>" id="auto-mileage" name="auto[mileage_max]" inputmode="numeric" maxlength="7" value="<?= e($autoValue('mileage_max')) ?>" placeholder="100000">
                </label>
                <label class="block" for="auto-seller">
                    <span class="mb-1 block text-sm text-ink/70">Продавец</span>
                    <select class="min-h-[44px] <?= e($inputStyle) ?>" id="auto-seller" name="auto[seller_type]">
                        <option value="">— любой —</option>
                        <?php foreach (CLASSIFIEDS_SELLER_TYPES as $code => $label): ?>
                            <option value="<?= e($code) ?>"<?php if ($autoValue('seller_type') === $code): ?> selected<?php endif; ?>><?= e($label) ?></option>
                        <?php endforeach; ?>
                    </select>
                </label>
                <label class="block" for="auto-transmission">
                    <span class="mb-1 block text-sm text-ink/70">Коробка передач</span>
                    <select class="min-h-[44px] <?= e($inputStyle) ?>" id="auto-transmission" name="auto[transmission]">
                        <option value="">— любая —</option>
                        <?php foreach (CLASSIFIEDS_TRANSMISSIONS as $choice): ?>
                            <option value="<?= e($choice) ?>"<?php if ($autoValue('transmission') === $choice): ?> selected<?php endif; ?>><?= e($choice) ?></option>
                        <?php endforeach; ?>
                    </select>
                </label>
                <label class="block" for="auto-fuel">
                    <span class="mb-1 block text-sm text-ink/70">Топливо</span>
                    <select class="min-h-[44px] <?= e($inputStyle) ?>" id="auto-fuel" name="auto[fuel]">
                        <option value="">— любое —</option>
                        <?php foreach (CLASSIFIEDS_FUELS as $choice): ?>
                            <option value="<?= e($choice) ?>"<?php if ($autoValue('fuel') === $choice): ?> selected<?php endif; ?>><?= e($choice) ?></option>
                        <?php endforeach; ?>
                    </select>
                </label>
                <label class="block" for="auto-body">
                    <span class="mb-1 block text-sm text-ink/70">Кузов</span>
                    <select class="min-h-[44px] <?= e($inputStyle) ?>" id="auto-body" name="auto[body_type]">
                        <option value="">— любой —</option>
                        <?php foreach (CLASSIFIEDS_BODY_TYPES as $choice): ?>
                            <option value="<?= e($choice) ?>"<?php if ($autoValue('body_type') === $choice): ?> selected<?php endif; ?>><?= e($choice) ?></option>
                        <?php endforeach; ?>
                    </select>
                </label>
                <div class="flex items-end">
                    <button class="inline-flex min-h-[44px] items-center rounded-lg bg-ink px-4 py-2 text-sm font-medium text-cream hover:bg-ink/90" type="submit">Подобрать</button>
                </div>
            </div>
        </details>
    <?php endif; ?>

    <?php if ($attributes !== []): ?>
        <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
            <?php foreach ($attributes as $attribute): ?>
                <?php
                if (!$attribute['filterable']) {
                    continue;
                }
                $id = (string) $attribute['id'];
                $filter = $state['filters'][$id] ?? null;
                ?>
                <?php if ($attribute['kind'] === 'number'): ?>
                    <fieldset>
                        <legend class="mb-1 block text-sm text-ink/70"><?= e((string) $attribute['title']) ?><?php if ($attribute['unit'] !== ''): ?>, <?= e((string) $attribute['unit']) ?><?php endif; ?></legend>
                        <div class="flex gap-2">
                            <label class="block flex-1"><span class="sr-only">От</span>
                                <input class="min-h-[44px] w-full rounded-lg border border-ink/20 px-3 py-2 tabular-nums" name="f[<?= e($id) ?>][min]"
                                       inputmode="decimal" value="<?= e((string) ($filter['min'] ?? '')) ?>" placeholder="от"></label>
                            <label class="block flex-1"><span class="sr-only">До</span>
                                <input class="min-h-[44px] w-full rounded-lg border border-ink/20 px-3 py-2 tabular-nums" name="f[<?= e($id) ?>][max]"
                                       inputmode="decimal" value="<?= e((string) ($filter['max'] ?? '')) ?>" placeholder="до"></label>
                        </div>
                    </fieldset>
                <?php elseif ($attribute['kind'] === 'select' || $attribute['kind'] === 'bool'): ?>
                    <?php
                    $choices = $attribute['kind'] === 'bool' ? ['1' => 'Да', '0' => 'Нет'] : [];

                    if ($attribute['kind'] === 'select') {
                        foreach ($attribute['options'] as $choice) {
                            $choices[$choice] = $choice;
                        }
                    }
                    ?>
                    <label class="block">
                        <span class="mb-1 block text-sm text-ink/70"><?= e((string) $attribute['title']) ?></span>
                        <select class="min-h-[44px] w-full rounded-lg border border-ink/20 bg-white px-3 py-2" name="f[<?= e($id) ?>][value]">
                            <option value="">— любой —</option>
                            <?php foreach ($choices as $value => $label): ?>
                                <option value="<?= e((string) $value) ?>"<?php if ((string) ($filter['value'] ?? '') === (string) $value): ?> selected<?php endif; ?>><?= e((string) $label) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </label>
                <?php else: ?>
                    <label class="block">
                        <span class="mb-1 block text-sm text-ink/70"><?= e((string) $attribute['title']) ?></span>
                        <input class="min-h-[44px] w-full rounded-lg border border-ink/20 px-3 py-2" name="f[<?= e($id) ?>][value]"
                               maxlength="200" value="<?= e((string) ($filter['value'] ?? '')) ?>">
                    </label>
                <?php endif; ?>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</form>
