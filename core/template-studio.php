<?php

declare(strict_types=1);

// Template Studio: собственные шаблоны страниц, которые администратор собирает из уже
// существующих блоков. Готовый каталог живёт в core/template-library.php и не меняется; здесь
// пользовательские наборы хранятся в tbl_page_template и применяются через createSection().

/** @return list<array{id: string, slug: string, title: string, description: string, layout: string, sections: int}> */
function templateStudioAll(): array
{
    if (!tableExists('page_template')) {
        return [];
    }

    $rows = all('SELECT id, slug, title, description, layout, sections FROM ' . t('page_template') . ' ORDER BY title ASC, id ASC LIMIT 200');
    $out = [];

    foreach ($rows as $row) {
        $sections = json_decode((string) $row['sections'], true);
        $out[] = [
            'id' => (string) $row['id'],
            'slug' => (string) $row['slug'],
            'title' => (string) $row['title'],
            'description' => (string) $row['description'],
            'layout' => (string) $row['layout'],
            'sections' => is_array($sections) ? count($sections) : 0,
        ];
    }

    return $out;
}

/** @return array{id: string, slug: string, title: string, description: string, layout: string, sections: list<array<string, mixed>>}|null */
function templateStudioFind(string $id): ?array
{
    if (!tableExists('page_template')) {
        return null;
    }

    $row = one('SELECT id, slug, title, description, layout, sections FROM ' . t('page_template')
        . ' WHERE id = ? LIMIT 1', [$id]);

    if ($row === null) {
        return null;
    }

    $sections = json_decode((string) $row['sections'], true);

    return [
        'id' => (string) $row['id'],
        'slug' => (string) $row['slug'],
        'title' => (string) $row['title'],
        'description' => (string) $row['description'],
        'layout' => (string) $row['layout'],
        'sections' => is_array($sections) ? array_values($sections) : [],
    ];
}

/**
 * План адреса пользовательского шаблона: занятый адрес не перезаписывается молча.
 *
 * @return array{slug: string, error: string}
 */
function templateStudioSlugPlan(string $typed, string $title, string $excludeId = ''): array
{
    $slug = slugify($typed !== '' ? $typed : $title, PAGES_SLUG_MAX);
    if (mb_strlen($slug) < PAGES_SLUG_MIN) {
        return ['slug' => '', 'error' => 'Адрес шаблона короче ' . PAGES_SLUG_MIN . ' символов.'];
    }

    if ($excludeId !== '') {
        $taken = (int) value(
            'SELECT COUNT(*) FROM ' . t('page_template') . ' WHERE slug = ? AND id <> ? LIMIT 1',
            [$slug, $excludeId]
        );
    } else {
        $taken = (int) value('SELECT COUNT(*) FROM ' . t('page_template') . ' WHERE slug = ? LIMIT 1', [$slug]);
    }
    if ($taken > 0) {
        return ['slug' => '', 'error' => 'Шаблон с таким адресом уже есть.'];
    }

    return ['slug' => $slug, 'error' => ''];
}

/**
 * Строка секции для сохранения: якорь не переносится, иначе заготовка с часто встречающимся
 * якорем (hero, faq) не прижилась бы на странице с таким же блоком. createSection() соберёт
 * ключ из заголовка.
 *
 * @param array<string, mixed> $section
 * @return array<string, mixed>
 */
function templateStudioSectionValues(array $section): array
{
    return [
        'kind' => (string) ($section['kind'] ?? ''),
        'badge' => (string) ($section['badge'] ?? ''),
        'title' => (string) ($section['title'] ?? ''),
        'lead_text' => (string) ($section['lead_text'] ?? ''),
        'note' => (string) ($section['note'] ?? ''),
        'image' => (string) ($section['image'] ?? ''),
        'image_alt' => (string) ($section['image_alt'] ?? ''),
        'buttons' => is_array($section['buttons'] ?? null) ? (array) $section['buttons'] : [],
        'items' => is_array($section['items'] ?? null) ? (array) $section['items'] : [],
        'settings' => is_array($section['settings'] ?? null) ? (array) $section['settings'] : [],
        'layout' => (string) ($section['layout'] ?? ''),
        'width' => (string) ($section['width'] ?? 'standard'),
        'width_custom' => (int) ($section['width_custom'] ?? 1200),
        'visible' => (int) ($section['visible'] ?? 1) === 1,
    ];
}

/**
 * Человеческая подпись вида для палитры и заготовки блока. Виды приложений не обязаны попадать
 * в PAGES_KIND_NAMES ядра, поэтому имя берётся из единого перечня pagesKindOptions().
 */
function templateStudioKindName(string $kind): string
{
    foreach (pagesKindOptions() as $option) {
        if ((string) $option['kind'] === $kind) {
            return (string) $option['name'];
        }
    }

    return PAGES_KIND_NAMES[$kind] ?? $kind;
}

/**
 * Заготовка блока, собранного с нуля в палитре. Это каркас макета: вид, подпись по имени вида
 * и ширина по умолчанию. Текст и строки заготовка не несёт — их заполняют в редакторе страницы
 * после применения, точно так же, как у вручную добавленного блока.
 *
 * Якорь не нужен: createSection() соберёт ключ из подписи и разведёт одинаковые виды.
 *
 * @return array<string, mixed>
 */
function templateStudioBlankSection(string $kind): array
{
    $layouts = pagesLayoutOptionsOf($kind);

    return templateStudioSectionValues([
        'kind' => $kind,
        'title' => templateStudioKindName($kind),
        'layout' => $layouts !== [] ? (string) $layouts[0]['value'] : '',
        'width' => 'standard',
        'width_custom' => 1200,
        'visible' => true,
    ]);
}

/**
 * Шаблон «с нуля»: один блок из палитры вместо страницы-источника. Дальше блоки добавляются
 * в карточке тем же обработчиком, что и перетаскивание с палитры.
 *
 * @param array<string, mixed> $values
 * @return array{ok: bool, error: string, id: string}
 */
function templateStudioCreate(array $values): array
{
    $kind = (string) ($values['kind'] ?? '');
    $known = [];
    foreach (pagesKindOptions() as $option) {
        $known[(string) $option['kind']] = true;
    }
    if (!isset($known[$kind])) {
        return ['ok' => false, 'error' => 'Выберите вид блока из палитры.', 'id' => ''];
    }

    $values['sections'] = [templateStudioBlankSection($kind)];

    return templateStudioSave(null, $values);
}

/**
 * Перезапись набора блоков сохранённого шаблона: общая точка для перестановки, вставки и удаления.
 * Порядок пересобирается целиком, чтобы в JSON не осталось пропусков.
 *
 * @param list<array<string, mixed>> $sections
 * @return array{ok: bool, error: string}
 */
function templateStudioWriteSections(string $id, array $sections): array
{
    $json = json_encode(
        array_map(static fn (array $row): array => templateStudioSectionValues($row), $sections),
        JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
    );
    if (!is_string($json)) {
        return ['ok' => false, 'error' => 'Не удалось собрать набор блоков.'];
    }

    run('UPDATE ' . t('page_template') . ' SET sections = ?, updated_at = ? WHERE id = ?', [
        $json,
        utcStamp(nowUtc()),
        $id,
    ]);

    return ['ok' => true, 'error' => ''];
}

/**
 * Добавление блока из палитры в сохранённый шаблон. Позиция приходит от перетаскивания: без неё
 * блок встаёт в конец, с ней — перед блоком, на который его бросили.
 *
 * @return array{ok: bool, error: string, notice: string}
 */
function templateStudioAddSection(string $id, string $kind, ?int $at = null): array
{
    $fail = static fn (string $error): array => ['ok' => false, 'error' => $error, 'notice' => ''];

    if (!tableExists('page_template')) {
        return $fail('Таблицы шаблонов нет — примените обновление ядра.');
    }

    $template = templateStudioFind($id);
    if ($template === null) {
        return $fail('Шаблон не найден — обновите список.');
    }

    $known = [];
    foreach (pagesKindOptions() as $option) {
        $known[(string) $option['kind']] = true;
    }
    if (!isset($known[$kind])) {
        return $fail('Выберите вид блока из палитры.');
    }

    $sections = $template['sections'];
    $count = count($sections);
    if ($count >= PAGES_SECTIONS_LIMIT) {
        return $fail('В шаблоне больше ' . PAGES_SECTIONS_LIMIT . ' блоков — уберите лишние.');
    }

    $position = $at ?? $count;
    if ($position < 0 || $position > $count) {
        return $fail('Место вставки не найдено — обновите список.');
    }

    array_splice($sections, $position, 0, [templateStudioBlankSection($kind)]);

    $written = templateStudioWriteSections($id, $sections);
    if (($written['ok'] ?? false) !== true) {
        return $fail((string) ($written['error'] ?? 'Не удалось сохранить блок.'));
    }

    logInfo('studio.section_added', ['id' => $id, 'kind' => $kind, 'at' => $position]);

    return ['ok' => true, 'error' => '', 'notice' => 'studio_section_added'];
}

/**
 * Удаление блока из шаблона. Последний блок удалить нельзя: пустой шаблон нельзя применить,
 * а весь шаблон убирают отдельной кнопкой.
 *
 * @return array{ok: bool, error: string, notice: string}
 */
function templateStudioRemoveSection(string $id, int $index): array
{
    $fail = static fn (string $error): array => ['ok' => false, 'error' => $error, 'notice' => ''];

    if (!tableExists('page_template')) {
        return $fail('Таблицы шаблонов нет — примените обновление ядра.');
    }

    $template = templateStudioFind($id);
    if ($template === null) {
        return $fail('Шаблон не найден — обновите список.');
    }

    $sections = $template['sections'];
    if ($index < 0 || $index >= count($sections)) {
        return $fail('Блок не найден — обновите список.');
    }
    if (count($sections) === 1) {
        return $fail('В шаблоне должен остаться хотя бы один блок — удалите весь шаблон.');
    }

    array_splice($sections, $index, 1);

    $written = templateStudioWriteSections($id, $sections);
    if (($written['ok'] ?? false) !== true) {
        return $fail((string) ($written['error'] ?? 'Не удалось сохранить блок.'));
    }

    logInfo('studio.section_removed', ['id' => $id, 'index' => $index]);

    return ['ok' => true, 'error' => '', 'notice' => 'studio_section_removed'];
}

/**
 * Правка полей блока прямо в карточке макета. Списки (строки и кнопки) здесь не трогаются:
 * их наполняют в редакторе страницы после применения. Пределы строк берутся из PAGES_FIELDS —
 * тех же, что проверяет конструктор, чтобы макет не принёс на страницу негодный текст.
 *
 * @param array<string, mixed> $values
 * @return array{ok: bool, error: string, notice: string}
 */
function templateStudioEditSection(string $id, int $index, array $values): array
{
    $fail = static fn (string $error): array => ['ok' => false, 'error' => $error, 'notice' => ''];

    if (!tableExists('page_template')) {
        return $fail('Таблицы шаблонов нет — примените обновление ядра.');
    }

    $template = templateStudioFind($id);
    if ($template === null) {
        return $fail('Шаблон не найден — обновите список.');
    }
    if ($index < 0 || $index >= count($template['sections'])) {
        return $fail('Блок не найден — обновите список.');
    }

    $section = templateStudioSectionValues($template['sections'][$index]);
    $section['title'] = mb_substr(trim((string) ($values['title'] ?? '')), 0, PAGES_FIELDS['sectionTitle']['max']);
    $section['badge'] = mb_substr(trim((string) ($values['badge'] ?? '')), 0, PAGES_FIELDS['badge']['max']);
    $section['lead_text'] = mb_substr((string) ($values['lead_text'] ?? ''), 0, PAGES_FIELDS['leadText']['max']);
    $section['note'] = mb_substr(trim((string) ($values['note'] ?? '')), 0, PAGES_FIELDS['note']['max']);
    $section['image'] = mb_substr(trim((string) ($values['image'] ?? '')), 0, PAGES_FIELDS['image']['max']);
    $section['image_alt'] = mb_substr(trim((string) ($values['image_alt'] ?? '')), 0, PAGES_FIELDS['imageAlt']['max']);
    $section['width'] = sectionWidthOf($values['width'] ?? $section['width']);
    $section['width_custom'] = sectionWidthCustomOf($values['width_custom'] ?? $section['width_custom']);

    $sections = $template['sections'];
    $sections[$index] = $section;

    $written = templateStudioWriteSections($id, $sections);
    if (($written['ok'] ?? false) !== true) {
        return $fail((string) ($written['error'] ?? 'Не удалось сохранить блок.'));
    }

    logInfo('studio.section_edited', ['id' => $id, 'index' => $index]);

    return ['ok' => true, 'error' => '', 'notice' => 'studio_section_edited'];
}

/**
 * Сохранение шаблона из страницы. Возвращает результат значением: форма покажет причину отказа.
 *
 * @param array<string, mixed> $values
 * @return array{ok: bool, error: string, id: string}
 */
function templateStudioSave(?string $id, array $values): array
{
    $fail = static fn (string $error): array => ['ok' => false, 'error' => $error, 'id' => ''];

    if (!tableExists('page_template')) {
        return $fail('Таблицы шаблонов нет — примените обновление ядра.');
    }

    $title = trim((string) ($values['title'] ?? ''));
    if (mb_strlen($title) < 2 || mb_strlen($title) > 190) {
        return $fail('Название шаблона должно быть от 2 до 190 символов.');
    }

    $description = mb_substr(trim((string) ($values['description'] ?? '')), 0, 500);
    $layout = pageLayoutPlan((string) ($values['layout'] ?? ''))['layout'];
    $sections = is_array($values['sections'] ?? null) ? (array) $values['sections'] : [];

    if ($sections === []) {
        return $fail('На странице нет блоков — сохранять нечего.');
    }
    if (count($sections) > PAGES_SECTIONS_LIMIT) {
        return $fail('На странице больше ' . PAGES_SECTIONS_LIMIT . ' блоков.');
    }

    $known = [];
    foreach (pagesKindOptions() as $option) {
        $known[(string) $option['kind']] = true;
    }
    foreach ($sections as $section) {
        if (!isset($known[(string) ($section['kind'] ?? '')])) {
            return $fail('В шаблоне неизвестный вид блока — обновите список.');
        }
    }

    $plan = templateStudioSlugPlan((string) ($values['slug'] ?? ''), $title, $id ?? '');
    if ($plan['error'] !== '') {
        return $fail($plan['error']);
    }

    $json = json_encode(
        array_map(static fn (array $row): array => templateStudioSectionValues($row), $sections),
        JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
    );
    if (!is_string($json)) {
        return $fail('Не удалось собрать набор блоков.');
    }

    $existing = $id !== null ? templateStudioFind($id) : null;
    if ($id !== null && $existing === null) {
        return $fail('Шаблон не найден — обновите список.');
    }

    $moment = utcStamp(nowUtc());
    $newId = $existing !== null ? $existing['id'] : newId();

    if ($existing === null) {
        insert('page_template', [
            'id' => $newId,
            'slug' => $plan['slug'],
            'title' => $title,
            'description' => $description,
            'layout' => $layout,
            'sections' => $json,
            'created_at' => $moment,
            'updated_at' => $moment,
        ]);
    } else {
        run(
            'UPDATE ' . t('page_template') . ' SET slug = ?, title = ?, description = ?, layout = ?,'
            . ' sections = ?, updated_at = ? WHERE id = ?',
            [$plan['slug'], $title, $description, $layout, $json, $moment, $newId]
        );
    }

    logInfo('studio.template_saved', ['id' => $newId, 'sections' => count($sections)]);

    return ['ok' => true, 'error' => '', 'id' => $newId];
}

/**
 * Применение пользовательского шаблона к странице: добавление или замена через createSection/
 * trashSection с теми же пределами, что и у ручной сборки.
 *
 * @return array{ok: bool, error: string, created: int, notice: string}
 */
function templateStudioApply(string $id, string $pageId, bool $replace = false, ?DateTimeImmutable $now = null): array
{
    $fail = static fn (string $error): array => ['ok' => false, 'error' => $error, 'created' => 0, 'notice' => ''];

    $template = templateStudioFind($id);
    if ($template === null) {
        return $fail('Шаблон не найден — обновите список.');
    }
    if ($pageId !== PAGES_HOME_ID && pageById($pageId) === null) {
        return $fail('Страница исчезла — обновите список.');
    }

    $existing = pageSections($pageId);
    $willHave = count($template['sections']) + ($replace ? 0 : count($existing));
    if ($willHave > PAGES_SECTIONS_LIMIT) {
        return $fail('На странице станет больше ' . PAGES_SECTIONS_LIMIT . ' блоков — уберите лишние или выберите замену содержимого.');
    }

    $created = 0;
    try {
        tx(static function () use ($pageId, $template, $replace, $existing, $now, &$created): void {
            if ($replace) {
                foreach ($existing as $section) {
                    $trashed = trashSection((string) $section['id'], ['operation' => 'system', 'comment' => 'Замена шаблоном Studio']);
                    if (($trashed['ok'] ?? false) !== true) {
                        throw new RuntimeException((string) ($trashed['error'] ?? 'Не удалось убрать прежние блоки.'));
                    }
                }
            }

            foreach ($template['sections'] as $section) {
                $result = createSection($pageId, (array) $section, $now, [
                    'operation' => 'system',
                    'comment' => 'Шаблон Studio «' . $template['title'] . '»',
                ]);
                if (($result['ok'] ?? false) !== true) {
                    throw new RuntimeException((string) ($result['error'] ?? 'Блок шаблона не добавился.'));
                }
                $created++;
            }
        });
    } catch (Throwable $error) {
        logError('studio.apply_failed', ['id' => $id, 'pageId' => $pageId, 'message' => $error->getMessage()]);

        return $fail($error->getMessage());
    }

    logInfo('studio.applied', ['id' => $id, 'pageId' => $pageId, 'created' => $created]);

    return ['ok' => true, 'error' => '', 'created' => $created, 'notice' => 'studio_applied'];
}

/**
 * Удаление пользовательского шаблона.
 *
 * @return array{ok: bool, error: string, id: string}
 */
function templateStudioDelete(string $id): array
{
    if (!tableExists('page_template')) {
        return ['ok' => false, 'error' => 'Таблицы шаблонов нет — примените обновление ядра.', 'id' => ''];
    }
    if (templateStudioFind($id) === null) {
        return ['ok' => false, 'error' => 'Шаблон не найден — обновите список.', 'id' => ''];
    }

    run('DELETE FROM ' . t('page_template') . ' WHERE id = ?', [$id]);
    logInfo('studio.template_deleted', ['id' => $id]);

    return ['ok' => true, 'error' => '', 'id' => $id];
}

/**
 * Перестановка блока в сохранённом шаблоне. Порядок пересобирается целиком, чтобы в JSON
 * не осталось пропусков; поля блоков не меняются — меняется только их последовательность.
 *
 * @return array{ok: bool, error: string, notice: string}
 */
function templateStudioMove(string $id, int $from, int $to): array
{
    if (!tableExists('page_template')) {
        return ['ok' => false, 'error' => 'Таблицы шаблонов нет — примените обновление ядра.', 'notice' => ''];
    }

    $template = templateStudioFind($id);
    if ($template === null) {
        return ['ok' => false, 'error' => 'Шаблон не найден — обновите список.', 'notice' => ''];
    }

    $sections = $template['sections'];
    $count = count($sections);
    if ($from < 0 || $from >= $count || $to < 0 || $to >= $count) {
        return ['ok' => false, 'error' => 'Блок не найден — обновите список.', 'notice' => ''];
    }
    if ($from === $to) {
        return ['ok' => true, 'error' => '', 'notice' => 'studio_moved'];
    }

    $moved = $sections[$from];
    array_splice($sections, $from, 1);
    array_splice($sections, $to, 0, [$moved]);

    $written = templateStudioWriteSections($id, $sections);
    if (($written['ok'] ?? false) !== true) {
        return ['ok' => false, 'error' => (string) ($written['error'] ?? 'Не удалось сохранить набор блоков.'), 'notice' => ''];
    }

    logInfo('studio.section_moved', ['id' => $id, 'from' => $from, 'to' => $to]);

    return ['ok' => true, 'error' => '', 'notice' => 'studio_moved'];
}
