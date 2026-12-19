<?php

declare(strict_types=1);

// Экран метаданных раздела «SEO и статистика». Гейт маршрута ('permission' => 'login')
// пускает за клавиатуру, POST-действия проверяют токен (csrfCheck) и отдают свой результат
// finishAppAction(): отказ гасит список с причиной, успех — с ключом уведомления.

// Вкладки разделены по смыслу: SEO — разметка и метаданные, статистика — посещения,
// источники и сбор данных. Адреса не меняются, чтобы не ломать внешние ссылки и ворота.
const SEO_NAV_PATHS = [
    '/seo/admin' => 'Метаданные',
    '/seo/admin/errors' => '404 и редиректы',
    '/seo/admin/audit' => 'Аудит',
    '/seo/admin/schema' => 'Разметка',
    '/seo/admin/settings' => 'Настройки',
];

const SEO_STATS_NAV_PATHS = [
    '/seo/admin/stats' => 'Обзор',
    '/seo/admin/pages' => 'Страницы',
    '/seo/admin/sources' => 'Источники',
    '/seo/admin/search' => 'Поиск',
    '/seo/admin/search/source' => 'Источник поиска',
    '/seo/admin/conversions' => 'Конверсии',
    '/seo/admin/content' => 'Контент',
    '/seo/admin/funnels' => 'Воронки',
    '/seo/admin/export' => 'Экспорт',
    '/seo/admin/api' => 'API-ключи',
];

const SEO_NOTICE_TEXT = [
    'meta_saved' => 'Метаданные сохранены.',
    'meta_deleted' => 'Метаданные удалены.',
    'stats_saved' => 'Настройки сбора сохранены.',
    'stats_purged' => 'Сырьё старше срока хранения удалено.',
    'redirect_saved' => 'Правило перехода сохранено.',
    'redirect_deleted' => 'Правило перехода удалено.',
    'errors_cleared' => 'Журнал 404 очищен.',
    'audit_done' => 'Проверка выполнена, находки пересчитаны.',
    'schema_saved' => 'Разметка сохранена.',
    'schema_deleted' => 'Разметка удалена.',
    'search_saved' => 'Настройки источника сохранены.',
    'search_connected' => 'Источник подключён: токен получен.',
    'search_disconnected' => 'Источник отключён, токены удалены.',
    'search_imported' => 'Данные источника импортированы.',
    'goal_created' => 'Цель создана.',
    'goal_enabled' => 'Цель включена.',
    'goal_disabled' => 'Цель выключена.',
    'goal_deleted' => 'Цель удалена.',
    'funnel_created' => 'Воронка создана.',
    'funnel_enabled' => 'Воронка включена.',
    'funnel_disabled' => 'Воронка выключена.',
    'funnel_deleted' => 'Воронка удалена.',
    'step_created' => 'Шаг воронки добавлен.',
    'api_key_created' => 'Ключ создан. Скопируйте его: после обновления страницы он исчезнет.',
    'api_key_revoked' => 'Ключ отозван. Обращения с ним будут получать отказ 401.',
];

/**
 * Ссылки-вкладки. Активная вкладка печатается шаблоном как разметка со статическими
 * классами; здесь — только адреса, подписи и признак активности.
 */
function seoAdminNav(string $currentPath): string
{
    // Активной считается самая длинная подходящая вкладка по обоим блокам сразу: иначе
    // корневой адрес «/seo/admin» перехватывал бы вложенные страницы статистики.
    $activeHref = '';

    foreach (array_keys(SEO_NAV_PATHS + SEO_STATS_NAV_PATHS) as $href) {
        $matches = $currentPath === $href || str_starts_with($currentPath, $href . '/');

        if ($matches && strlen($href) > strlen($activeHref)) {
            $activeHref = $href;
        }
    }

    $render = static function (array $paths, string $label) use ($activeHref): string {
        $items = '';
        foreach ($paths as $href => $tabLabel) {
            $active = $href === $activeHref;
            $class = $active
                ? 'inline-flex min-h-[44px] items-center rounded-lg bg-ink px-3 py-2 text-sm font-medium text-cream'
                : 'inline-flex min-h-[44px] items-center rounded-lg px-3 py-2 text-sm font-medium text-ink/70 hover:bg-ink/5';
            $aria = $active ? ' aria-current="page"' : '';

            $items .= '<li><a class="' . $class . '" href="' . e($href) . '"' . $aria . '>'
                . e((string) $tabLabel) . '</a></li>';
        }

        return '<nav aria-label="' . e($label) . '"><ul class="flex flex-wrap gap-2">' . $items . '</ul></nav>';
    };

    return $render(SEO_NAV_PATHS, 'Вкладки SEO')
        . $render(SEO_STATS_NAV_PATHS, 'Вкладки статистики');
}

function seoAdminNotice(): string
{
    return noticeForAdminScreen(SEO_NOTICE_TEXT);
}

/**
 * Причина отказа из сессионного flash вместе со стандартным заголовком ядра.
 *
 * @return array{alertTitle: string, alertReason: string}
 */
function seoAdminAlert(): array
{
    $reason = takeAdminFlashReason();

    return [
        'alertTitle' => adminFailureTitle($reason),
        'alertReason' => $reason,
    ];
}

/**
 * Идентификатор из адреса: обрезан по длине, как и всякий id в разделе.
 *
 * @param array<string, string> $params
 */
function seoMetaId26(array $params): string
{
    return mb_substr(trim((string) ($params['id'] ?? '')), 0, 26);
}

/**
 * Приём картинки карточки соцсети из формы метаданных: файл перетирает путь.
 *
 * Проверку и перенос делает ядро (pageImageInspect/pageImageStore) — тот же приёмник, что у
 * конструктора страниц и настроек: формат решается по содержимому, имя генерирует сервер, а
 * каталог закрыт от исполнения. Своя копия проверки здесь разошлась бы с общей на первой правке.
 *
 * @param array{errors: array<string, string>, values: array<string, mixed>} $check проверка формы; значения правятся на месте
 *
 * @return array{error: string}
 */
function seoMetaTakeImageUpload(array &$check): array
{
    $file = uploadedFile('og_image_file');

    if ($file === null) {
        return ['error' => ''];
    }

    // Пустой выбор файла браузер присылает всегда, и это не отказ: человек просто не менял картинку.
    if ((int) ($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
        return ['error' => ''];
    }

    $stored = pageImageStore($file);

    if ($stored['ok'] !== true) {
        return ['error' => $stored['error']];
    }

    $check['values']['og_image'] = $stored['href'];

    return ['error' => ''];
}

/**
 * Экран метаданных: справочник адресов и форма. По адресу /{id} открывается правка
 * выбранной записи — список и форма на одном экране.
 *
 * @param array<string, string> $params
 */
function seoAdminPage(array $params = []): void
{
    $id = seoMetaId26($params);
    $row = $id !== '' ? seoMetaById($id) : null;

    if ($id !== '' && $row === null) {
        finishAppAction(['ok' => false, 'error' => 'Такой записи уже нет — обновите список.'], '/seo/admin', '');

        return;
    }

    render('seo/admin/meta', array_merge([
        'nav' => seoAdminNav(requestPath()),
        'notice' => seoAdminNotice(),
        'rows' => seoMetaList(),
        'mode' => $row !== null ? 'edit' : 'new',
        'row' => $row,
        'robotsOptions' => SEO_META_ROBOTS_OPTIONS,
        'form' => [
            'path' => $row !== null ? (string) $row['path'] : '',
            'title' => $row !== null ? (string) ($row['title'] ?? '') : '',
            'description' => $row !== null ? (string) ($row['description'] ?? '') : '',
            'canonical' => $row !== null ? (string) ($row['canonical'] ?? '') : '',
            'robots' => $row !== null ? (string) ($row['robots'] ?? '') : '',
            'og_title' => $row !== null ? (string) ($row['og_title'] ?? '') : '',
            'og_description' => $row !== null ? (string) ($row['og_description'] ?? '') : '',
            'og_image' => $row !== null ? (string) ($row['og_image'] ?? '') : '',
            'noindex' => $row !== null ? (int) $row['noindex'] : 0,
            'in_sitemap' => $row !== null ? (int) $row['in_sitemap'] : 0,
        ],
        'errors' => [],
    ], seoAdminAlert()), ['head' => FILE_FIELD_HEAD, 'title' => 'Метаданные — SEO', 'noindex' => true]);
}

/**
 * Действия с метаданными: создать, сохранить, удалить. Правка и удаление смотрят в саму
 * строку по идентификатору из адреса — подменить чужой адрес в запросе нельзя.
 *
 * @param array<string, string> $params
 */
function seoAdminAction(array $params = []): void
{
    csrfCheck();
    $op = postString('op');
    $id = seoMetaId26($params);
    $address = '/seo/admin';
    $result = ['ok' => false, 'error' => 'Неизвестное действие с метаданными.', 'notice' => ''];

    if ($op === 'create') {
        $check = seoMetaValidate($_POST);
        $upload = seoMetaTakeImageUpload($check);

        if ($upload['error'] !== '') {
            $check['errors']['og_image'] = $upload['error'];
        }

        if ($check['errors'] === []) {
            $result = seoMetaSave($check['values']);
        } else {
            $result = ['ok' => false, 'error' => implode(' ', array_values($check['errors'])), 'notice' => ''];
        }
    }

    if ($op === 'save' || $op === 'delete') {
        $row = seoMetaById($id);

        if ($row === null) {
            $result = ['ok' => false, 'error' => 'Такой записи уже нет — обновите список.', 'notice' => ''];
        } elseif ($op === 'delete') {
            $result = seoMetaDelete($id);
        } else {
            $check = seoMetaValidate($_POST);
            $upload = seoMetaTakeImageUpload($check);

            if ($upload['error'] !== '') {
                $check['errors']['og_image'] = $upload['error'];
            }

            if ($check['errors'] === []) {
                $result = seoMetaSave($check['values'], $id);
            } else {
                $result = ['ok' => false, 'error' => implode(' ', array_values($check['errors'])), 'notice' => ''];
            }
        }
    }

    $notice = (string) ($result['notice'] ?? '');
    finishAppAction($result, $address, $notice);
}
