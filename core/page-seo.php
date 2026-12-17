<?php

declare(strict_types=1);

// SEO вкладка контентных страниц. Значения лежат отдельной строкой tbl_page_seo (page_id '' —
// главная), поэтому не нужно править перечисления колонок в createPage/updatePage/duplicate/trash,
// и ревизии страницы продолжают хранить снимок в уже существующем слоте 'seo'.
//
// Фильтр page_meta ставится с приоритетом 20: после SEO-приложения, но с проверкой уже собранного
// head, чтобы не печатать второй canonical и второй набор Open Graph.

/** @var array<string, int> */
const PAGE_SEO_MAX = [
    'seo_title' => 190,
    'h1' => 190,
    'seo_description' => 500,
    'canonical' => 255,
    'og_title' => 190,
    'og_description' => 500,
    'og_image' => 255,
];

/** @var array<string, string> */
const PAGE_SEO_SCHEMA_MODES = [
    'auto' => 'Автоматическая разметка',
    'none' => 'Без разметки',
];

/** @return array<string, string> */
function pageSeoDefaults(): array
{
    return [
        'seo_title' => '',
        'h1' => '',
        'seo_description' => '',
        'canonical' => '',
        'robots' => 'index, follow',
        'og_title' => '',
        'og_description' => '',
        'og_image' => '',
        'schema_mode' => 'auto',
    ];
}

/**
 * Чтение строки SEO. Отсутствующая таблица или строка — не ошибка: страница работает с пустыми
 * значениями и подхватывает заголовок и описание из ядра.
 *
 * @return array<string, string>
 */
function pageSeoByPageId(string $pageId): array
{
    $defaults = pageSeoDefaults();

    try {
        $row = one('SELECT seo_title, h1, seo_description, canonical, robots, og_title,'
            . ' og_description, og_image, schema_mode FROM ' . t('page_seo') . ' WHERE page_id = ? LIMIT 1', [$pageId]);
    } catch (Throwable) {
        return $defaults;
    }

    if ($row === null) {
        return $defaults;
    }

    foreach ($defaults as $key => $_) {
        $defaults[$key] = (string) ($row[$key] ?? $defaults[$key]);
    }

    return $defaults;
}

/**
 * Проверка локального пути: картинка и относительный канонический адрес живут на этом сайте.
 */
function pageSeoLocalPath(string $value, int $max): bool
{
    if ($value === '' || mb_strlen($value) > $max || !str_starts_with($value, '/') || str_starts_with($value, '//')) {
        return false;
    }

    if (preg_match('/[\x00-\x1F\\\\]/', $value) === 1 || preg_match('/(^|\/)\.\.(\/|$)/', $value) === 1) {
        return false;
    }

    return true;
}

/**
 * Приведение формы к строкам и проверка ограничений. Возвращает готовые значения или причину
 * отказа — как у других форм ядра.
 *
 * @param array<string, mixed> $values
 * @return array{ok: bool, error: string, values: array<string, string>}
 */
function pageSeoValidate(array $values, bool $pageNoindex = false): array
{
    $clean = pageSeoDefaults();
    $fail = static fn (string $error): array => ['ok' => false, 'error' => $error, 'values' => $clean];

    foreach ($clean as $key => $_) {
        $clean[$key] = trim((string) ($values[$key] ?? ''));
    }

    $labels = [
        'seo_title' => 'SEO Title',
        'h1' => 'H1',
        'seo_description' => 'Meta Description',
        'og_title' => 'Open Graph Title',
        'og_description' => 'Open Graph Description',
    ];
    foreach ($labels as $key => $label) {
        if (mb_strlen($clean[$key]) > PAGE_SEO_MAX[$key]) {
            return $fail('Поле «' . $label . '» длиннее ' . PAGE_SEO_MAX[$key] . ' символов.');
        }
    }

    $canonical = $clean['canonical'];
    if ($canonical !== '') {
        $site = rtrim((string) configValue('SITE_URL', ''), '/');
        if (pageSeoLocalPath($canonical, PAGE_SEO_MAX['canonical'])) {
            $clean['canonical'] = $canonical;
        } elseif ($site !== '' && str_starts_with($canonical, $site . '/')) {
            $clean['canonical'] = $canonical;
        } else {
            return $fail('Канонический адрес должен быть путём на этом сайте или полным адресом этого сайта.');
        }
    }

    if ($clean['og_image'] !== '') {
        if (!pageSeoLocalPath($clean['og_image'], PAGE_SEO_MAX['og_image'])
            || preg_match('/\.(png|jpe?g|webp)$/i', $clean['og_image']) !== 1) {
            return $fail('Картинка Open Graph должна быть локальным файлом jpg, png или webp.');
        }
    }

    $index = (string) ($values['seo_index'] ?? '') === '1';
    $follow = (string) ($values['seo_follow'] ?? '') === '1';
    $clean['robots'] = ($pageNoindex || !$index ? 'noindex' : 'index') . ', ' . ($follow ? 'follow' : 'nofollow');

    if (!array_key_exists($clean['schema_mode'], PAGE_SEO_SCHEMA_MODES)) {
        $clean['schema_mode'] = 'auto';
    }

    return ['ok' => true, 'error' => '', 'values' => $clean];
}

/**
 * Сохранение вкладки с той же проверкой версии, что и у формы полей страницы.
 *
 * @param array<string, mixed> $values
 * @param array<string, mixed> $meta
 * @return array{ok: bool, error: string}
 */
function pageSeoSave(string $pageId, array $values, ?DateTimeImmutable $now = null, array $meta = []): array
{
    if (!tableExists('page_seo')) {
        return ['ok' => false, 'error' => 'Таблицы SEO страниц нет — примените обновление ядра.'];
    }

    try {
        tx(static function () use ($pageId, $values, $now, $meta): void {
            contentRevisionEnsureBaseline('page', $pageId, $now);
            contentRevisionGuard('page', $pageId, contentRevisionMeta($meta), $now);
            $moment = utcStamp($now ?? nowUtc());

            run(
                'INSERT INTO ' . t('page_seo') . ' (page_id, seo_title, h1, seo_description, canonical,'
                . ' robots, og_title, og_description, og_image, schema_mode, created_at, updated_at)'
                . ' VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
                . ' ON DUPLICATE KEY UPDATE seo_title = VALUES(seo_title), h1 = VALUES(h1),'
                . ' seo_description = VALUES(seo_description), canonical = VALUES(canonical),'
                . ' robots = VALUES(robots), og_title = VALUES(og_title),'
                . ' og_description = VALUES(og_description), og_image = VALUES(og_image),'
                . ' schema_mode = VALUES(schema_mode), updated_at = VALUES(updated_at)',
                [
                    $pageId,
                    $values['seo_title'],
                    $values['h1'],
                    $values['seo_description'],
                    $values['canonical'],
                    $values['robots'],
                    $values['og_title'],
                    $values['og_description'],
                    $values['og_image'],
                    $values['schema_mode'],
                    $moment,
                    $moment,
                ]
            );

            contentRevisionCommit('page', $pageId, $meta, $now);
        });
    } catch (ContentVersionConflict $error) {
        return ['ok' => false, 'error' => $error->getMessage()];
    } catch (Throwable $error) {
        return ['ok' => false, 'error' => 'Настройки SEO не сохранились — попробуйте ещё раз.'];
    }

    return ['ok' => true, 'error' => ''];
}

/**
 * Директива robots с учётом жёсткого флага noindex страницы.
 *
 * @param array<string, string> $seo
 */
function pageSeoRobots(array $seo, bool $noindex): string
{
    $robots = trim((string) ($seo['robots'] ?? ''));

    if ($noindex || $robots === '') {
        return $noindex ? 'noindex, nofollow' : 'index, follow';
    }

    return $robots;
}

/**
 * Head-теги страницы: канонический адрес, Open Graph и автоматическая разметка.
 * Все атрибуты проходят через e(), JSON-LD — через jsonLdScript() с HEX-экранированием.
 *
 * @param array<string, string> $seo
 */
function pageSeoHeadTags(array $seo, string $title, string $description, string $path): string
{
    $canonical = trim((string) ($seo['canonical'] ?? ''));
    // Вкладка принимает и путь, и полный адрес своего сайта; absoluteUrl() умеет только путь,
    // поэтому готовый полный адрес не трогаем — иначе домен приклеится второй раз.
    $url = $canonical !== '' && preg_match('#^https?://#i', $canonical) === 1
        ? $canonical
        : absoluteUrl($canonical !== '' ? $canonical : $path);
    $html = '<link rel="canonical" href="' . e($url) . '">';

    $ogTitle = trim((string) ($seo['og_title'] ?? '')) !== '' ? (string) $seo['og_title'] : $title;
    $ogDescription = trim((string) ($seo['og_description'] ?? '')) !== '' ? (string) $seo['og_description'] : $description;
    $ogImage = trim((string) ($seo['og_image'] ?? ''));
    if ($ogImage === '') {
        $ogImage = '/assets/img/brand/og-default.png';
    }

    $html .= '<meta property="og:type" content="website">'
        . '<meta property="og:title" content="' . e($ogTitle) . '">'
        . '<meta property="og:description" content="' . e($ogDescription) . '">'
        . '<meta property="og:url" content="' . e($url) . '">'
        . '<meta property="og:image" content="' . e(absoluteUrl($ogImage)) . '">';

    if (($seo['schema_mode'] ?? 'auto') === 'auto') {
        $html .= jsonLdScript([
            '@context' => 'https://schema.org',
            '@type' => 'WebPage',
            'name' => $title,
            'description' => $description,
            'url' => $url,
        ]);
    }

    return $html;
}

/**
 * Приоритет 20: после приложения SEO. Если приложение уже дало canonical или OG, свои теги не
 * добавляем — дубли мешают поисковику. noindex из ядра не снимаем никогда.
 *
 * @param array<string, mixed> $meta
 * @param array<string, mixed> $data
 * @return array<string, mixed>
 */
function pageSeoPageMeta(array $meta, string $template, array $data): array
{
    $seo = $data['page_seo'] ?? null;
    if (!is_array($seo)) {
        return $meta;
    }

    $title = trim((string) ($seo['seo_title'] ?? ''));
    if ($title !== '') {
        $meta['title'] = $title;
    }

    $description = trim((string) ($seo['seo_description'] ?? ''));
    if ($description !== '') {
        $meta['description'] = $description;
    }

    $meta['robots'] = pageSeoRobots($seo, (bool) ($meta['noindex'] ?? false));

    $head = (string) ($meta['head'] ?? '');
    $tags = pageSeoHeadTags(
        $seo,
        (string) ($meta['title'] ?? ''),
        (string) ($meta['description'] ?? ''),
        (string) ($data['page_path'] ?? '/')
    );

    if (str_contains($head, 'rel="canonical"')) {
        $tags = (string) preg_replace('/<link rel="canonical"[^>]*>/', '', $tags);
    }
    if (str_contains($head, 'property="og:title"')) {
        $tags = (string) preg_replace('/<meta property="og:[^>]*>/', '', $tags);
    }
    // Разметку мог уже добавить раздел SEO или блок «Вопросы и ответы»: второй JSON-LD
    // с тем же типом только мешает поисковику.
    if (str_contains($head, 'application/ld+json')) {
        $tags = (string) preg_replace('/<script type="application\/ld\+json">.*?<\/script>/s', '', $tags);
    }
    if ($tags !== '') {
        $meta['head'] = $head . $tags;
    }

    unset($template);

    return $meta;
}

/**
 * Заголовок H1 из вкладки SEO, если он задан.
 *
 * @param array<string, string> $seo
 */
function pageSeoH1(array $seo, string $fallback): string
{
    $h1 = trim((string) ($seo['h1'] ?? ''));

    return $h1 !== '' ? $h1 : $fallback;
}
