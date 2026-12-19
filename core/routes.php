<?php

declare(strict_types=1);

// Маршруты ядра. Разделы добавляют свои в apps/<id>/routes.php — ядро их не знает.
function registerCoreRoutes(): void
{
    addRoute('GET', '/', 'coreHome');
    addRoute('GET', '/login', 'coreLoginPage');
    addRoute('GET', '/register', 'coreRegisterPage');
    addRoute('POST', '/register', 'coreRegisterSubmit');
    addRoute('POST', '/login', 'coreLoginSubmit');
    addRoute('POST', '/logout', 'coreLogout');
    addRoute('GET', '/admin', 'coreAdminSummary', ['private' => true, 'permission' => 'login']);
    addRoute('GET', '/admin/apps', 'coreAdminApps', ['private' => true, 'permission' => 'manage']);
    addRoute('POST', '/admin/apps', 'coreAdminAppsAction', ['private' => true, 'permission' => 'manage']);
    // Конструктор — контент, а не установка приложений: право «кто правит контентом» (редактор и
    // администратор), как у админки новостей. Метка permission => 'manage' здесь не годится: гейт
    // читает её как grantsAppManage() — право установки, только администратор (core/auth.php).
    addRoute('GET', '/admin/pages', 'coreAdminPages', ['private' => true, 'permission' => 'login']);
    addRoute('POST', '/admin/pages', 'coreAdminPagesAction', ['private' => true, 'permission' => 'login']);
    addRoute('GET', '/admin/pages/home', 'coreAdminPagesHome', ['private' => true, 'permission' => 'login']);
    addRoute('POST', '/admin/pages/home', 'coreAdminPagesAction', ['private' => true, 'permission' => 'login']);
    addRoute('GET', '/admin/pages/{id}', 'coreAdminPageEdit', ['private' => true, 'permission' => 'login']);
    // Все действия конструктора — один POST-обработчик (op): точка проверки CSRF одна, как на
    // экране «Приложения». Адрес выбирает контекст: список, главная или страница.
    addRoute('POST', '/admin/pages/{id}', 'coreAdminPagesAction', ['private' => true, 'permission' => 'login']);
    // Меню шапки и подвала — тот же род контента (право login, как конструктор): экран с двумя
    // вкладками и один POST-обработчик (op) для всех пяти действий пунктов.
    addRoute('GET', '/admin/menu', 'coreAdminMenu', ['private' => true, 'permission' => 'login']);
    addRoute('POST', '/admin/menu', 'coreAdminMenuAction', ['private' => true, 'permission' => 'login']);
    // Текст и логотипы шапки/подвала — настройки контента, поэтому право то же, что у меню.
    addRoute('GET', '/admin/settings', 'coreAdminSettings', ['private' => true, 'permission' => 'login']);
    addRoute('POST', '/admin/settings', 'coreAdminSettingsAction', ['private' => true, 'permission' => 'login']);
    // Настройки пользователя: аватар и данные вошедшего сотрудника.
    addRoute('GET', '/admin/profile', 'coreAdminProfile', ['private' => true, 'permission' => 'login']);
    addRoute('POST', '/admin/profile', 'coreAdminProfileAction', ['private' => true, 'permission' => 'login']);
    // Безопасность: настройки блокировки, список забаненных адресов и журнал — только администратору.
    addRoute('GET', '/admin/security', 'coreAdminSecurity', ['private' => true, 'permission' => 'manage']);
    addRoute('GET', '/admin/api-keys', 'coreAdminApiKeys', ['private' => true, 'permission' => 'manage']);
    addRoute('POST', '/admin/api-keys', 'coreAdminApiKeysAction', ['private' => true, 'permission' => 'manage']);
    addRoute('POST', '/admin/security', 'coreAdminSecurityAction', ['private' => true, 'permission' => 'manage']);
    // Пользователи: список зарегистрированных аккаунтов и их данных — только администратору.
    addRoute('GET', '/admin/users', 'coreAdminUsers', ['private' => true, 'permission' => 'manage']);
    // Профиль конкретного аккаунта: правка данных и блокировка. Свой аккаунт правится на /admin/profile.
    addRoute('GET', '/admin/users/{id}', 'coreAdminUser', ['private' => true, 'permission' => 'manage']);
    addRoute('POST', '/admin/users/{id}', 'coreAdminUserAction', ['private' => true, 'permission' => 'manage']);
    // Общий сброс кеша: кнопки есть в настройках и в разделах тем.
    addRoute('POST', '/admin/cache/clear', 'coreCacheClear', ['private' => true, 'permission' => 'manage']);
    // Генерация текста — private POST с CSRF: ключ модели остаётся на сервере, браузер получает только текст.
    addRoute('POST', '/admin/ai/generate', 'coreAiGenerate', ['private' => true, 'permission' => 'login']);
    // Дизайн → Темы: каталог установленных тем и переключение активной. Установка темы меняет
    // оформление всего сайта, поэтому право — администратора (manage), а не редактора контента.
    addRoute('GET', '/admin/themes', 'coreAdminThemes', ['private' => true, 'permission' => 'manage']);
    addRoute('POST', '/admin/themes', 'coreAdminThemesAction', ['private' => true, 'permission' => 'manage']);
    // Дизайн → Оформление: цвета и типографика активной темы. Цвета меняют читаемость всего
    // сайта, поэтому право то же, что у установки темы, — администратора.
    addRoute('GET', '/admin/design', 'coreAdminDesign', ['private' => true, 'permission' => 'manage']);
    addRoute('POST', '/admin/design', 'coreAdminDesignAction', ['private' => true, 'permission' => 'manage']);
    // Дизайн → Библиотека шаблонов: готовые наборы блоков для страниц. Право то же, что у
    // конструктора: шаблон ставит содержимое, а не меняет оформление всего сайта.
    addRoute('GET', '/admin/templates', 'coreAdminTemplates', ['private' => true, 'permission' => 'login']);
    addRoute('POST', '/admin/templates', 'coreAdminTemplatesAction', ['private' => true, 'permission' => 'login']);
    // Дизайн → Библиотека паттернов: короткие наборы блоков для вставки в существующую страницу.
    // Право конструктора: паттерн добавляет содержимое, а не меняет оформление сайта.
    addRoute('GET', '/admin/patterns', 'coreAdminPatterns', ['private' => true, 'permission' => 'login']);
    addRoute('POST', '/admin/patterns', 'coreAdminPatternsAction', ['private' => true, 'permission' => 'login']);
    // Заявки с публичных форм: приём — публичный POST, список и действия — только администратор
    // (контакты — личные данные; портал зовёт requireAdmin, здесь право manage, как /admin/apps).
    addRoute('POST', '/lead', 'coreLeadSubmit');
    addRoute('GET', '/admin/leads', 'coreAdminLeads', ['private' => true, 'permission' => 'manage']);
    addRoute('POST', '/admin/leads', 'coreAdminLeadsAction', ['private' => true, 'permission' => 'manage']);
    addRoute('GET', '/sitemap.xml', 'coreSitemap');
    addRoute('GET', '/robots.txt', 'coreRobots');
    // RELEASE 2.1: карта сайта частями и индекс. Прежний /sitemap.xml не меняется — он остаётся
    // одной картой urlset, а индекс живёт отдельным адресом.
    addRoute('GET', '/sitemap-index.xml', 'coreSitemapIndex');
    addRoute('GET', '/sitemap/{part}', 'coreSitemapPart');
    // Ленты сайта: RSS 2.0 и Atom.
    addRoute('GET', '/feed.xml', 'coreFeedRss');
    addRoute('GET', '/feed.atom', 'coreFeedAtom');
    // Машинное API чтения: статические адреса идут перед параметрическими, сессия не нужна.
    addRoute('GET', '/api/v1/pages', 'coreApiPages', ['sessionless' => true]);
    addRoute('GET', '/api/v1/pages/{slug}', 'coreApiPage', ['sessionless' => true]);
    addRoute('GET', '/api/v1/types', 'coreApiTypes', ['sessionless' => true]);
    addRoute('GET', '/api/v1/types/{slug}', 'coreApiType', ['sessionless' => true]);
    addRoute('GET', '/api/v1/types/{slug}/{entry}', 'coreApiEntry', ['sessionless' => true]);
    // Машинная запись по отзываемому ключу. Сессии нет — CSRF проверяется режимом 'public'
    // через фильтр, который сверяет Bearer-ключ и отвечает JSON-401 без открытия сессии.
    addRoute('POST', '/api/v1/pages', 'coreApiPageCreate', ['sessionless' => true]);
    addRoute('POST', '/api/v1/pages/{slug}', 'coreApiPageUpdate', ['sessionless' => true]);
    addRoute('POST', '/api/v1/pages/{slug}/sections', 'coreApiSectionCreate', ['sessionless' => true]);
    // Предпросмотр черновика по одноразовой ссылке и сброс пароля редактора.
    addRoute('GET', '/preview/{token}', 'corePreviewPage');
    addRoute('GET', '/forgot-password', 'coreForgotPasswordPage');
    addRoute('POST', '/forgot-password', 'coreForgotPasswordSubmit');
    addRoute('GET', '/reset-password/{token}', 'coreResetPasswordPage');
    addRoute('POST', '/reset-password/{token}', 'coreResetPasswordSubmit');
    // Общие сервисы редакции: корзина, медиатека, журнал действий, журнал согласий, сквозной поиск.
    addRoute('GET', '/admin/trash', 'coreAdminTrash', ['private' => true, 'permission' => 'login']);
    addRoute('POST', '/admin/trash', 'coreAdminTrashAction', ['private' => true, 'permission' => 'login']);
    addRoute('GET', '/admin/media', 'coreAdminMedia', ['private' => true, 'permission' => 'login']);
    addRoute('POST', '/admin/media', 'coreAdminMediaAction', ['private' => true, 'permission' => 'login']);
    addRoute('GET', '/admin/audit', 'coreAdminAudit', ['private' => true, 'permission' => 'manage']);
    addRoute('GET', '/admin/consents', 'coreAdminConsents', ['private' => true, 'permission' => 'manage']);
    addRoute('GET', '/admin/consents/export', 'coreAdminConsentsExport', ['private' => true, 'permission' => 'manage']);
    addRoute('GET', '/admin/search', 'coreAdminSearch', ['private' => true, 'permission' => 'login']);
    // RELEASE 2.3: свои типы записей, конструктор полей, записи и глобальные блоки. Управление
    // типами и блоками — только администратор; список и правка записей открыты редактору, а
    // права на публикацию/архив проверяет доменная операция.
    addRoute('GET', '/admin/content', 'coreAdminContent', ['private' => true, 'permission' => 'login']);
    addRoute('POST', '/admin/content', 'coreAdminContentAction', ['private' => true, 'permission' => 'manage']);
    addRoute('GET', '/admin/content/types/new', 'coreAdminContentTypeNew', ['private' => true, 'permission' => 'manage']);
    addRoute('POST', '/admin/content/types/new', 'coreAdminContentTypeSave', ['private' => true, 'permission' => 'manage']);
    addRoute('GET', '/admin/content/types/{id}', 'coreAdminContentTypeEdit', ['private' => true, 'permission' => 'manage']);
    addRoute('POST', '/admin/content/types/{id}', 'coreAdminContentTypeAction', ['private' => true, 'permission' => 'manage']);
    addRoute('GET', '/admin/content/types/{id}/entries', 'coreAdminContentEntries', ['private' => true, 'permission' => 'login']);
    addRoute('POST', '/admin/content/types/{id}/entries', 'coreAdminContentEntriesAction', ['private' => true, 'permission' => 'login']);
    // Отдельная форма новой записи: обязательные поля проверяет домен, поэтому создание из списка
    // одним нажатием молча потеряло бы значения. Сюда ведёт кнопка «Новая запись».
    addRoute('GET', '/admin/content/types/{id}/entries/new', 'coreAdminContentEntryNew', ['private' => true, 'permission' => 'login']);
    addRoute('POST', '/admin/content/types/{id}/entries/new', 'coreAdminContentEntryCreate', ['private' => true, 'permission' => 'login']);
    addRoute('GET', '/admin/content/entries/{id}', 'coreAdminContentEntryEdit', ['private' => true, 'permission' => 'login']);
    addRoute('POST', '/admin/content/entries/{id}', 'coreAdminContentEntryAction', ['private' => true, 'permission' => 'login']);
    addRoute('GET', '/admin/content/blocks', 'coreAdminContentBlocks', ['private' => true, 'permission' => 'manage']);
    addRoute('GET', '/admin/content/blocks/new', 'coreAdminContentBlockNew', ['private' => true, 'permission' => 'manage']);
    addRoute('POST', '/admin/content/blocks/new', 'coreAdminContentBlockSave', ['private' => true, 'permission' => 'manage']);
    addRoute('GET', '/admin/content/blocks/{id}', 'coreAdminContentBlockEdit', ['private' => true, 'permission' => 'manage']);
    addRoute('POST', '/admin/content/blocks/{id}', 'coreAdminContentBlockAction', ['private' => true, 'permission' => 'manage']);
    // RELEASE 2.2: история версий, сравнение, согласование, комментарии, задачи, расписание
    // и уведомления. Экран доступен вошедшему редактору; точные права проверяет обработчик.
    addRoute('GET', '/admin/editorial', 'coreAdminEditorial', ['private' => true, 'permission' => 'login']);
    addRoute('POST', '/admin/editorial', 'coreAdminEditorialAction', ['private' => true, 'permission' => 'login']);
    addRoute('GET', '/admin/notifications', 'coreAdminNotifications', ['private' => true, 'permission' => 'login']);
    addRoute('POST', '/admin/notifications', 'coreAdminNotificationsAction', ['private' => true, 'permission' => 'login']);
    // Страницы живут на /{slug} одним сегментом, поэтому маршрут идёт в конец реестра: точные
    // пути ядра и разделов выигрывают по построению сортировки (router.php ставит статические
    // раньше параметрических), а {slug} ограничен «[^/]+» и не отбирает у разделов их подразделы.
    // RELEASE 2.3: карточка записи пользовательского типа — два сегмента; список типа разбирает
    // corePage по первому сегменту, потому что /{slug} у страницы уже занят.
    addRoute('GET', '/{type}/{entry}', 'coreContentEntryPage');
    addRoute('GET', '/{slug}', 'corePage');
}

/** @param array<string, string> $params */
function coreHome(array $params = []): void
{
    $seo = pageSeoByPageId(PAGES_HOME_ID);
    $lang = localizationCurrent();
    $homeTranslation = translationLoad('page', PAGES_HOME_ID, $lang);
    $description = ($homeTranslation['description'] ?? '') !== ''
        ? (string) $homeTranslation['description']
        : 'Новости, курсы и объявления школы английского языка.';

    render('home', [
        'sections' => translationApplySections(homeSections(true), $lang),
        'seo' => $seo,
        'page_seo' => $seo,
        'page_path' => '/',
    ], [
        'title' => (string) configValue('SITE_NAME', 'Школа'),
        'description' => $description,
        'layout' => homeLayout(),
    ]);
}

/**
 * Публичная страница /{slug}: блоки, черновик-предпросмотр и 301 прежнего адреса.
 *
 * @param array<string, string> $params
 */
function corePage(array $params = []): void
{
    $slug = (string) ($params['slug'] ?? '');

    // RELEASE 2.3: активный тип записей занимает первый сегмент раньше страницы. Создать страницу
    // с таким адресом нельзя (pageSlugTaken), поэтому две сущности не спорят за один /{slug}.
    if (function_exists('contentTypePublicDispatch') && contentTypePublicDispatch($slug)) {
        return;
    }

    // Прежний адрес ведёт на живой адрес страницы. Черновик-владелец отвечает как несуществующий:
    // 301 выдал бы существование скрытой страницы.
    $owner = pageByOldSlug($slug);

    if ($owner !== null && (string) $owner['status'] === PAGES_STATUS_PUBLISHED) {
        redirect('/' . (string) $owner['slug'], 301);
    }

    $page = findPage($slug);

    if ($page === null) {
        // Прежний адрес типа записей: переезд раздела не должен ломать внешние ссылки. Архивный
        // тип адреса не держит — иначе он выдал бы существование снятого раздела.
        $oldType = function_exists('contentTypeOldSlug') ? contentTypeOldSlug($slug) : null;

        if ($oldType !== null && $oldType['archived_at'] === null) {
            redirect('/' . (string) $oldType['slug'], 301);
        }

        notFound();
    }

    $published = (string) $page['status'] === PAGES_STATUS_PUBLISHED;

    // Черновик виден редактору прямым адресом — предпросмотр; всем остальным страница отвечает
    // ровно как несуществующая (notFound(): фильтры приложений на not_found остаются живыми).
    if (!$published && !roleGrantsManage(currentUser())) {
        notFound();
    }

    $seo = pageSeoByPageId((string) $page['id']);

    // Перевод подменяет только текст: адрес, порядок блоков, видимость и SEO-настройки остаются
    // теми же, что на языке автора. Пустой перевод означает «показывать оригинал».
    $lang = localizationCurrent();
    $page = translationApplyPage($page, $lang);

    render('page', [
        'sections' => translationApplySections(pageSections((string) $page['id'], true), $lang),
        'page' => $page,
        'preview' => !$published,
        'seo' => $seo,
        'page_seo' => $seo,
        'page_path' => '/' . (string) $page['slug'],
    ], [
        'title' => (string) $page['title'],
        'description' => (string) $page['description'],
        'noindex' => !$published || (int) $page['noindex'] === 1,
        // Макет страницы задаёт каркас: шапку, подвал и боковые панели. Значение пришло из базы,
        // поэтому проверяется правилом, а не доверяется как есть.
        'layout' => pageLayoutPlan($page['layout'] ?? null)['layout'],
    ]);
}

/** @param array<string, string> $params */
/** @param array<string, string> $params */
function coreRegisterPage(array $params = []): void
{
    if (!registrationEnabled() || currentUser() !== null) {
        notFound();
    }

    render('register', [
        'error' => '',
        'name' => '',
        'email' => '',
        'notice' => (string) (noticeOfRequest(CORE_NOTICE_TEXT) ?? ''),
    ], ['title' => 'Регистрация', 'noindex' => true]);
}

/** @param array<string, string> $params */
function coreRegisterSubmit(array $params = []): void
{
    csrfCheck();

    if (!registrationEnabled()) {
        notFound();
    }

    $values = [
        'name' => postString('name'),
        'email' => postString('email'),
        'password' => postString('password'),
        'password_again' => postString('password_again'),
    ];
    $created = registrationCreate($values);

    if (($created['ok'] ?? false) !== true) {
        render('register', [
            'error' => (string) ($created['error'] ?? 'Не удалось зарегистрировать.'),
            'name' => (string) ($created['name'] ?? ''),
            'email' => (string) ($created['email'] ?? ''),
            'notice' => '',
        ], ['title' => 'Регистрация', 'noindex' => true]);

        return;
    }

    $user = (array) ($created['user'] ?? []);
    loginUser($user);
    auditLog('auth.register', 'user', (string) ($user['id'] ?? ''), [], 'Регистрация посетителя');
    redirectWithNotice('/', 'registration_completed');
}

/** @param array<string, string> $params */
function coreLoginPage(array $params = []): void
{
    if (currentUser() !== null) {
        redirect('/admin');
    }

    // Глубинная ссылка переживает страницу входа: она уезжает в форме скрытым полем,
    // поэтому гейт из задачи 8 досылает её до редиректа после входа.
    $queryNext = queryString('next', '');
    $next = is_string($queryNext) && isInternalNextPath($queryNext) ? $queryNext : '';

    render('login', [
        'error' => '',
        'email' => queryString('email', ''),
        'next' => $next,
        'notice' => (string) (noticeOfRequest(CORE_NOTICE_TEXT) ?? ''),
    ], ['title' => 'Вход', 'noindex' => true]);
}

/** @param array<string, string> $params */
function coreLoginSubmit(array $params = []): void
{
    csrfCheck();

    $email = postString('email');
    $result = attemptLogin($email, postString('password'));

    // Скрытое поле формы — основной путь для глубинной ссылки, строка адреса остаётся запасным;
    // фильтр тот же, что и на странице входа: чужой домен не проходит ни одним способом.
    $queryNext = queryString('next', '');
    $rawNext = postString('next') !== '' ? postString('next') : (is_string($queryNext) ? $queryNext : '');
    $next = isInternalNextPath($rawNext) ? $rawNext : '';

    if ($result['ok'] === false) {
        // Введённый адрес возвращается в форму, текст ошибки — общий: он не выдаёт, есть ли аккаунт.
        render('login', [
            'error' => (string) $result['error'],
            'email' => $email,
            'next' => $next,
            'notice' => '',
        ], ['title' => 'Вход', 'noindex' => true]);

        return;
    }

    $user = $result['user'];
    auditLog('auth.login', 'user', (string) $user['id'], ['email' => (string) $user['email']], 'Вход в админку');

    redirect($next !== '' ? $next : '/admin');
}

/** @param array<string, string> $params */
function coreLogout(array $params = []): void
{
    csrfCheck();

    $user = currentUser();

    if (is_array($user)) {
        auditLog('auth.logout', 'user', (string) $user['id'], ['email' => (string) $user['email']], 'Выход из админки');
    }

    logoutUser();
    redirectWithNotice('/', 'signed-out');
}

/** @param array<string, string> $params */
function coreSitemap(array $params = []): void
{
    respond(200, sitemapXml(), [
        'Content-Type' => 'application/xml; charset=utf-8',
        // Карта сайта меняется редко, а пересчёт на каждый запрос бьёт по базе.
        'Cache-Control' => 'public, max-age=3600',
    ]);
}

/** @param array<string, string> $params */
function coreRobots(array $params = []): void
{
    respond(200, robotsTxt(), [
        'Content-Type' => 'text/plain; charset=utf-8',
        'Cache-Control' => 'public, max-age=3600',
    ]);
}

// ---------------------------------------------------------------------------
// RELEASE 2.1: карта сайта частями, ленты, предпросмотр по ссылке, сброс пароля
// ---------------------------------------------------------------------------

/** @param array<string, string> $params */
function coreSitemapIndex(array $params = []): void
{
    respond(200, sitemapIndexXml(), [
        'Content-Type' => 'application/xml; charset=utf-8',
        'Cache-Control' => 'public, max-age=3600',
    ]);
}

/** @param array<string, string> $params */
function coreSitemapPart(array $params = []): void
{
    $part = (int) ($params['part'] ?? 0);
    $xml = sitemapPartXml($part);

    if ($xml === '') {
        notFound('Такой части карты сайта нет.');
    }

    respond(200, $xml, [
        'Content-Type' => 'application/xml; charset=utf-8',
        'Cache-Control' => 'public, max-age=3600',
    ]);
}

/** @param array<string, string> $params */
function coreFeedRss(array $params = []): void
{
    respond(200, rssFeedXml(), [
        'Content-Type' => 'application/rss+xml; charset=utf-8',
        'Cache-Control' => 'public, max-age=3600',
    ]);
}

/** @param array<string, string> $params */
function coreFeedAtom(array $params = []): void
{
    respond(200, atomFeedXml(), [
        'Content-Type' => 'application/atom+xml; charset=utf-8',
        'Cache-Control' => 'public, max-age=3600',
    ]);
}

/**
 * Предпросмотр черновика по ссылке: токен живёт в базе хешем, страница печатается без шапки
 * админки и с запретом индексирования и хранения. Ссылка не даёт править — только смотреть.
 *
 * @param array<string, string> $params
 */
function corePreviewPage(array $params = []): void
{
    $row = previewTokenResolve((string) ($params['token'] ?? ''));

    if ($row === null) {
        notFound('Ссылка предпросмотра недействительна или устарела.');
    }

    $page = pageById((string) $row['page_id']);

    if ($page === null) {
        notFound('Страница предпросмотра больше не существует.');
    }

    render('page', [
        'sections' => pageSections((string) $page['id'], true),
        'page' => $page,
        'preview' => true,
    ], [
        'title' => 'Предпросмотр — ' . (string) $page['title'],
        'description' => (string) $page['description'],
        'noindex' => true,
    ]);
}

/** @param array<string, string> $params */
function coreForgotPasswordPage(array $params = []): void
{
    if (currentUser() !== null) {
        redirect('/admin');
    }

    render('forgot-password', [
        'error' => '',
        'email' => '',
        'notice' => (string) (noticeOfRequest(CORE_NOTICE_TEXT) ?? ''),
    ], ['title' => 'Сброс пароля', 'noindex' => true]);
}

/** @param array<string, string> $params */
function coreForgotPasswordSubmit(array $params = []): void
{
    csrfCheck();

    $email = postString('email');
    $result = passwordResetRequest($email);

    if (($result['ok'] ?? false) !== true) {
        render('forgot-password', [
            'error' => (string) ($result['error'] ?? 'Не удалось отправить письмо.'),
            'email' => $email,
            'notice' => '',
        ], ['title' => 'Сброс пароля', 'noindex' => true]);

        return;
    }

    redirectWithNotice('/forgot-password', 'password-reset-sent');
}

/** @param array<string, string> $params */
function coreResetPasswordPage(array $params = []): void
{
    $raw = (string) ($params['token'] ?? '');
    $row = passwordResetTokenRow($raw);

    if ($row === null) {
        notFound('Ссылка сброса недействительна или устарела.');
    }

    render('reset-password', [
        'token' => $raw,
        'email' => (string) $row['email'],
        'error' => '',
    ], ['title' => 'Новый пароль', 'noindex' => true]);
}

/** @param array<string, string> $params */
function coreResetPasswordSubmit(array $params = []): void
{
    csrfCheck();

    $raw = (string) ($params['token'] ?? '');
    $row = passwordResetTokenRow($raw);

    if ($row === null) {
        notFound('Ссылка сброса недействительна или устарела.');
    }

    $result = passwordResetByToken($raw, postString('password'), postString('password_confirm'));

    if (($result['ok'] ?? false) !== true) {
        render('reset-password', [
            'token' => $raw,
            'email' => (string) $row['email'],
            'error' => (string) ($result['error'] ?? 'Пароль не изменился.'),
        ], ['title' => 'Новый пароль', 'noindex' => true]);

        return;
    }

    redirectWithNotice('/login', 'password-reset-done');
}

/** @param array<string, string> $params */
function coreAdminSummary(array $params = []): void
{
    $apps = [];
    foreach (appInstallations() as $id => $row) {
        // Ядро — не раздел: у него нет ни манифеста, ни вкладки, ни кнопки «Выключить».
        if ($id === 'core') {
            continue;
        }

        $manifest = appManifest((string) $id);
        $nav = (array) ($manifest['adminNav'] ?? []);
        $first = is_array($nav[0] ?? null) ? (string) ($nav[0]['href'] ?? '/admin/apps') : '/admin/apps';

        $apps[] = [
            'title' => (string) ($manifest['title'] ?? $id),
            'href' => $first,
            // enabled приходит то числом, то строкой — зависит от драйвера и режима подготовки,
            // поэтому сравниваем после приведения к int.
            'state' => (int) $row['enabled'] === 1 ? 'Включён, версия ' . (string) $row['version'] : 'Выключен',
        ];
    }

    render('admin/summary', [
        'notice' => noticeForAdminScreen(CORE_NOTICE_TEXT),
        'siteName' => getOption('site_name', (string) configValue('SITE_NAME', '')),
        'adminEmail' => getOption('admin_email'),
        'users' => (int) value('SELECT COUNT(*) FROM ' . t('user')),
        'apps' => $apps,
        // Версия движка на хостинге: обновление безопасности 21 октября 2026 года
        // (CVE-2026-109618, CVE-2026-109619) администратор должен видеть сразу, а не в
        // журнале ошибок. Список безопасных версий живёт в core/version.php.
        'phpVersion' => PHP_VERSION,
        'phpState' => corePhpSecurityState(),
        'phpHint' => corePhpSecurityHint(),
    ], ['title' => 'Сводка — админка', 'noindex' => true]);
}

/** @param array<string, string> $params */
function coreAdminApps(array $params = []): void
{
    $rows = [];
    foreach (appManifests() as $id => $manifest) {
        $state = appState((string) $id);
        $rows[] = [
            'id' => (string) $id,
            'title' => (string) $manifest['title'],
            'state' => (string) $state['state'],
            'dbVersion' => (string) $state['dbVersion'],
            'manifestVersion' => (string) $state['manifestVersion'],
            'reason' => (string) $state['reason'],
        ];
    }

    // Причина сбоя приезжает из сессионного flash, а не из адресной строки: текст драйвера не должен
    // светиться в URL, истории браузера и access-логах. Где причина лежит и как называется — знает
    // только пара помощников core/notice.php, экраны раздела пользуются теми же.
    $alertReason = takeAdminFlashReason();
    $alertTitle = adminFailureTitle($alertReason);
    $notice = noticeForAdminScreen(CORE_NOTICE_TEXT);

    render('admin/apps', [
        'notice' => $notice,
        'alertTitle' => $alertTitle,
        'alertReason' => $alertReason,
        'coreVersion' => CORE_VERSION,
        'corePending' => coreSqlPending(),
        'apps' => $rows,
    ], ['title' => 'Приложения — админка', 'noindex' => true]);
}

// Все действия — один обработчик: намерение приходит полем op, а не адресом. Так страж
// CsrfCoverageTest видит одну точку проверки, а журнал — одно событие на действие.
/** @param array<string, string> $params */
function coreAdminAppsAction(array $params = []): void
{
    csrfCheck();

    // Право «управлять приложениями» проверяет гейт маршрута (permission => 'manage' в core/router.php),
    // и только он: повторная сверка роли в обработчике дала бы второй источник истины о праве.
    $op = postString('op');
    $app = postString('app');

    if ($op === 'update-core') {
        $plan = planApp('core');
        $result = $plan->isEmpty() ? ['ok' => true, 'error' => ''] : applyApp($plan);

        if (($result['ok'] ?? false) === true && !$plan->isEmpty()) {
            auditLog('core.update', 'core', '', [], 'Ядро обновлено');
        }

        finishAppAction($result, '/admin/apps', $plan->isEmpty() ? '' : 'core-updated');

        return;
    }

    if ($app === '' || appManifest($app) === null) {
        finishAppAction(['ok' => false, 'error' => 'Раздел не найден в сборке.'], '/admin/apps', '');
    }

    $result = match ($op) {
        'install' => installApp($app),
        'update' => updateApp($app),
        'disable' => setAppEnabled($app, false),
        'enable' => setAppEnabled($app, true),
        default => ['ok' => false, 'error' => 'Неизвестное действие.'],
    };

    $notice = match ($op) {
        'install' => 'installed',
        'update' => 'updated',
        'disable' => 'disabled',
        'enable' => 'enabled',
        default => '',
    };

    if (($result['ok'] ?? false) === true) {
        $manifest = appManifest($app);
        $title = $manifest === null ? $app : (string) $manifest['title'];
        auditLog('app.' . $op, 'app', $app, [], $title . ' — действие «' . $op . '»');
    }

    finishAppAction($result, '/admin/apps', $notice);
}

// ---------------------------------------------------------------------------
// Конструктор страниц: список, редакторы, один POST-обработчик действий
// ---------------------------------------------------------------------------

/** @return list<array{id: string, title: string, slug: string, status: string, noindex: string, updated: string}> */
function pagesAdminList(): array
{
    // Главная живёт без строки tbl_page, но в списке она первая — редактируется тем же редактором,
    // что и остальные страницы, только по адресу /admin/pages/home.
    $rows = [[
        'id' => PAGES_HOME_ID,
        'title' => 'Главная страница',
        'slug' => '',
        'status' => 'Опубликована',
        'noindex' => '—',
        'updated' => '—',
    ]];
    // Список конструктора ограничен сверху, как справочники новостей (рубрики, теги, блоки):
    // страж производительности требует у однострочного all() предел выгрузки.
    foreach (all('SELECT id, title, slug, status, noindex, updated_at FROM ' . t('page') . ' ORDER BY updated_at DESC, id ASC LIMIT 500') as $row) {
        $rows[] = [
            'id' => (string) $row['id'],
            'title' => (string) $row['title'],
            'slug' => (string) $row['slug'],
            'status' => (string) $row['status'] === PAGES_STATUS_PUBLISHED ? 'Опубликовано' : 'Черновик',
            'noindex' => (int) $row['noindex'] === 1 ? 'Да' : 'Нет',
            'updated' => (string) $row['updated_at'],
        ];
    }

    return $rows;
}

/**
 * Поля страницы из формы конструктора. Статус не доверяет POST: чужое значение означало бы
 * черновик, который никто не выбирал.
 *
 * @return array<string, mixed>
 */
function pagesPageValuesFromPost(): array
{
    $status = postString('status');

    return [
        'title' => postString('title'),
        'slug' => postString('slug'),
        'description' => postString('description'),
        'status' => in_array($status, PAGES_STATUSES, true) ? $status : PAGES_STATUS_DRAFT,
        'noindex' => postString('noindex'),
        // Макет проверяется правилом: чужая строка из формы означает стандартный каркас,
        // а не страницу без шапки и подвала.
        'layout' => pageLayoutPlan(postString('layout'))['layout'],
    ];
}

/**
 * Поля секции из формы конструктора: списки кнопок и items собираются из строк с индексами
 * (образец — характеристики доски), пустые строки отбрасываются в pagesFormRows; настройки
 * вклада едут в JSON как есть — их смысл знает вклад приложения, не ядро.
 *
 * Состав полей решает вид: у «Карточек» нет примечания и общей картинки, у шагов нет кнопок и
 * ссылок в строке. Поле, которого форма вида не печатает, остаётся прежним значением: скрытое
 * поле не должно стирать данные, до которых человек не добрался. Лишние подполя строки тоже не
 * сохраняются — pagesFormRows читает только ключи вида.
 *
 * @param array<string, mixed>|null $existing прежняя строка секции при сохранении
 * @return array<string, mixed>
 */
function pagesSectionValuesFromPost(?array $existing = null): array
{
    $post = postAll();
    $kind = postString('kind');
    $allowed = pagesKindFieldsOf($kind);
    $allows = static fn (string $key): bool => in_array($key, $allowed, true);
    $kept = static fn (string $key): string => array_key_exists($key, $post)
        ? postString($key)
        : (string) ($existing[$key] ?? '');
    $existingButtons = is_array($existing['buttons'] ?? null) ? array_values((array) $existing['buttons']) : [];
    $existingItems = is_array($existing['items'] ?? null) ? array_values((array) $existing['items']) : [];
    $existingSettings = is_array($existing['settings'] ?? null) ? (array) $existing['settings'] : [];
    $itemKeys = [];
    foreach (pagesKindItemFieldsOf($kind) as $field) {
        $itemKeys[] = $field['key'];
    }

    return [
        'kind' => $kind,
        'anchor' => postString('anchor'),
        'badge' => postString('badge'),
        'title' => postString('title'),
        'lead_text' => postString('lead_text'),
        // У вида без примечания и картинки ключей в POST нет — прежние значения остаются.
        'note' => $allows('note') ? $kept('note') : (string) ($existing['note'] ?? ''),
        'image' => $allows('image') ? $kept('image') : (string) ($existing['image'] ?? ''),
        'image_alt' => $allows('image') ? $kept('image_alt') : (string) ($existing['image_alt'] ?? ''),
        // Вёрстка есть только у float и files; у остальных видов ключа в POST нет — прежнее
        // значение остаётся, как у примечания и картинки.
        'layout' => $allows('layout') ? $kept('layout') : (string) ($existing['layout'] ?? ''),
        // Ширина контейнера есть у всех видов — это не поле вида, а свойство секции.
        'width' => sectionWidthOf(postString('width')),
        'width_custom' => postInt('width_custom') ?? PAGE_CONTAINER_CUSTOM_MAX,
        'buttons' => $allows('buttons') && array_key_exists('buttons', $post)
            ? pagesFormRows($post['buttons'], ['label', 'href', 'blank'])
            : $existingButtons,
        'items' => $allows('items') && array_key_exists('items', $post)
            ? pagesFormRows($post['items'], $itemKeys)
            : $existingItems,
        // Настройки присылает вклад приложения либо свой вид ядра (например, автопрокрутка);
        // если поле не пришло, прежние значения сохраняются.
        'settings' => (static function () use ($post, $existingSettings): array {
            $settings = array_key_exists('settings', $post)
                ? pagesSettingsOf($post['settings'])
                : $existingSettings;

            if (postString('settings_reset') === '1') {
                // Неотмеченный чекбокс отсутствует в POST: пишем «0» только для известных флажков.
                foreach (['autoplay'] as $flag) {
                    if (!array_key_exists($flag, $settings)) {
                        $settings[$flag] = '0';
                    }
                }
            }

            return $settings;
        })(),
        'visible' => postString('visible') !== '0',
    ];
}

/** @param array<string, string> $params */
function coreAdminPages(array $params = []): void
{
    $alertReason = takeAdminFlashReason();

    render('admin/pages', [
        'notice' => noticeForAdminScreen(CORE_NOTICE_TEXT),
        'alertTitle' => adminFailureTitle($alertReason),
        'alertReason' => $alertReason,
        'rows' => pagesAdminList(),
    ], ['title' => 'Страницы — админка', 'noindex' => true]);
}

/** Экран блоков главной: секции с page_id = '', полей страницы у главной нет.
 * @param array<string, string> $params
 */
function coreAdminPagesHome(array $params = []): void
{
    coreAdminPageScreen(PAGES_HOME_ID);
}

/**
 * @param array<string, string> $params
 */
function coreAdminPageEdit(array $params = []): void
{
    coreAdminPageScreen((string) ($params['id'] ?? ''));
}

/**
 * Экран редактора: у главной — только секции, у страницы — поля страницы плюс секции.
 * Несуществующая страница ведёт в список: актуальный состав там, а не в мёртвой форме.
 */
function coreAdminPageScreen(string $pageId): void
{
    $page = $pageId === PAGES_HOME_ID ? null : pageById($pageId);

    if ($pageId !== PAGES_HOME_ID && $page === null) {
        redirect('/admin/pages');
    }

    $editor = currentUser();
    contentRevisionEnsureBaseline('page', $pageId);
    $editorialVersion = contentRevisionVersion('page', $pageId);
    $tab = queryString('tab', '');
    $codes = localizationCodes();
    $lang = queryString('lang', '');
    $lang = in_array($lang, $codes, true) ? $lang : ($codes[0] ?? LOCALIZATION_FALLBACK);
    $sections = pageSections($pageId);
    $sectionIds = array_map(static fn (array $section): string => (string) ($section['id'] ?? ''), $sections);
    $data = [
        'tab' => in_array($tab, ['seo', 'template', 'translate'], true) ? $tab : 'content',
        'languages' => localizationLanguages(),
        'translationLang' => $lang,
        'pageTranslation' => translationLoad('page', $pageId, $lang),
        'sectionTranslations' => translationLoadMany('section', $sectionIds, $lang),
        'studioTemplates' => templateStudioAll(),
        'kinds' => pagesKindOptions(),
        'sections' => $sections,
        'notice' => noticeForAdminScreen(CORE_NOTICE_TEXT),
        // Буфер обмена общий для всех страниц: вставлять секцию можно на любой из них.
        'clipboard' => clipboardGet(is_array($editor) ? (string) $editor['id'] : ''),
        'previewLink' => '',
        'previewTokens' => [],
        'editorialVersion' => $editorialVersion,
        'editorialCanEdit' => editorialCan('edit', is_array($editor) ? $editor : null),
        // SEO-вкладка: строка есть и у главной (page_id = '').
        'pageSeo' => pageSeoByPageId($pageId),
    ];

    if ($page === null) {
        $alertReason = takeAdminFlashReason();
        $data['alertTitle'] = adminFailureTitle($alertReason);
        $data['alertReason'] = $alertReason;

        render('admin/pages-home', $data, [
            'title' => 'Блоки главной — админка',
            'noindex' => true,
            'head' => ADMIN_SECTIONS_HEAD . ADMIN_AI_HEAD . ADMIN_TEXT_EDITOR_HEAD . FILE_FIELD_HEAD,
        ]);

        return;
    }

    $alertReason = takeAdminFlashReason();
    $data['page'] = $page;
    $data['alertTitle'] = adminFailureTitle($alertReason);
    $data['alertReason'] = $alertReason;
    // Сырая ссылка предпросмотра показывается один раз и только здесь: в базе лежит её хеш.
    $data['previewLink'] = previewFlashTake();
    $data['previewTokens'] = previewTokensForPage($pageId);

    render('admin/pages-edit', $data, [
        'title' => 'Страницы — админка',
        'noindex' => true,
        'head' => ADMIN_SECTIONS_HEAD . ADMIN_AI_HEAD . ADMIN_TEXT_EDITOR_HEAD . FILE_FIELD_HEAD,
    ]);
}

// Все действия раздела — один обработчик: намерение приходит полем op, а не адресом. Так страж
// CsrfCoverageTest видит одну точку проверки, а журнал — одно событие на действие (механика
// экрана «Приложения»).
/** @param array<string, string> $params */
function coreAdminPagesAction(array $params = []): void
{
    csrfCheck();

    $op = postString('op');

    // Контекст: у главной секции живут с page_id = '' (параметров у точного маршрута нет),
    // у страницы идемпотент адрес маршрута — правки вне своего редактора невозможны.
    $pageId = (string) ($params['id'] ?? PAGES_HOME_ID);
    $to = $pageId === PAGES_HOME_ID ? '/admin/pages/home' : '/admin/pages/' . $pageId;

    $sectionValues = null;
    $uploadedImage = '';
    // Принятые файлы строк: адреса складываются по индексу строки и уходят в её поля.
    $uploadedRowImages = [];

    if ($op === 'create-section' || $op === 'save-section') {
        // У «Карточек» нет полей примечания и картинки: сохранение обязано оставить их прежними,
        // а не записать пустоту вместо значений, до которых человек не добрался.
        $previousSection = $op === 'save-section' ? sectionById(postString('section')) : null;
        $sectionValues = pagesSectionValuesFromPost($previousSection);
        $file = uploadedFile('image_file');

        if ($file !== null) {
            $stored = pageImageStore($file);

            if (($stored['ok'] ?? false) !== true) {
                finishSectionAction(['ok' => false, 'error' => (string) ($stored['error'] ?? '')], $to, '');

                return;
            }

            // Присланный файл важнее текстового поля: имя и формат решил сервер, а путь человек
            // мог вписать старый. Если сохранение строки сорвётся, файл удалится ниже.
            $uploadedImage = (string) $stored['href'];
            $sectionValues['image'] = $uploadedImage;
        }

        // Картинки строк (карточки, галерея, карусель, отзывы, партнёры) — тот же выбор файла,
        // что и у общей картинки блока. Без него человек вписывал путь руками. Адрес кладётся в
        // поле строки, поэтому дальше он живёт обычным значением items.
        foreach (pageImageUploadsByRow('items', 'image_file') as $rowIndex => $rowFile) {
            $stored = pageImageStore($rowFile);

            if (($stored['ok'] ?? false) !== true) {
                // Уже принятые файлы строк удаляются: форма не оставляет сирот в загрузках.
                foreach ($uploadedRowImages as $href) {
                    pageImageDelete($href);
                }

                if ($uploadedImage !== '') {
                    pageImageDelete($uploadedImage);
                }

                finishSectionAction(['ok' => false, 'error' => (string) ($stored['error'] ?? '')], $to, '');

                return;
            }

            $uploadedRowImages[$rowIndex] = (string) $stored['href'];
        }

        if ($uploadedRowImages !== [] && is_array($sectionValues['items'] ?? null)) {
            // Карта «индекс строки → поля файла»: pagesFormRows ждёт значения по ключам строки,
            // а не готовый адрес — иначе адрес считался бы строкой полей.
            $rowImagesByKey = [];
            foreach ($uploadedRowImages as $rowIndex => $href) {
                $rowImagesByKey[$rowIndex] = ['image' => $href];
            }

            $itemKeys = [];
            foreach (pagesKindItemFieldsOf(postString('kind')) as $itemField) {
                $itemKeys[] = $itemField['key'];
            }

            $sectionValues['items'] = pagesFormRows(postAll()['items'] ?? [], $itemKeys, $rowImagesByKey);
        }
    }

    if ($op === 'create-page') {
        // Создание приходит со списка: успех ведёт в редактор новой страницы, отказ — в список
        // с человеческой причиной в flash.
        $result = createPage(pagesPageValuesFromPost(), nowUtc());
        $created = ($result['ok'] ?? false) === true;

        if ($created) {
            auditLog('page.create', 'page', (string) $result['id'], ['slug' => (string) $result['slug']], 'Создана страница');
        }

        finishAppAction($result, $created ? '/admin/pages/' . (string) $result['id'] : '/admin/pages', $created ? 'page_created' : '');

        return;
    }

    // Массовые операции: одинаковый набор отмеченных страниц, разное намерение.
    if ($op === 'bulk-publish' || $op === 'bulk-unpublish' || $op === 'bulk-trash') {
        $ids = postList('ids');
        $bulk = match ($op) {
            'bulk-publish' => pagesBulkStatus($ids, PAGES_STATUS_PUBLISHED),
            'bulk-unpublish' => pagesBulkStatus($ids, PAGES_STATUS_DRAFT),
            default => pagesBulkTrash($ids),
        };

        // Ключ уведомления берётся из отдельной переменной: страж NoticeKeyTest читает литералы
        // аргумента и иначе принял бы 'ok' из обращения к массиву за ключ уведомления.
        $done = ($bulk['ok'] ?? false) === true;
        finishAppAction($bulk, '/admin/pages', $done ? 'pages_bulk_done' : '');

        return;
    }

    // Предпросмотр: сырая ссылка едет через сессию и показывается на экране один раз.
    if ($op === 'preview-page') {
        $editor = currentUser();
        $created = previewTokenCreate($pageId, is_array($editor) ? (string) $editor['id'] : '');

        if (($created['ok'] ?? false) === true) {
            previewFlashSet((string) $created['url']);
            redirectWithNotice($to, 'preview_created');
        }

        finishAppAction($created, $to, '');

        return;
    }

    $editor = currentUser();
    $editorId = is_array($editor) ? (string) $editor['id'] : '';
    // Версия и ключ идемпотентности приходят из формы редактора. Старые формы без них
    // продолжают работать: guard получает null и не блокирует сохранение.
    $revisionMeta = [
        'expected_version' => postInt('expected_version'),
        'idempotency_key' => postString('idempotency_key'),
    ];

    // Перевод живёт в отдельной таблице: сам авторский текст и его ревизии не меняются, поэтому
    // проверка версии здесь не нужна. Пустые поля означают «показывать оригинал».
    if ($op === 'save-page-translation') {
        $lang = postString('lang');
        $backTo = $to . '?tab=translate&lang=' . rawurlencode($lang);
        $savedPage = translationSave('page', $pageId, $lang, [
            'title' => postString('title'),
            'description' => postString('description'),
        ]);
        if (($savedPage['ok'] ?? false) !== true) {
            finishAppAction($savedPage, $to . '?tab=translate', '');

            return;
        }

        $allowed = [];
        foreach (pageSections($pageId) as $section) {
            $allowed[(string) ($section['id'] ?? '')] = true;
        }
        $posted = $_POST['sections'] ?? [];
        foreach (is_array($posted) ? $posted : [] as $sectionId => $values) {
            $sectionId = (string) $sectionId;
            if (!isset($allowed[$sectionId]) || !is_array($values)) {
                continue;
            }
            $savedSection = translationSave('section', $sectionId, $lang, $values);
            if (($savedSection['ok'] ?? false) !== true) {
                finishAppAction($savedSection, $backTo, '');

                return;
            }
        }

        auditLog('page.translation_saved', 'page', $pageId, ['lang' => $lang], 'Сохранён перевод страницы');
        finishAppAction(['ok' => true, 'error' => ''], $backTo, 'translation_saved');

        return;
    }

    if ($op === 'save-home-layout') {
        if ($pageId !== PAGES_HOME_ID) {
            finishAppAction(['ok' => false, 'error' => 'Макет главной меняется только на экране главной.'], $to, '');

            return;
        }

        $layout = pageLayoutPlan(postString('layout'))['layout'];
        setOption('home_layout', $layout === PAGE_LAYOUT_DEFAULT ? '' : $layout);
        auditLog('page.home_layout_saved', 'page', PAGES_HOME_ID, ['layout' => $layout], 'Макет главной страницы');
        finishAppAction(['ok' => true, 'error' => ''], $to . '?tab=template', 'page_saved');

        return;
    }

    // SEO-вкладка: значения добавляются в отдельную строку, но проходят ту же проверку версии.
    if ($op === 'save-page-seo') {
        $seoPage = $pageId === PAGES_HOME_ID ? null : pageById($pageId);
        $seoValues = [
            'seo_title' => postString('seo_title'),
            'h1' => postString('seo_h1'),
            'seo_description' => postString('seo_description'),
            'canonical' => postString('seo_canonical'),
            'og_title' => postString('og_title'),
            'og_description' => postString('og_description'),
            'og_image' => postString('og_image'),
            'seo_index' => postString('seo_index'),
            'seo_follow' => postString('seo_follow'),
            'schema_mode' => postString('seo_schema'),
        ];

        $ogFile = uploadedFile('og_image_file');
        $ogHref = '';
        if ($ogFile !== null) {
            $stored = pageImageStore($ogFile);
            if (($stored['ok'] ?? false) !== true) {
                finishAppAction(['ok' => false, 'error' => (string) ($stored['error'] ?? '')], $to, '');

                return;
            }
            $ogHref = (string) $stored['href'];
            $seoValues['og_image'] = $ogHref;
        }

        $checked = pageSeoValidate($seoValues, $seoPage !== null && (int) $seoPage['noindex'] === 1);
        if (!$checked['ok']) {
            if ($ogHref !== '') {
                pageImageDelete($ogHref);
            }
            finishAppAction($checked, $to, '');

            return;
        }

        $saved = pageSeoSave($pageId, $checked['values'], nowUtc(), $revisionMeta);
        if (($saved['ok'] ?? false) !== true) {
            if ($ogHref !== '') {
                pageImageDelete($ogHref);
            }
            finishAppAction($saved, $to, '');

            return;
        }

        auditLog('page.seo_saved', 'page', $pageId, [], 'Сохранено SEO страницы');
        finishAppAction(['ok' => true, 'error' => ''], $to, 'page_saved');

        return;
    }

    $result = match ($op) {
        'save-page' => updatePage($pageId, pagesPageValuesFromPost(), nowUtc(), $revisionMeta),
        'create-section' => createSection($pageId, $sectionValues ?? [], nowUtc(), $revisionMeta),
        'save-section' => updateSection(postString('section'), $sectionValues ?? [], nowUtc(), $revisionMeta),
        'move-section' => sectionMove(postString('section'), postString('dir'), $revisionMeta),
        'move-section-to' => sectionMoveTo(postString('section'), postInt('position') ?? 0, $revisionMeta),
        'toggle-section' => sectionToggle(postString('section'), postString('visible') !== '0', $revisionMeta),
        'delete-section' => trashSection(postString('section'), $revisionMeta),
        'delete-page' => trashPage($pageId, $revisionMeta),
        'duplicate-page' => duplicatePage($pageId, $revisionMeta),
        'duplicate-section' => duplicateSection(postString('section'), $revisionMeta),
        'copy-section' => clipboardCopy($editorId, postString('section')),
        'paste-section' => clipboardPaste($editorId, $pageId),
        'clear-clipboard' => clipboardClear($editorId),
        'preview-revoke' => previewTokenRevoke(postString('token'), $pageId),
        default => ['ok' => false, 'error' => 'Неизвестное действие.'],
    };

    if ($uploadedImage !== '' && ($result['ok'] ?? false) !== true) {
        // Файл уже на диске, но на него никто не сослался: удалить дешевле, чем оставить
        // осиротевшую картинку, которую никто не найдёт.
        pageImageDelete($uploadedImage);
    }

    // Успех у страницы уводит в список — страницы больше нет; копия открывается в своём
    // редакторе. Остальные действия остаются на прежнем экране.
    if ($op === 'delete-page' && ($result['ok'] ?? false) === true) {
        $to = '/admin/pages';
    }

    if ($op === 'duplicate-page' && ($result['ok'] ?? false) === true) {
        $to = '/admin/pages/' . (string) $result['id'];
    }

    if (($result['ok'] ?? false) === true) {
        $audit = match ($op) {
            'save-page' => ['page.update', 'page', $pageId, 'Страница сохранена'],
            'create-section' => ['section.create', 'section', (string) ($result['id'] ?? ''), 'Секция создана'],
            'save-section' => ['section.update', 'section', postString('section'), 'Секция сохранена'],
            'move-section', 'move-section-to' => ['section.move', 'section', postString('section'), 'Порядок секций изменён'],
            'toggle-section' => ['section.visibility', 'section', postString('section'), 'Видимость секции изменена'],
            'preview-revoke' => ['preview.revoke', 'page', $pageId, 'Ссылка предпросмотра отозвана'],
            default => null,
        };

        if (is_array($audit)) {
            auditLog($audit[0], $audit[1], $audit[2], ['pageId' => $pageId], $audit[3]);
        }
    }

    $notice = match ($op) {
        'save-page' => 'page_saved',
        'create-section' => 'section_created',
        'save-section', 'toggle-section' => 'section_saved',
        'move-section', 'move-section-to' => 'section_moved',
        'delete-section' => 'section_deleted',
        'delete-page' => 'page_deleted',
        'duplicate-page' => 'page_duplicated',
        'duplicate-section' => 'section_duplicated',
        'copy-section' => 'section_copied',
        'paste-section' => 'section_pasted',
        'clear-clipboard' => 'clipboard_cleared',
        'preview-revoke' => 'preview_revoked',
        default => '',
    };

    // Формы секций плавающая кнопка отправляет через fetch: ей нужен ответ, а не PRG-редирект.
    // Остальные действия (страница, меню, приложения) остаются на прежнем канале.
    if ($op === 'create-section' || $op === 'save-section') {
        finishSectionAction($result, $to, $notice, contentRevisionVersion('page', $pageId));

        return;
    }

    finishAppAction($result, $to, $notice);
}

/**
 * Отказ показывается на той же странице: заголовок берётся из словаря уведомлений, подробная
 * причина пишется в сессионный flash и не уезжает в адресную строку. Успех — PRG-редирект
 * с ключом уведомления.
 *
 * @param array{ok: bool, error?: string} $result
 */
function finishAppAction(array $result, string $to, string $notice): void
{
    if (($result['ok'] ?? false) === false) {
        startSession();
        // Экрану хватает 200 символов причины: в журнал она пишется целиком, а flash только показывается.
        $_SESSION['admin_error'] = mb_substr((string) ($result['error'] ?? 'Действие не удалось.'), 0, 200);
        redirectWithNotice($to, 'migration-failed');
    }

    // Успех тоже убирает flash: незапоказанная причина прошлого сбоя иначе доехала бы до экрана
    // красным баннером рядом с зелёным уведомлением. Сессию открыл csrfCheck() вызывающего обработчика.
    unset($_SESSION['admin_error']);

    if ($notice === '') {
        redirect($to);
    }

    redirectWithNotice($to, $notice);
}

// Плавающая кнопка конструктора присылает этот заголовок: ответом должен быть JSON, а не
// PRG-редирект. Иначе fetch следовал бы за редиректом, забирал сессионное уведомление и терял
// причину отказа, которую человек обязан увидеть рядом с формой.
function sectionSaveIsJson(): bool
{
    return (string) ($_SERVER['HTTP_X_CMS_SECTION_SAVE'] ?? '') === '1';
}

/**
 * @param array{ok: bool, error?: string} $result
 */
function finishSectionAction(array $result, string $to, string $notice, ?int $version = null): void
{
    if (!sectionSaveIsJson()) {
        finishAppAction($result, $to, $notice);

        return;
    }

    $ok = ($result['ok'] ?? false) === true;
    $payload = [
        'ok' => $ok,
        'error' => $ok ? '' : (string) ($result['error'] ?? 'Действие не удалось.'),
        'notice' => $ok ? $notice : '',
        'version' => $ok ? $version : null,
    ];

    respond(200, (string) json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR), [
        'Content-Type' => 'application/json; charset=utf-8',
    ]);
}

/** Вкладка меню: неизвестное значение не должно открывать пустой экран — только две вкладки. */
function menuAdminTab(mixed $raw): string
{
    return $raw === 'footer' ? 'footer' : 'header';
}

/** Экран «Меню»: две вкладки слотов, штрихи пунктов правятся на месте.
 * @param array<string, string> $params
 */
function coreAdminMenu(array $params = []): void
{
    $alertReason = takeAdminFlashReason();
    $tab = menuAdminTab(queryString('tab'));

    render('admin/menu', [
        'notice' => noticeForAdminScreen(CORE_NOTICE_TEXT),
        'alertTitle' => adminFailureTitle($alertReason),
        'alertReason' => $alertReason,
        'tab' => $tab,
        'headerRows' => menuRowsForAdmin('HEADER'),
        'footerRows' => menuRowsForAdmin('FOOTER'),
        'menuSticky' => getOption('menu_sticky', '') === '1',
        'barElements' => siteBarElements($tab === 'footer' ? 'footer' : 'header'),
        'siteLinksRaw' => getOption('site_links', ''),
    ], ['title' => 'Меню — админка', 'noindex' => true]);
}

/**
 * Действия пунктов меню — один POST-обработчик (op): точка проверки CSRF одна, как у конструктора.
 * Успех — PRG на свой экран с ключом уведомления; видимость делит ключ с сохранением — и то и
 * другое сохранение пункта. Отказ (кривой адрес, призрачный пункт) уходит картой migration-failed
 * с человеческой причиной в сессионный flash. Вкладка едет скрытым полем формы: после действия
 * человек остаётся в том же меню, а не прыгает в шапку.
 *
 * @param array<string, string> $params
 */
function coreAdminMenuAction(array $params = []): void
{
    csrfCheck();

    $op = postString('op');
    $itemId = postString('item');

    // Состав полосы и ссылки: отдельная форма, общий обработчик с CSRF на входе.
    if ($op === 'save-bar') {
        $slot = postString('slot') === 'footer' ? 'footer' : 'header';
        $posted = postAll()['element'] ?? [];
        $chosen = [];

        if (is_array($posted)) {
            foreach ($posted as $id => $value) {
                if ((string) $value === '1') {
                    $chosen[] = (string) $id;
                }
            }
        }

        $saved = siteBarSave($slot, $chosen);
        if (!$saved['ok']) {
            finishAppAction($saved, '/admin/menu?tab=' . $slot, '');

            return;
        }

        $lines = [];
        foreach (siteLinksParse(postString('site_links')) as $link) {
            $lines[] = $link['label'] . ' | ' . $link['href'];
        }
        setOption('site_links', implode("\n", $lines));
        auditLog('menu.bar', 'menu', strtoupper($slot), [], 'Состав полосы сохранён');
        finishAppAction(['ok' => true, 'error' => ''], '/admin/menu?tab=' . $slot, 'menu_saved');

        return;
    }

    // Липкая шапка — настройка всего меню, а не отдельного пункта. Чекбокс живёт на вкладке
    // «Верхнее меню»; снятая галочка пишет пустую опцию и снимает липкость тем же сохранением.
    if ($op === 'save-sticky') {
        setOption('menu_sticky', postString('sticky') === '1' ? '1' : '');
        auditLog('menu.sticky', 'menu', 'HEADER', [], 'Настройка липкого меню сохранена');
        finishAppAction(['ok' => true, 'error' => ''], '/admin/menu?tab=header', 'menu_saved');

        return;
    }

    $result = match ($op) {
        'create-item' => createMenuItem(postString('slot'), menuRawFromPost(), nowUtc()),
        'save-item' => updateMenuItem($itemId, menuRawFromPost(), nowUtc()),
        'move-item' => moveMenuItem($itemId, postString('dir')),
        'toggle-item' => toggleMenuItem($itemId),
        'delete-item' => deleteMenuItem($itemId),
        default => ['ok' => false, 'error' => 'Неизвестное действие.'],
    };

    $notice = match ($op) {
        'create-item' => 'menu_created',
        'save-item', 'toggle-item' => 'menu_saved',
        'move-item' => 'menu_moved',
        'delete-item' => 'menu_deleted',
        default => '',
    };

    $to = menuAdminTab(postString('tab')) === 'footer' ? '/admin/menu?tab=footer' : '/admin/menu';

    if (($result['ok'] ?? false) === true) {
        auditLog('menu.' . $op, 'menu', $itemId, ['slot' => postString('slot'), 'tab' => postString('tab')], 'Действие с пунктом меню');
    }

    finishAppAction($result, $to, $notice);
}

/**
 * Настройки пользователя: аватар вошедшего. Ссылка на экран видна в блоке профиля.
 *
 * @param array<string, string> $params
 */
function coreAdminProfile(array $params = []): void
{
    $alertReason = takeAdminFlashReason();
    render('admin/profile', [
        'notice' => noticeForAdminScreen(CORE_NOTICE_TEXT),
        'alertTitle' => adminFailureTitle($alertReason),
        'alertReason' => $alertReason,
        'user' => currentUser(),
    ], ['head' => FILE_FIELD_HEAD, 'title' => 'Профиль — админка', 'noindex' => true]);
}

/** @param array<string, string> $params */
function coreAdminProfileAction(array $params = []): void
{
    csrfCheck();

    $user = currentUser();
    if (!is_array($user)) {
        finishAppAction(['ok' => false, 'error' => 'Войдите заново, чтобы изменить профиль.'], '/admin/profile', '');

        return;
    }

    $id = (string) $user['id'];
    $op = postString('op');

    if ($op === 'save') {
        $name = trim(postString('name'));
        $email = mb_strtolower(trim(postString('email')));

        if ($name === '' || mb_strlen($name) > 120) {
            finishAppAction(['ok' => false, 'error' => 'Укажите имя не длиннее 120 символов.'], '/admin/profile', '');

            return;
        }

        if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > LOGIN_EMAIL_MAX) {
            finishAppAction(['ok' => false, 'error' => 'Укажите корректный адрес почты.'], '/admin/profile', '');

            return;
        }

        $taken = one('SELECT id FROM ' . t('user') . ' WHERE email = ? AND id <> ? LIMIT 1', [$email, $id]);
        if ($taken !== null) {
            finishAppAction(['ok' => false, 'error' => 'Этот адрес уже занят другим аккаунтом.'], '/admin/profile', '');

            return;
        }

        run('UPDATE ' . t('user') . ' SET name = ?, email = ? WHERE id = ? LIMIT 1', [$name, $email, $id]);
        auditLog('profile.update', 'user', $id, ['keys' => 'name,email'], 'Данные профиля сохранены');
        finishAppAction(['ok' => true, 'error' => ''], '/admin/profile', 'profile_saved');

        return;
    }

    if ($op === 'password') {
        $current = postString('current_password');
        $password = postString('password');
        $confirm = postString('password_again');
        $row = one('SELECT password_hash FROM ' . t('user') . ' WHERE id = ? LIMIT 1', [$id]);

        if ($row === null || !verifyPassword($current, (string) $row['password_hash'])) {
            finishAppAction(['ok' => false, 'error' => 'Текущий пароль не подошёл.'], '/admin/profile', '');

            return;
        }

        if (mb_strlen($password) < PASSWORD_RESET_MIN || mb_strlen($password) > PASSWORD_RESET_MAX) {
            finishAppAction(
                ['ok' => false, 'error' => 'Новый пароль — не короче ' . PASSWORD_RESET_MIN . ' и не длиннее ' . PASSWORD_RESET_MAX . ' символов.'],
                '/admin/profile',
                ''
            );

            return;
        }

        if ($password !== $confirm) {
            finishAppAction(['ok' => false, 'error' => 'Новые пароли не совпадают.'], '/admin/profile', '');

            return;
        }

        run('UPDATE ' . t('user') . ' SET password_hash = ? WHERE id = ? LIMIT 1', [hashPassword($password), $id]);
        revokeSessions($id);
        auditLog('profile.password_changed', 'user', $id, [], 'Пароль изменён в профиле');
        logInfo('profile.password_changed', ['userId' => $id]);
        redirectWithNotice('/login', 'password-reset-done');
    }

    if ($op !== '' && $op !== 'avatar' && $op !== 'save-avatar') {
        finishAppAction(['ok' => false, 'error' => 'Неизвестное действие с профилем.'], '/admin/profile', '');

        return;
    }

    $href = postString('avatar');
    $file = uploadedFile('avatar_file');
    if ($file !== null) {
        $stored = pageImageStore($file);
        if (($stored['ok'] ?? false) !== true) {
            $failed = $stored;
            finishAppAction($failed, '/admin/profile', '');

            return;
        }
        $href = (string) $stored['href'];
    }

    $saved = userAvatarSet((string) $user['id'], $href);
    if (($saved['ok'] ?? false) === true) {
        finishAppAction($saved, '/admin/profile', 'settings_saved');

        return;
    }

    finishAppAction($saved, '/admin/profile', '');
}

/**
 * Экран «Настройки»: текст, логотип и копирайт шапки и подвала. Значения читаются с запасными из
 * siteSettingDefault(), чтобы пустая установка показывала то, что и так печатает тема.
 *
 * @param array<string, string> $params
 */
function coreAdminSettings(array $params = []): void
{
    $alertReason = takeAdminFlashReason();
    $values = [];

    foreach (SITE_SETTINGS_FIELDS as $key => $field) {
        $values[$key] = siteSettingValue($key);
    }

    $tab = queryString('tab', '');

    render('admin/settings', [
        'notice' => noticeForAdminScreen(CORE_NOTICE_TEXT),
        'alertTitle' => adminFailureTitle($alertReason),
        'alertReason' => $alertReason,
        'values' => $values,
        'tab' => $tab === 'ai' ? 'ai' : 'site',
        'aiSettings' => aiAgentSettings(),
    ], ['head' => ADMIN_AI_HEAD . FILE_FIELD_HEAD, 'title' => 'Настройки — админка', 'noindex' => true]);
}

/**
 * Сохранение шапки и подвала: тексты, копирайт и пути к логотипам пишутся одной транзакцией; присланный
 * файл важнее текстового поля — имя и формат решил сервер. Если запись сорвалась, уже принятые
 * файлы удаляются, чтобы на диске не осталось картинок без ссылки.
 *
 * @param array<string, string> $params
 */
function coreAdminSettingsAction(array $params = []): void
{
    csrfCheck();

    // Вкладка «ИИ» — отдельная форма и свои опции: ключ не должен ехать в общей форме сайта.
    if (postString('op') === 'save-ai') {
        $checked = aiAgentValidate([
            'model' => postString('ai_model'),
            'api_key' => postString('ai_api_key'),
            'base_url' => postString('ai_base_url'),
            'clear_key' => postString('ai_clear_key'),
        ]);
        if (!$checked['ok']) {
            finishAppAction($checked, '/admin/settings?tab=ai', '');

            return;
        }

        aiAgentSave($checked);
        auditLog('ai.settings', 'settings', '', ['model' => $checked['model']], 'Настройки ИИ сохранены');
        finishAppAction(['ok' => true, 'error' => ''], '/admin/settings?tab=ai', 'ai_saved');

        return;
    }

    $values = siteSettingsFromPost();
    $uploaded = [];

    foreach (['header_logo' => 'header_logo_file', 'footer_logo' => 'footer_logo_file', 'favicon' => 'favicon_file'] as $key => $fileKey) {
        $file = uploadedFile($fileKey);

        if ($file === null) {
            continue;
        }

        $stored = pageImageStore($file);

        if (($stored['ok'] ?? false) !== true) {
            foreach ($uploaded as $href) {
                pageImageDelete($href);
            }

            $failed = ['ok' => false, 'error' => (string) ($stored['error'] ?? '')];
            finishAppAction($failed, '/admin/settings', '');

            return;
        }

        $values[$key] = (string) $stored['href'];
        $uploaded[] = $values[$key];
    }

    try {
        siteSettingsSave($values);
    } catch (Throwable $error) {
        logError('settings.save_failed', ['message' => $error->getMessage()]);

        foreach ($uploaded as $href) {
            pageImageDelete($href);
        }

        finishAppAction(['ok' => false, 'error' => 'Настройки не сохранились — повторите попытку.'], '/admin/settings', '');

        return;
    }

    logInfo('settings.saved', ['keys' => implode(',', array_keys(SITE_SETTINGS_FIELDS))]);
    auditLog('settings.update', 'settings', '', ['keys' => implode(',', array_keys(SITE_SETTINGS_FIELDS))], 'Сохранены настройки шапки и подвала');

    finishAppAction(['ok' => true, 'error' => ''], '/admin/settings', 'settings_saved');
}

function usersAdminRoleLabel(string $role): string
{
    return match ($role) {
        ROLES['admin'] => 'Администратор',
        ROLES['editor'] => 'Редактор',
        REGISTRATION_ROLE => 'Посетитель',
        default => $role,
    };
}

/**
 * Список аккаунтов: зарегистрированные посетители и сотрудники. Пароль и токены сессии из базы
 * не читаются вовсе — на экран уходят только данные, которые можно показывать администратору.
 *
 * @return list<array{id: string, name: string, email: string, role: string, roleLabel: string, created: string, status: string, version: int}>
 */
function usersAdminList(): array
{
    $out = [];
    foreach (all(
        'SELECT id, email, name, role, created_at, blocked_at, session_version FROM ' . t('user')
        . ' ORDER BY created_at DESC, id ASC LIMIT 500',
        []
    ) as $row) {
        $role = (string) $row['role'];
        $out[] = [
            'id' => (string) $row['id'],
            'name' => (string) $row['name'],
            'email' => (string) $row['email'],
            'role' => $role,
            'roleLabel' => usersAdminRoleLabel($role),
            'created' => formatRuDateTime(fromDb((string) $row['created_at'])),
            'status' => $row['blocked_at'] !== null ? 'Заблокирован' : 'Активен',
            'version' => (int) $row['session_version'],
        ];
    }

    return $out;
}

/** @param array<string, string> $params */
function coreAdminUsers(array $params = []): void
{
    $alertReason = takeAdminFlashReason();

    render('admin/users', [
        'notice' => noticeForAdminScreen(CORE_NOTICE_TEXT),
        'alertTitle' => adminFailureTitle($alertReason),
        'alertReason' => $alertReason,
        'rows' => usersAdminList(),
    ], ['title' => 'Пользователи — админка', 'noindex' => true]);
}

/**
 * Один аккаунт для экрана профиля. Пароль и хеш отсюда не попадают ни в данные шаблона.
 *
 * @return array{id: string, name: string, email: string, role: string, roleLabel: string, created: string, status: string, version: int, blocked: bool, self: bool}|null
 */
function usersAdminFind(string $id): ?array
{
    if ($id === '') {
        return null;
    }

    $row = one(
        'SELECT id, email, name, role, created_at, blocked_at, session_version FROM ' . t('user')
            . ' WHERE id = ? LIMIT 1',
        [$id]
    );
    if ($row === null) {
        return null;
    }

    $role = (string) $row['role'];
    $current = currentUser();

    return [
        'id' => (string) $row['id'],
        'name' => (string) $row['name'],
        'email' => (string) $row['email'],
        'role' => $role,
        'roleLabel' => usersAdminRoleLabel($role),
        'created' => formatRuDateTime(fromDb((string) $row['created_at'])),
        'status' => $row['blocked_at'] !== null ? 'Заблокирован' : 'Активен',
        'version' => (int) $row['session_version'],
        'blocked' => $row['blocked_at'] !== null,
        'self' => is_array($current) && (string) $current['id'] === (string) $row['id'],
    ];
}

/**
 * Допустимые роли: три штатных значения плюс роль аккаунта, если она своя (перенос со старого
 * портала). Иначе правка профиля молча переписала бы неизвестную роль на «Посетителя».
 *
 * @return list<array{value: string, label: string}>
 */
function usersAdminRoleOptions(string $current): array
{
    $options = [
        ['value' => ROLES['admin'], 'label' => 'Администратор'],
        ['value' => ROLES['editor'], 'label' => 'Редактор'],
        ['value' => REGISTRATION_ROLE, 'label' => 'Посетитель'],
    ];

    if (!in_array($current, array_column($options, 'value'), true)) {
        $options[] = ['value' => $current, 'label' => usersAdminRoleLabel($current)];
    }

    return $options;
}

/** @param array<string, string> $params */
function coreAdminUser(array $params = []): void
{
    $alertReason = takeAdminFlashReason();
    $target = usersAdminFind(trim((string) ($params['id'] ?? '')));

    if ($target === null) {
        notFound();
    }

    render('admin/user', [
        'notice' => noticeForAdminScreen(CORE_NOTICE_TEXT),
        'alertTitle' => adminFailureTitle($alertReason),
        'alertReason' => $alertReason,
        'user' => $target,
        'roles' => usersAdminRoleOptions($target['role']),
    ], ['title' => 'Профиль пользователя — админка', 'noindex' => true]);
}

/** @param array<string, string> $params */
function coreAdminUserAction(array $params = []): void
{
    csrfCheck();

    $id = trim((string) ($params['id'] ?? ''));
    $target = usersAdminFind($id);

    if ($target === null) {
        notFound();
    }

    $to = '/admin/users/' . rawurlencode($id);

    // Свою роль и блокировку администратор не трогает: иначе можно закрыть себе вход.
    if ($target['self']) {
        finishAppAction(
            ['ok' => false, 'error' => 'Свою роль и блокировку менять нельзя — используйте «Профиль» в меню.'],
            $to,
            ''
        );

        return;
    }

    $op = postString('op');

    if ($op === 'block' || $op === 'unblock') {
        $stamp = $op === 'block' ? utcStamp(nowUtc()) : null;
        // Одна и та же операция меняет и флаг, и номер сессии: живые куки перестают подходить сразу.
        run(
            'UPDATE ' . t('user') . ' SET blocked_at = ?, session_version = session_version + 1 WHERE id = ? LIMIT 1',
            [$stamp, $id]
        );
        auditLog(
            $op === 'block' ? 'user.block' : 'user.unblock',
            'user',
            $id,
            [],
            $op === 'block' ? 'Пользователь заблокирован' : 'Пользователь разблокирован'
        );
        $notice = match ($op) {
            'block' => 'user_blocked',
            default => 'user_unblocked',
        };
        finishAppAction(['ok' => true, 'error' => ''], $to, $notice);

        return;
    }

    if ($op !== 'save') {
        finishAppAction(['ok' => false, 'error' => 'Неизвестное действие с пользователем.'], $to, '');

        return;
    }

    $name = trim(postString('name'));
    $email = mb_strtolower(trim(postString('email')));
    $role = postString('role');
    $allowed = array_column(usersAdminRoleOptions($target['role']), 'value');

    if (!in_array($role, $allowed, true)) {
        finishAppAction(['ok' => false, 'error' => 'Неизвестная роль пользователя.'], $to, '');

        return;
    }

    if ($name === '' || mb_strlen($name) > 120) {
        finishAppAction(['ok' => false, 'error' => 'Укажите имя не длиннее 120 символов.'], $to, '');

        return;
    }

    if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > LOGIN_EMAIL_MAX) {
        finishAppAction(['ok' => false, 'error' => 'Укажите корректный адрес почты.'], $to, '');

        return;
    }

    $taken = one('SELECT id FROM ' . t('user') . ' WHERE email = ? AND id <> ? LIMIT 1', [$email, $id]);
    if ($taken !== null) {
        finishAppAction(['ok' => false, 'error' => 'Этот адрес уже занят другим аккаунтом.'], $to, '');

        return;
    }

    run(
        'UPDATE ' . t('user') . ' SET name = ?, email = ?, role = ? WHERE id = ? LIMIT 1',
        [$name, $email, $role, $id]
    );
    auditLog('user.update', 'user', $id, ['keys' => 'name,email,role'], 'Профиль пользователя изменён');
    finishAppAction(['ok' => true, 'error' => ''], $to, 'user_saved');
}

/**
 * Экран безопасности: настройки защиты от подбора, забаненные адреса и последние строки журнала.
 *
 * @param array<string, string> $params
 */
function coreAdminSecurity(array $params = []): void
{
    $alertReason = takeAdminFlashReason();

    render('admin/security', [
        'notice' => noticeForAdminScreen(CORE_NOTICE_TEXT),
        'alertTitle' => adminFailureTitle($alertReason),
        'alertReason' => $alertReason,
        'settings' => securitySettings(),
        'bans' => securityBannedIps(),
        'logs' => securityLog(),
        'attemptsMin' => SECURITY_ATTEMPTS_MIN,
        'attemptsMax' => SECURITY_ATTEMPTS_MAX,
        'windowMin' => SECURITY_WINDOW_MIN,
        'windowMax' => SECURITY_WINDOW_MAX,
        'defaults' => ['attempts' => SECURITY_ATTEMPTS_DEFAULT, 'window' => SECURITY_WINDOW_DEFAULT],
    ], ['head' => ADMIN_SECURITY_HEAD, 'title' => 'Безопасность — админка', 'noindex' => true]);
}

/**
 * Действия экрана безопасности: одна точка CSRF, PRG с ключом уведомления.
 *
 * @param array<string, string> $params
 */
function coreAdminSecurityAction(array $params = []): void
{
    csrfCheck();

    $op = postString('op');
    if ($op === 'save-security') {
        $checked = securityValidate([
            'enabled' => postString('enabled'),
            'attempts' => postString('attempts'),
            'window' => postString('window'),
        ]);
        if (!$checked['ok']) {
            finishAppAction($checked, '/admin/security', '');

            return;
        }

        securitySave($checked);
        auditLog('security.settings', 'settings', '', [
            'enabled' => $checked['enabled'] ? '1' : '0',
            'attempts' => (string) $checked['attempts'],
        ], 'Настройки безопасности сохранены');
        finishAppAction(['ok' => true, 'error' => ''], '/admin/security', 'security_saved');

        return;
    }

    if ($op === 'unban-ip') {
        $ip = postString('ip');
        if (securityUnbanIp($ip)) {
            finishAppAction(['ok' => true, 'error' => ''], '/admin/security', 'security_unbanned');

            return;
        }

        finishAppAction(['ok' => false, 'error' => 'Некорректный адрес — обновите список.'], '/admin/security', '');
    }

    finishAppAction(['ok' => false, 'error' => 'Неизвестное действие.'], '/admin/security', '');
}

/**
 * Сброс кешей из админки. Возврат — только на известные экраны, чтобы форма не стала
 * открытым редиректом.
 *
 * @param array<string, string> $params
 */
function coreCacheClear(array $params = []): void
{
    csrfCheck();

    cmsCacheReset();
    $back = postString('back');
    $to = in_array($back, ['/admin/settings', '/admin/themes'], true) ? $back : '/admin/settings';

    auditLog('cache.cleared', 'settings', '', [], 'Кеш CMS сброшен');
    finishAppAction(['ok' => true, 'error' => ''], $to, 'cache_cleared');
}

/**
 * Генерация текста для поля редактора. Ответ — JSON с готовым текстом или причиной отказа;
 * ключ API остаётся в опциях и в ответе не появляется.
 *
 * @param array<string, string> $params
 */
function coreAiGenerate(array $params = []): void
{
    csrfCheck();

    $result = aiAgentGenerate(postString('prompt'), postString('value'));
    aiJson($result, ($result['ok'] ?? false) === true ? 200 : 400);
}

// ---------------------------------------------------------------------------
// Дизайн → Темы: каталог установленных тем и переключение активной
// ---------------------------------------------------------------------------

/**
 * Экран «Темы»: карточки установленных тем из каталога `themes/` и отметка активной. Тема —
 * каталог с манифестом `theme.json` и каркасом `layout.php`; встроенная тема `theme/` тоже
 * показывается карточкой, чтобы переключение с неё было видно на экране.
 *
 * @param array<string, string> $params
 */
function coreAdminThemes(array $params = []): void
{
    $alertReason = takeAdminFlashReason();
    $registry = themeRegistryRead(themesRoot());
    $active = themeActiveSlug();

    render('admin/themes', [
        'notice' => noticeForAdminScreen(CORE_NOTICE_TEXT),
        'alertTitle' => adminFailureTitle($alertReason),
        'alertReason' => $alertReason,
        'themes' => $registry['themes'],
        'broken' => $registry['broken'],
        'active' => $active,
    ], ['head' => FILE_FIELD_HEAD, 'title' => 'Темы — админка', 'noindex' => true]);
}

/**
 * Переключение темы: `op=activate` с полем `slug` либо `op=deactivate` для возврата к встроенной.
 * Активация проверяет реестр заново — между открытием экрана и нажатием тему могли удалить с диска.
 *
 * @param array<string, string> $params
 */
function coreAdminThemesAction(array $params = []): void
{
    csrfCheck();

    $op = (string) ($_POST['op'] ?? '');
    $slug = trim((string) ($_POST['slug'] ?? ''));

    // Выгрузка оформления: файл отдаётся ответом, а не пишется на диск сервера. Так на хостинге
    // не появляется каталог с чужими файлами, и человек получает ровно то, что выбрал.
    if ($op === 'export') {
        $registry = themeRegistryRead(themesRoot());
        $manifest = null;

        foreach ($registry['themes'] as $theme) {
            if ((string) $theme['slug'] === $slug) {
                $manifest = $theme;

                break;
            }
        }

        if ($manifest === null) {
            // Встроенная тема тоже выгружается: у неё нет манифеста, но палитра сайта есть, и
            // перенести оформление на другой сайт — обычное дело.
            $manifest = ['slug' => $slug !== '' ? $slug : 'builtin', 'name' => 'Встроенная тема', 'version' => CORE_VERSION, 'description' => '', 'author' => ''];
        }

        $current = designSystemCurrent();
        $json = themeTransferJson(
            [
                'slug' => (string) $manifest['slug'],
                'name' => (string) $manifest['name'],
                'version' => (string) $manifest['version'],
                'description' => (string) ($manifest['description'] ?? ''),
                'author' => (string) ($manifest['author'] ?? ''),
            ],
            $current['colors'],
            $current['sizes'],
            [
                'pattern' => getOption(DESIGN_PATTERN_OPTION, ''),
                'header_elements' => implode(',', siteBarElements('header')),
                'footer_elements' => implode(',', siteBarElements('footer')),
                'site_links' => getOption('site_links', ''),
                'site_languages' => getOption('site_languages', ''),
                'menu_sticky' => getOption('menu_sticky', '') === '1' ? '1' : '',
            ]
        );

        auditLog('theme.export', 'theme', (string) $manifest['slug'], [], 'Выгружено оформление темы');

        respond(200, $json, [
            'Content-Type' => 'application/json; charset=utf-8',
            'Content-Disposition' => 'attachment; filename="' . themeTransferFilename((string) $manifest['slug'], (string) $manifest['version']) . '"',
            // Файл с настройками не должен остаться в кеше прокси и браузера.
            'Cache-Control' => 'no-store',
        ]);
    }

    // Ввоз файла: правила проверяют формат и поля, применение пишет палитру и размеры той же
    // транзакцией, что и экран оформления. Пользовательский PHP в файл не входит вовсе, поэтому
    // ввозить код через форму нечего.
    if ($op === 'import') {
        $file = uploadedFile('theme_file');

        if ($file === null) {
            finishAppAction(['ok' => false, 'error' => 'Файл не выбран.'], '/admin/themes', '');

            return;
        }

        $json = @file_get_contents((string) ($file['tmp_name'] ?? ''));

        if (!is_string($json)) {
            finishAppAction(['ok' => false, 'error' => 'Файл не читается.'], '/admin/themes', '');

            return;
        }

        $checked = themeTransferValidate($json);

        if ($checked['error'] !== '') {
            finishAppAction(['ok' => false, 'error' => $checked['error']], '/admin/themes', '');

            return;
        }

        designSystemSave(['colors' => $checked['payload']['colors'], 'sizes' => $checked['payload']['fonts']]);
        foreach ($checked['payload']['settings'] as $name => $value) {
            setOption($name, $value);
        }
        optionsReset();
        auditLog('theme.import', 'theme', (string) $checked['payload']['manifest']['slug'], [], 'Ввезено оформление темы');

        finishAppAction(['ok' => true, 'error' => ''], '/admin/themes', 'theme_imported');

        return;
    }

    // Установка из ZIP: отдельная проверка архива и запись в themes/. Успех не активирует тему —
    // человек видит её в реестре и решает сам, что подключить.
    if ($op === 'install-zip') {
        $file = uploadedFile('theme_zip');

        if ($file === null) {
            finishAppAction(['ok' => false, 'error' => 'Архив не выбран.'], '/admin/themes', '');

            return;
        }

        $result = themeInstallZip($file);

        if (($result['ok'] ?? false) === true) {
            auditLog('theme.zip_install', 'theme', (string) $result['slug'], [], 'Установлена тема ' . (string) $result['slug']);
            // Ключ уведомления — литерал в вызове: страж считывает аргументы, а не вычисления.
            finishAppAction($result, '/admin/themes', 'theme_installed');

            return;
        }

        finishAppAction($result, '/admin/themes', '');

        return;
    }

    if ($op === 'deactivate') {
        $result = themeDeactivate();
        auditLog('theme.deactivate', 'theme', '', [], 'Возврат к встроенной теме');

        finishAppAction($result, '/admin/themes', 'theme_deactivated');

        return;
    }

    if ($op !== 'activate') {
        finishAppAction(['ok' => false, 'error' => 'Неизвестное действие.'], '/admin/themes', '');

        return;
    }

    $result = themeActivate($slug);

    if (($result['ok'] ?? false) === true) {
        auditLog('theme.activate', 'theme', $slug, [], 'Активирована тема ' . $slug);
    }

    finishAppAction($result, '/admin/themes', 'theme_activated');
}

// ---------------------------------------------------------------------------
// Дизайн → Оформление: цвета и типографика темы
// ---------------------------------------------------------------------------

/**
 * Экран «Оформление»: палитра и размеры шрифтов активной темы. Значения печатаются инлайновым
 * <style> поверх артефакта CSS, поэтому экран показывает и предупреждение о контрасте: своя
 * палитра легко даёт светлый текст на светлом фоне, и заметить это можно только на живой
 * странице.
 *
 * @param array<string, string> $params
 */
function coreAdminDesign(array $params = []): void
{
    $alertReason = takeAdminFlashReason();
    $current = designSystemCurrent();

    render('admin/design', [
        'notice' => noticeForAdminScreen(CORE_NOTICE_TEXT),
        'alertTitle' => adminFailureTitle($alertReason),
        'alertReason' => $alertReason,
        'colors' => $current['colors'],
        'sizes' => $current['sizes'],
        // Пары, которые читаются вместе: текст на фоне и текст на карточке. Ниже 4.5:1 —
        // порог WCAG AA для обычного текста, и экран говорит об этом числами, а не «плохо».
        'contrast' => [
            'text' => round(designContrast($current['colors']['ink'], $current['colors']['paper']), 2),
            'card' => round(designContrast($current['colors']['ink'], $current['colors']['cream']), 2),
        ],
        'colorNames' => DESIGN_COLOR_NAMES,
        'defaults' => DESIGN_COLOR_DEFAULTS,
        'fontNames' => DESIGN_FONT_NAMES,
        'pattern' => $current['pattern'],
    ], ['head' => FILE_FIELD_HEAD, 'title' => 'Оформление — админка', 'noindex' => true]);
}

/**
 * Сохранение оформления: цвета и размеры одной транзакцией. Чужое значение цвета не отклоняет
 * форму — оно заменяется прежним: страницу уже открыли, и терять остальные правки из-за одной
 * опечатки хуже, чем сохранить палитру без неё.
 *
 * @param array<string, string> $params
 */
function coreAdminDesignAction(array $params = []): void
{
    csrfCheck();

    $values = designSystemFromPost();
    $storedHref = '';
    $file = uploadedFile('pattern_image_file');

    if ($file !== null) {
        $stored = pageImageStore($file);
        if (($stored['ok'] ?? false) !== true) {
            finishAppAction(['ok' => false, 'error' => (string) ($stored['error'] ?? '')], '/admin/design', '');

            return;
        }

        $values['pattern'] = (string) $stored['href'];
        $storedHref = (string) $stored['href'];
    }

    try {
        designSystemSave($values);
    } catch (Throwable $error) {
        if ($storedHref !== '') {
            pageImageDelete($storedHref);
        }
        logError('design.save_failed', ['message' => $error->getMessage()]);
        finishAppAction(['ok' => false, 'error' => 'Оформление не сохранилось — повторите попытку.'], '/admin/design', '');

        return;
    }

    auditLog('design.update', 'design', '', ['colors' => implode(',', array_keys($values['colors']))], 'Сохранено оформление темы');

    finishAppAction(['ok' => true, 'error' => ''], '/admin/design', 'design_saved');
}

// ---------------------------------------------------------------------------
// Дизайн → Библиотека шаблонов: готовые наборы блоков для страниц
// ---------------------------------------------------------------------------

/**
 * Экран библиотеки: каталог готовых шаблонов и форма применения.
 *
 * Фильтр категории приходит из адреса: неизвестная категория даёт пустой список, а не весь
 * каталог — экран с фильтром не должен показывать «всё», когда фильтр ничего не нашёл.
 *
 * @param array<string, string> $params
 */
function coreAdminTemplates(array $params = []): void
{
    $alertReason = takeAdminFlashReason();
    $category = (string) (queryString('category', '') ?? '');

    render('admin/templates', [
        'notice' => noticeForAdminScreen(CORE_NOTICE_TEXT),
        'alertTitle' => adminFailureTitle($alertReason),
        'alertReason' => $alertReason,
        'templates' => templateLibraryFiltered($category),
        'categories' => TEMPLATE_LIBRARY_CATEGORIES,
        'category' => $category,
        'pages' => templateLibraryPageOptions(),
        'studioTemplates' => templateStudioAll(),
    ], ['head' => ADMIN_STUDIO_HEAD . ADMIN_TEXT_EDITOR_HEAD . FILE_FIELD_HEAD, 'title' => 'Библиотека шаблонов — админка', 'noindex' => true]);
}

/**
 * Список страниц для формы применения: главная плюс адресные страницы.
 *
 * Число блоков считается отдельным запросом и складывается в карту: у страницы без блоков
 * человек должен видеть «блоков 0» — тогда замена содержимого заведомо ничего не потеряет, и
 * флажок ставить не нужно.
 *
 * @return list<array{id: string, title: string, slug: string, sections: int}>
 */
function templateLibraryPageOptions(): array
{
    $counts = [];
    foreach (all('SELECT page_id, COUNT(*) AS sections FROM ' . t('page_section') . ' GROUP BY page_id') as $row) {
        $counts[(string) $row['page_id']] = (int) $row['sections'];
    }

    $rows = [[
        'id' => PAGES_HOME_ID,
        'title' => 'Главная страница',
        'slug' => '',
        'sections' => $counts[PAGES_HOME_ID] ?? 0,
    ]];

    foreach (all('SELECT id, title, slug FROM ' . t('page') . ' ORDER BY title ASC, id ASC LIMIT 500') as $row) {
        $rows[] = [
            'id' => (string) $row['id'],
            'title' => (string) $row['title'],
            'slug' => (string) $row['slug'],
            'sections' => $counts[(string) $row['id']] ?? 0,
        ];
    }

    return $rows;
}

/**
 * Возврат после действия Studio из редактора страницы: скрытое поле приходит только с его
 * вкладки «Шаблон». Посторонний адрес не принимается — форма не должна стать открытым редиректом.
 */
function templatesStudioBack(string $raw, string $fallback): string
{
    if ($raw === '/admin/pages/home' || preg_match('#^/admin/pages/[A-Za-z0-9_-]+$#', $raw) === 1) {
        return $raw . '?tab=template';
    }

    return $fallback;
}

/**
 * Применение шаблона. Один POST-обработчик (op) — точка проверки CSRF одна, как у конструктора.
 *
 * Страница приходит идентификатором из формы, а не из адреса: экран общий, и применять шаблон
 * можно к любой странице, включая главную (у неё идентификатор — пустая строка).
 *
 * Успех ведёт в редактор страницы: человек видит, что получилось, и правит текст там же, где
 * всегда. Замена без подтверждения не выполняется — флажок приходит из формы.
 *
 * @param array<string, string> $params
 */
function coreAdminTemplatesAction(array $params = []): void
{
    csrfCheck();

    $op = postString('op');

    // Template Studio: свои шаблоны собираются из блоков страницы или с нуля из палитры.
    // Создание и удаление меняют каталог разделов — только администратор; применение — право конструктора.
    if ($op === 'studio-create' || $op === 'studio-save' || $op === 'studio-delete') {
        if (!roleGrantsManage(currentUser())) {
            finishAppAction(['ok' => false, 'error' => 'Управлять шаблонами Studio может только администратор.'], '/admin/templates', '');

            return;
        }

        // Новый макет начинается с одного блока из палитры; остальные добавляются в карточке.
        if ($op === 'studio-create') {
            $created = templateStudioCreate([
                'title' => postString('studio_title'),
                'slug' => postString('studio_slug'),
                'description' => postString('studio_description'),
                'layout' => postString('studio_layout'),
                'kind' => postString('studio_kind'),
            ]);

            if (($created['ok'] ?? false) === true) {
                auditLog('studio.create', 'template', (string) $created['id'], [], 'Собран макет Studio с нуля');
                finishAppAction(
                    ['ok' => true, 'error' => ''],
                    templatesStudioBack(postString('back'), '/admin/templates'),
                    'studio_created'
                );

                return;
            }

            finishAppAction($created, '/admin/templates', '');

            return;
        }

        if ($op === 'studio-save') {
            $sourceId = postString('source_page');
            $rows = pageSections($sourceId);
            $sections = array_map(static fn (array $row): array => templateStudioSectionValues($row), $rows);

            $saved = templateStudioSave(null, [
                'title' => postString('studio_title'),
                'slug' => postString('studio_slug'),
                'description' => postString('studio_description'),
                'layout' => postString('studio_layout'),
                'sections' => $sections,
            ]);

            if (($saved['ok'] ?? false) === true) {
                auditLog('studio.save', 'template', (string) $saved['id'], [], 'Создан шаблон Studio');
                finishAppAction(['ok' => true, 'error' => ''], templatesStudioBack(postString('back'), '/admin/templates'), 'studio_saved');

                return;
            }

            finishAppAction($saved, '/admin/templates', '');

            return;
        }

        $deleted = templateStudioDelete(postString('studio_id'));
        if (($deleted['ok'] ?? false) === true) {
            auditLog('studio.delete', 'template', postString('studio_id'), [], 'Удалён шаблон Studio');
            finishAppAction(['ok' => true, 'error' => ''], '/admin/templates', 'studio_deleted');

            return;
        }

        finishAppAction($deleted, '/admin/templates', '');

        return;
    }

    // Порядок блоков в шаблоне Studio меняет сам шаблон, поэтому право — администратора.
    if ($op === 'studio-move') {
        if (!roleGrantsManage(currentUser())) {
            finishAppAction(['ok' => false, 'error' => 'Управлять шаблонами Studio может только администратор.'], '/admin/templates', '');

            return;
        }

        $moved = templateStudioMove(postString('studio_id'), postInt('from') ?? -1, postInt('to') ?? -1);
        if (($moved['ok'] ?? false) === true) {
            finishAppAction($moved, '/admin/templates', 'studio_moved');

            return;
        }

        finishAppAction($moved, '/admin/templates', '');

        return;
    }

    // Палитра добавляет блок в макет, форма в карточке правит его поля, кнопка убирает блок.
    // Право то же, что у порядка: меняется содержимое шаблона, а не положение на странице.
    if ($op === 'studio-add' || $op === 'studio-edit' || $op === 'studio-remove') {
        if (!roleGrantsManage(currentUser())) {
            finishAppAction(['ok' => false, 'error' => 'Управлять шаблонами Studio может только администратор.'], '/admin/templates', '');

            return;
        }

        $studioId = postString('studio_id');
        if ($op === 'studio-add') {
            $added = templateStudioAddSection($studioId, postString('kind'), postInt('at'));
            if (($added['ok'] ?? false) === true) {
                auditLog('studio.section_added', 'template', $studioId, [], 'Добавлен блок в макет Studio');
                finishAppAction($added, '/admin/templates', 'studio_section_added');

                return;
            }

            finishAppAction($added, '/admin/templates', '');

            return;
        }

        if ($op === 'studio-edit') {
            $edited = templateStudioEditSection($studioId, postInt('index') ?? -1, [
                'title' => postString('title'),
                'badge' => postString('badge'),
                'lead_text' => postString('lead_text'),
                'note' => postString('note'),
                'image' => postString('image'),
                'image_alt' => postString('image_alt'),
                'width' => postString('width'),
                'width_custom' => postInt('width_custom'),
            ]);
            if (($edited['ok'] ?? false) === true) {
                auditLog('studio.section_edited', 'template', $studioId, [], 'Изменены поля блока макета Studio');
                finishAppAction($edited, '/admin/templates', 'studio_section_edited');

                return;
            }

            finishAppAction($edited, '/admin/templates', '');

            return;
        }

        $removed = templateStudioRemoveSection($studioId, postInt('index') ?? -1);
        if (($removed['ok'] ?? false) === true) {
            auditLog('studio.section_removed', 'template', $studioId, [], 'Убран блок из макета Studio');
            finishAppAction($removed, '/admin/templates', 'studio_section_removed');

            return;
        }

        finishAppAction($removed, '/admin/templates', '');

        return;
    }

    if ($op === 'studio-apply') {
        $studioPageId = postString('page');
        $appliedStudio = templateStudioApply(postString('studio_template'), $studioPageId, postString('replace') === '1', nowUtc());
        $toStudio = templatesStudioBack(
            postString('back'),
            $studioPageId === PAGES_HOME_ID ? '/admin/pages/home' : '/admin/pages/' . $studioPageId
        );

        if (($appliedStudio['ok'] ?? false) === true) {
            auditLog('studio.apply', 'page', $studioPageId, [], 'Применён шаблон Studio');
            finishAppAction(['ok' => true, 'error' => ''], $toStudio, 'studio_applied');

            return;
        }

        finishAppAction($appliedStudio, '/admin/templates', '');

        return;
    }

    // Перенос шаблона файлом: выгрузка отдаёт JSON вместо редиректа (иначе браузер сохранил бы
    // страницу), ввоз принимает файл и создаёт новый шаблон с проверкой формата.
    if ($op === 'studio-export') {
        $template = templateStudioFind(postString('studio_id'));
        if ($template === null) {
            finishAppAction(['ok' => false, 'error' => 'Шаблон не найден — обновите список.'], '/admin/templates', '');

            return;
        }

        $json = templateTransferJson($template);
        auditLog('studio.export', 'template', $template['id'], [], 'Выгружен шаблон Studio');
        respond(200, $json, [
            'Content-Type' => 'application/json; charset=utf-8',
            'Content-Disposition' => 'attachment; filename="' . templateTransferFilename($template['slug']) . '"',
            // Выгрузка — данные сайта: кэшировать её на прокси нельзя.
            'Cache-Control' => 'no-store',
        ]);
    }

    if ($op === 'studio-import') {
        if (!roleGrantsManage(currentUser())) {
            finishAppAction(['ok' => false, 'error' => 'Ввозить шаблоны Studio может только администратор.'], '/admin/templates', '');

            return;
        }

        $file = uploadedFile('template_file');
        if ($file === null) {
            finishAppAction(['ok' => false, 'error' => 'Выберите файл шаблона.'], '/admin/templates', '');

            return;
        }

        $raw = @file_get_contents((string) ($file['tmp_name'] ?? ''));
        $checked = templateTransferValidate(is_string($raw) ? $raw : '');

        if ($checked['error'] !== '') {
            finishAppAction(['ok' => false, 'error' => $checked['error']], '/admin/templates', '');

            return;
        }

        // Ввоз создаёт новый шаблон: чужой файл не перезаписывает существующий. Пустой адрес
        // означает «собери из названия» — правило адреса то же, что у сохранения.
        $payload = $checked['payload'];
        $saved = templateStudioSave(null, [
            'title' => $payload['title'],
            'slug' => $payload['slug'],
            'description' => $payload['description'],
            'layout' => $payload['layout'],
            'sections' => $payload['sections'],
        ]);

        if (($saved['ok'] ?? false) === true) {
            auditLog('studio.import', 'template', (string) $saved['id'], [], 'Ввезён шаблон Studio');
            finishAppAction(['ok' => true, 'error' => ''], '/admin/templates', 'studio_imported');

            return;
        }

        finishAppAction($saved, '/admin/templates', '');

        return;
    }

    if ($op !== 'apply') {
        finishAppAction(['ok' => false, 'error' => 'Неизвестное действие.'], '/admin/templates', '');

        return;
    }

    $pageId = postString('page');
    $key = postString('template');
    $replace = postString('replace') === '1';

    $result = templateLibraryApply($pageId, $key, $replace, nowUtc());
    $to = $pageId === PAGES_HOME_ID ? '/admin/pages/home' : '/admin/pages/' . $pageId;
    $applied = ($result['ok'] ?? false) === true;

    if ($applied) {
        auditLog(
            'template.apply',
            'page',
            $pageId,
            ['template' => $key, 'created' => (string) $result['created'], 'replace' => $replace ? '1' : '0'],
            'Применён шаблон «' . $key . '»'
        );
    }

    // Ключ уведомления передаётся литералом, а не из карты результата: страж NoticeKeyTest читает
    // аргументы вызова, и вычисленное значение он принять не может. Отказ ведёт обратно в
    // библиотеку — редактор пустой страницы не должен открываться «успехом».
    if ($applied) {
        finishAppAction($result, $to, 'template_applied');

        return;
    }

    finishAppAction($result, '/admin/templates', '');
}

// ---------------------------------------------------------------------------
// Дизайн → Библиотека паттернов: короткие наборы блоков для вставки в страницу
// ---------------------------------------------------------------------------

/**
 * Экран каталога паттернов. Фильтр категории живёт в адресе, как у библиотеки шаблонов:
 * неизвестная категория даёт пустой список, а не весь каталог.
 *
 * @param array<string, string> $params
 */
function coreAdminPatterns(array $params = []): void
{
    $alertReason = takeAdminFlashReason();
    $category = (string) (queryString('category', '') ?? '');

    render('admin/patterns', [
        'notice' => noticeForAdminScreen(CORE_NOTICE_TEXT),
        'alertTitle' => adminFailureTitle($alertReason),
        'alertReason' => $alertReason,
        'patterns' => patternLibraryFiltered($category),
        'categories' => PATTERN_LIBRARY_CATEGORIES,
        'category' => $category,
        'pages' => templateLibraryPageOptions(),
    ], ['title' => 'Библиотека паттернов — админка', 'noindex' => true]);
}

/**
 * Вставка паттерна. CSRF проверяется один раз на входе; страница приходит идентификатором,
 * поэтому паттерн можно вставить и на главную, у которой идентификатор — пустая строка.
 *
 * @param array<string, string> $params
 */
function coreAdminPatternsAction(array $params = []): void
{
    csrfCheck();

    if (postString('op') !== 'insert') {
        finishAppAction(['ok' => false, 'error' => 'Неизвестное действие.'], '/admin/patterns', '');

        return;
    }

    $pageId = postString('page');
    $key = postString('pattern');
    $result = patternLibraryApply($pageId, $key, nowUtc());
    $inserted = ($result['ok'] ?? false) === true;

    if ($inserted) {
        auditLog(
            'pattern.insert',
            'page',
            $pageId,
            ['pattern' => $key, 'created' => (string) $result['created']],
            'Добавлен паттерн «' . $key . '»'
        );
    }

    if ($inserted) {
        $to = $pageId === PAGES_HOME_ID ? '/admin/pages/home' : '/admin/pages/' . $pageId;
        finishAppAction($result, $to, 'pattern_applied');

        return;
    }

    finishAppAction($result, '/admin/patterns', '');
}

// ---------------------------------------------------------------------------
// Заявки с публичных форм и их админка (§17)
// ---------------------------------------------------------------------------

/** @param array<string, string> $params */
function coreLeadSubmit(array $params = []): void
{
    csrfCheck();

    $ip = clientIp();
    $source = leadSourceOrEmpty(postString('source'));

    // Лимит считается и записывается до ловушки и валидации, как в портале: вызов сверх предела
    // отказывает, а обычный — пишет попытку.
    if (leadRateTooMany('ip:' . $ip, LEAD_RATE_LIMIT, LEAD_RATE_WINDOW_MINUTES)) {
        leadRedirect($source, 'lead_failed', 'Заявки с одного адреса принимаются не чаще пяти в час. Попробуйте позже.');
    }

    $data = [
        'name' => postString('name'),
        'contact' => postString('contact'),
        'message' => postString('message'),
        'source' => $source,
        'company' => postString('company'),
        'consent' => postString('consent'),
    ];

    // Ловушка для ботов отвечает тем же «спасибо», что и настоящему человеку: по ответу нельзя
    // определить, сработала она или нет.
    if (leadIsJunk($data)) {
        leadRedirect($source, 'lead_sent', '');
    }

    $error = leadValidationError($data);

    if ($error !== '') {
        leadRedirect($source, 'lead_failed', $error);
    }

    $created = leadCreate($data);

    if (!($created['ok'] ?? false)) {
        leadRedirect($source, 'lead_failed', (string) ($created['error'] ?? 'Заявка не сохранилась.'));
    }

    leadConfirmSend((string) $created['id'], trim((string) $data['name']), trim((string) $data['contact']));

    // Согласие — отдельное доказательство: строка журнала переживёт удаление заявки.
    consentRecord(trim((string) $data['contact']), 'lead', $source);
    auditLog('lead.create', 'lead', (string) $created['id'], ['source' => $source], 'Заявка с публичной формы');

    leadRedirect($source, 'lead_sent', '', trim((string) $data['contact']));
}

/**
 * PRG-редирект обратно к форме: человек остаётся у блока, а не прыгает вверх страницы. Цель
 * собирается из нормализованного источника — чужой домен и «//» в него не проходят. Ошибка
 * показывается flash-причиной, успешный контакт — подписью «подтверждение придёт на почту».
 */
function leadRedirect(string $source, string $notice, string $error, string $acceptedContact = ''): never
{
    startSession();

    if ($error !== '') {
        $_SESSION['lead_error'] = $error;
    } else {
        unset($_SESSION['lead_error']);
    }

    if ($acceptedContact !== '') {
        $_SESSION['lead_accepted'] = $acceptedContact;
    } else {
        unset($_SESSION['lead_accepted']);
    }

    $target = leadRedirectTarget($source);
    redirect(queryAppend($target, 'notice', $notice) . leadSourceFragment($source));
}

// Путь для редиректа без якоря: queryAppend() обязан добавить notice до «#», иначе параметр
// уедет в якорь и не прочитается. Путь без схемы гарантирован leadSourceOrEmpty().
function leadRedirectTarget(string $source): string
{
    if ($source === '') {
        return '/';
    }

    $path = (string) (strtok($source, '?#') ?: '/');

    if (!str_starts_with($path, '/') || str_starts_with($path, '//')) {
        return '/';
    }

    $query = str_contains($source, '?draft=1') ? '?draft=1' : '';

    return $path . $query;
}

function leadSourceFragment(string $source): string
{
    $pos = strpos($source, '#');

    return $pos === false ? '' : substr($source, $pos);
}

// Читает и стирает flash-причину отказа публичной формы: показывается ровно один раз.
function takeLeadFlashReason(): string
{
    startSession();
    $reason = $_SESSION['lead_error'] ?? '';
    unset($_SESSION['lead_error']);

    return is_string($reason) ? $reason : '';
}

// Читает и стирает принятый контакт (для подписи «подтверждение придёт на …»).
function takeLeadAcceptedContact(): string
{
    startSession();
    $contact = $_SESSION['lead_accepted'] ?? '';
    unset($_SESSION['lead_accepted']);

    return is_string($contact) ? $contact : '';
}

/** @param array<string, string> $params */
function coreAdminLeads(array $params = []): void
{
    $alertReason = takeAdminFlashReason();
    $status = leadAdminStatus(queryString('status'));
    $query = trim((string) queryString('q', ''));
    $page = max(1, (int) queryString('page', '1'));
    $result = leadsPage($status, $query, $page);

    render('admin/leads', [
        'notice' => noticeForAdminScreen(CORE_NOTICE_TEXT),
        'alertTitle' => adminFailureTitle($alertReason),
        'alertReason' => $alertReason,
        'rows' => $result['rows'],
        'total' => $result['total'],
        'pages' => $result['pages'],
        'page' => min($page, $result['pages']),
        'status' => $status,
        'query' => $query,
    ], ['title' => 'Заявки — админка', 'noindex' => true]);
}

// Фильтр админки: NEW (по умолчанию), DONE, ALL. Чужое значение тихо сводится к NEW — открывать
// пустую вкладку не за чем.
function leadAdminStatus(mixed $raw): string
{
    return $raw === LEAD_STATUS_DONE || $raw === 'ALL' ? (string) $raw : LEAD_STATUS_NEW;
}

/** @param array<string, string> $params */
function coreAdminLeadsAction(array $params = []): void
{
    csrfCheck();

    $op = postString('op');
    $id = postString('lead');
    $status = leadAdminStatus(postString('status'));
    $query = trim(postString('q'));

    $result = match ($op) {
        'set-status' => leadSetStatus($id, postString('target')),
        'delete' => leadDelete($id),
        'reply' => leadReplySend($id, postString('text'), (string) (currentUser()['email'] ?? '')),
        default => ['ok' => false, 'error' => 'Неизвестное действие.'],
    };

    $notice = match ($op) {
        'set-status' => 'lead_status_saved',
        'delete' => 'lead_deleted',
        'reply' => 'lead_reply_sent',
        default => '',
    };

    if (($result['ok'] ?? false) === true) {
        auditLog('lead.' . $op, 'lead', $id, [], 'Действие с заявкой в админке');
    }

    finishAppAction($result, '/admin/leads' . leadAdminQuery($status, $query), $notice);
}

// Адресная часть списка после действия: фильтр и поиск возвращаются, чтобы человек остался в
// том же списке, а не прыгнул в «Новые».
function leadAdminQuery(string $status, string $query): string
{
    $parts = [];

    if ($status !== LEAD_STATUS_NEW) {
        $parts[] = 'status=' . rawurlencode($status);
    }

    if (trim($query) !== '') {
        $parts[] = 'q=' . rawurlencode(trim($query));
    }

    return $parts === [] ? '' : '?' . implode('&', $parts);
}

// ---------------------------------------------------------------------------
// RELEASE 2.1: корзина, медиатека, журнал действий, согласия и сквозной поиск
// ---------------------------------------------------------------------------

/** @param array<string, string> $params */
function coreAdminTrash(array $params = []): void
{
    $alertReason = takeAdminFlashReason();

    render('admin/trash', [
        'notice' => noticeForAdminScreen(CORE_NOTICE_TEXT),
        'alertTitle' => adminFailureTitle($alertReason),
        'alertReason' => $alertReason,
        'rows' => trashList(),
    ], ['title' => 'Корзина — админка', 'noindex' => true]);
}

/** @param array<string, string> $params */
function coreAdminTrashAction(array $params = []): void
{
    csrfCheck();

    $op = postString('op');
    $id = postString('item');

    $result = match ($op) {
        'restore' => trashRestore($id),
        'purge' => trashPurge($id),
        'empty' => trashEmpty(),
        default => ['ok' => false, 'error' => 'Неизвестное действие.'],
    };

    $notice = match ($op) {
        'restore' => 'trash_restored',
        'purge' => 'trash_purged',
        'empty' => 'trash_emptied',
        default => '',
    };

    finishAppAction($result, '/admin/trash', $notice);
}

/** @param array<string, string> $params */
function coreAdminMedia(array $params = []): void
{
    $queryRaw = queryString('q', '');
    $query = is_string($queryRaw) ? trim($queryRaw) : '';
    $formatRaw = queryString('format', '');

    // JSON для модального выбора картинки: тот же приватный маршрут медиатеки, без HTML-обвязки.
    if ($formatRaw === 'json') {
        $items = [];

        foreach (mediaRows($query) as $row) {
            $items[] = [
                'id' => (string) $row['id'],
                'path' => (string) $row['path'],
                'title' => (string) $row['title'],
                'alt' => (string) $row['alt'],
                'width' => (int) $row['width'],
                'height' => (int) $row['height'],
                'mime' => (string) $row['mime'],
            ];
        }

        respond(200, json_encode(['items' => $items], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR), [
            'Content-Type' => 'application/json; charset=utf-8',
            'Cache-Control' => 'no-store',
            'X-Robots-Tag' => 'noindex, nofollow',
        ]);
    }

    $alertReason = takeAdminFlashReason();
    $usageRaw = queryString('usage', '');
    $usageId = is_string($usageRaw) ? $usageRaw : '';
    $usage = [];
    $usageTitle = '';

    if ($usageId !== '') {
        $media = mediaById($usageId);

        if ($media !== null) {
            $usageTitle = (string) ($media['title'] !== '' ? $media['title'] : basename((string) $media['path']));
            $usage = mediaUsage((string) $media['path']);
        }
    }

    render('admin/media', [
        'notice' => noticeForAdminScreen(CORE_NOTICE_TEXT),
        'alertTitle' => adminFailureTitle($alertReason),
        'alertReason' => $alertReason,
        'rows' => mediaRows($query),
        'query' => $query,
        'usageId' => $usageId,
        'usageTitle' => $usageTitle,
        'usage' => $usage,
    ], ['head' => FILE_FIELD_HEAD, 'title' => 'Медиатека — админка', 'noindex' => true]);
}

/** @param array<string, string> $params */
function coreAdminMediaAction(array $params = []): void
{
    csrfCheck();

    $op = postString('op');

    // Загрузка картинки из визуального редактора: сразу в медиатеку и JSON-ответом,
    // чтобы вставить путь в текст без перезагрузки формы.
    if ($op === 'upload' && postString('format') === 'json') {
        $file = uploadedFile('file');
        $jsonHeaders = [
            'Content-Type' => 'application/json; charset=utf-8',
            'Cache-Control' => 'no-store',
            'X-Robots-Tag' => 'noindex, nofollow',
        ];

        if ($file === null) {
            respond(200, json_encode(['ok' => false, 'error' => 'Выберите файл для загрузки.'], JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR), $jsonHeaders);
        }

        $title = postString('title');
        $stored = mediaStore($file, $title, postString('alt'));

        if (($stored['ok'] ?? false) !== true) {
            respond(200, json_encode([
                'ok' => false,
                'error' => (string) ($stored['error'] ?? 'Файл не принят.'),
            ], JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR), $jsonHeaders);
        }

        $media = mediaById((string) ($stored['id'] ?? ''));

        respond(200, json_encode([
            'ok' => true,
            'id' => (string) ($stored['id'] ?? ''),
            'path' => (string) ($media['path'] ?? ''),
            'title' => (string) ($media['title'] ?? ''),
            'alt' => (string) ($media['alt'] ?? ''),
        ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR), $jsonHeaders);
    }

    if ($op === 'upload') {
        $file = uploadedFile('file');

        if ($file === null) {
            finishAppAction(['ok' => false, 'error' => 'Выберите файл для загрузки.'], '/admin/media', '');
        }

        $stored = mediaStore($file, postString('title'), postString('alt'));
        $uploaded = ($stored['ok'] ?? false) === true;
        finishAppAction($stored, '/admin/media', $uploaded ? 'media_uploaded' : '');

        return;
    }

    $id = postString('media');
    $result = match ($op) {
        'save' => mediaUpdate($id, postString('title'), postString('alt')),
        'delete' => mediaDelete($id),
        'sync' => mediaSync(),
        default => ['ok' => false, 'error' => 'Неизвестное действие.'],
    };

    $notice = match ($op) {
        'save' => 'media_saved',
        'delete' => 'media_deleted',
        'sync' => 'media_sync_done',
        default => '',
    };

    finishAppAction($result, '/admin/media', $notice);
}

/** @param array<string, string> $params */
function coreAdminAudit(array $params = []): void
{
    $alertReason = takeAdminFlashReason();
    $queryRaw = queryString('q', '');
    $query = is_string($queryRaw) ? trim($queryRaw) : '';
    $pageRaw = queryString('page', '1');
    $page = max(1, is_string($pageRaw) ? (int) $pageRaw : 1);
    $result = auditPage($page, $query);

    render('admin/audit', [
        // Плашки берутся тем же путём, что и на остальных экранах админки: adminShell() ждёт
        // notice/alertTitle/alertReason у каждого шаблона, и без них экран падал на сборке оболочки.
        'notice' => noticeForAdminScreen(CORE_NOTICE_TEXT),
        'alertTitle' => adminFailureTitle($alertReason),
        'alertReason' => $alertReason,
        'rows' => $result['rows'],
        'total' => $result['total'],
        'pages' => $result['pages'],
        'page' => min($page, $result['pages']),
        'query' => $query,
    ], ['title' => 'Журнал действий — админка', 'noindex' => true]);
}

/** @param array<string, string> $params */
function coreAdminConsents(array $params = []): void
{
    $alertReason = takeAdminFlashReason();
    $queryRaw = queryString('q', '');
    $query = is_string($queryRaw) ? trim($queryRaw) : '';
    $pageRaw = queryString('page', '1');
    $page = max(1, is_string($pageRaw) ? (int) $pageRaw : 1);
    $result = consentPage($page, $query);

    render('admin/consents', [
        'notice' => noticeForAdminScreen(CORE_NOTICE_TEXT),
        'alertTitle' => adminFailureTitle($alertReason),
        'alertReason' => $alertReason,
        'rows' => $result['rows'],
        'total' => $result['total'],
        'pages' => $result['pages'],
        'page' => min($page, $result['pages']),
        'query' => $query,
    ], ['title' => 'Согласия — админка', 'noindex' => true]);
}

/** @param array<string, string> $params */
function coreAdminConsentsExport(array $params = []): void
{
    $queryRaw = queryString('q', '');
    $query = is_string($queryRaw) ? trim($queryRaw) : '';
    $csv = "\xEF\xBB\xBF" . consentCsv($query);
    $filename = 'consents-' . moscowDayKey(nowUtc()) . '.csv';

    respond(200, $csv, [
        'Content-Type' => 'text/csv; charset=utf-8',
        'Content-Disposition' => 'attachment; filename="' . $filename . '"',
        // Выгрузка содержит персональные данные: поисковику и кэшу здесь делать нечего.
        'X-Robots-Tag' => 'noindex, nofollow',
        'Cache-Control' => 'no-store',
    ]);
}

/** @param array<string, string> $params */
function coreAdminSearch(array $params = []): void
{
    $alertReason = takeAdminFlashReason();
    $queryRaw = queryString('q', '');
    $query = is_string($queryRaw) ? trim($queryRaw) : '';
    $result = globalSearch($query);

    render('admin/search', [
        'notice' => noticeForAdminScreen(CORE_NOTICE_TEXT),
        'alertTitle' => adminFailureTitle($alertReason),
        'alertReason' => $alertReason,
        'query' => $result['query'],
        'groups' => $result['groups'],
        'total' => $result['total'],
        'minimum' => SEARCH_MIN,
    ], ['title' => 'Поиск — админка', 'noindex' => true]);
}

/**
 * Поля пункта из формы карты. Слот — только у формы добавления: в правке он и так игнорируется
 * нормализатором по слоту строки, а лишнее поле не мешает.
 *
 * @return array<string, mixed>
 */
function menuRawFromPost(): array
{
    return [
        'label' => postString('label'),
        'href' => postString('href'),
        'section' => postString('section'),
        'blank' => postString('blank'),
    ];
}

// Куда пускаем после входа: только внутренний путь, который начинается с одного «/» и дальше не
// содержит ни «/», ни обратного слэша — браузер сводит «//host» и «/\host» к адресу чужого сайта.
// «://» внутри строки — прямая ссылка наружу, её тоже отклоняем целиком.
function isInternalNextPath(string $next): bool
{
    if ($next === '' || !str_starts_with($next, '/')) {
        return false;
    }

    $second = substr($next, 1, 1);
    if ($second === '/' || $second === '\\') {
        return false;
    }

    return !str_contains($next, '://');
}
