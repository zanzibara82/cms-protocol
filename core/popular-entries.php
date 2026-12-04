<?php

declare(strict_types=1);

// Вклад конструктора «Популярные записи»: список берётся из живых данных, а не из вручную
// заполненных строк. Источник задаётся настройками секции: `news` или `type:<slug>` типа записей.
// Ограничение выборки фиксированным числом 12 в SQL, а нужное количество берём срезом в PHP — так в запрос
// не попадает пользовательское число.

/**
 * @param list<array<string, mixed>> $kinds
 * @return list<array<string, mixed>>
 */
function popularEntriesBlockKinds(array $kinds): array
{
    $kinds[] = [
        'kind' => 'popular_entries',
        'name' => 'Популярные записи',
        'fields' => [
            ['key' => 'source', 'label' => 'Источник', 'hint' => 'news — материалы раздела, или type:<slug> типа записей.'],
            ['key' => 'limit', 'label' => 'Сколько показать', 'hint' => 'От 1 до 12; пусто — три записи.'],
        ],
    ];

    return $kinds;
}

/** @param array<string, mixed> $settings */
function popularEntriesLimit(array $settings): int
{
    $limit = (int) ($settings['limit'] ?? 3);

    return max(1, min(12, $limit));
}

/**
 * @param array<string, mixed> $settings
 * @param array<string, string> $head
 */
function popularEntriesHtml(string $html, array $settings, array $head): string
{
    $source = trim((string) ($settings['source'] ?? ''));
    $limit = popularEntriesLimit($settings);
    $cards = [];

    if ($source === 'news' && isAppActive('news') && tableExists('news_item')) {
        $rows = all(
            'SELECT slug, title, lead_text, cover FROM ' . t('news_item')
            . ' WHERE status = ? AND (published_at IS NULL OR published_at <= ?)'
            . ' ORDER BY pinned DESC, published_at DESC LIMIT 12',
            ['PUBLISHED', utcStamp(nowUtc())]
        );

        foreach (array_slice($rows, 0, $limit) as $row) {
            $cards[] = [
                'title' => (string) $row['title'],
                'text' => (string) ($row['lead_text'] ?? ''),
                'image' => (string) ($row['cover'] ?? ''),
                'href' => '/news/' . (string) $row['slug'],
            ];
        }
    } elseif (str_starts_with($source, 'type:') && function_exists('contentTypeBySlug')) {
        $slug = substr($source, 5);
        $type = $slug !== '' ? contentTypeBySlug($slug) : null;

        if ($type !== null && tableExists('content_entry')) {
            $rows = all(
                'SELECT slug, title, seo_description FROM ' . t('content_entry')
                . ' WHERE type_id = ? AND status = ? ORDER BY published_at DESC LIMIT 12',
                [(string) $type['id'], 'published']
            );

            foreach (array_slice($rows, 0, $limit) as $row) {
                $cards[] = [
                    'title' => (string) $row['title'],
                    'text' => (string) ($row['seo_description'] ?? ''),
                    'image' => '',
                    'href' => '/' . $slug . '/' . (string) $row['slug'],
                ];
            }
        }
    }

    if ($cards === []) {
        return $html;
    }

    return $html . partial('sections/popular_entries', ['cards' => $cards, 'head' => $head]);
}
