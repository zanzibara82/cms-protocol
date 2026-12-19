<?php

declare(strict_types=1);

// Иерархия шаблонов из спецификации §5.6: приложение → тема → ядро → 404. Тема добавляет вёрстку,
// не трогая код приложения; каталог темы можно перекрыть настройкой EXTRA_THEME_DIR (её
// используют тесты, чтобы не создавать файлы в настоящей теме).
/** @return list<string> */
function themeRoots(): array
{
    $root = dirname(__DIR__);
    $extra = (string) configValue('EXTRA_THEME_DIR', '');

    // Порядок: подменённый каталог (тесты и EXTRA_THEME_DIR) → активная тема из `themes/` →
    // встроенная `theme/`. Активная тема идёт раньше встроенной, но позже EXTRA_THEME_DIR: иначе
    // тесты, подменяющие каркас, получали бы файлы установленной темы вместо своих.
    $roots = [];
    if ($extra !== '') {
        $roots[] = $extra;
    }
    $active = function_exists('themeActiveRoot') ? themeActiveRoot() : '';
    if ($active !== '') {
        $roots[] = $active;
    }
    $roots[] = $root . '/theme';

    return $roots;
}

/**
 * Разрешает теме перекрыть шаблон приложения только если она явно объявила его в `templates`
 * манифеста. Имена проверяются регуляркой: из манифеста не должно пройти ничего, кроме пар
 * «раздел/шаблон». Кэш живёт до конца процесса, как и у других настроек темы.
 */
/** @return array<string, array<string, bool>> */
function &templateOverrideCache(): array
{
    static $cache = [];

    return $cache;
}

function templateOverrideCacheReset(): void
{
    $cache = &templateOverrideCache();
    $cache = [];
}

function themeAllowsTemplateOverride(string $root, string $name): bool
{
    $cache = &templateOverrideCache();

    if (!function_exists('themeManifestParse')) {
        return false;
    }

    if (!array_key_exists($root, $cache)) {
        $json = @file_get_contents(rtrim($root, '/\\') . DIRECTORY_SEPARATOR . 'theme.json');
        $manifest = is_string($json) ? themeManifestParse($json) : ['error' => 'theme.json не читается', 'templates' => []];
        $allowed = [];

        if ($manifest['error'] === '') {
            foreach ((array) $manifest['templates'] as $entry) {
                $entry = (string) $entry;
                if (preg_match('/^[a-z0-9-]+\/[a-z0-9-]+$/', $entry) === 1) {
                    $allowed[$entry] = true;
                }
            }
        }

        $cache[$root] = $allowed;
    }

    return isset($cache[$root][$name]);
}

function templatePathCacheVersion(): int
{
    if (defined('SETUP_FLOW')) {
        return 0;
    }

    // Экран «сайт не установлен» рендерится без схемы: читать опцию там нельзя.
    try {
        return max(0, (int) getOption('template_cache_version', '0'));
    } catch (Throwable) {
        return 0;
    }
}

/** Сброс кеша путей: вызывается после правки темы и кнопкой в админке. */
function templatePathCacheReset(): void
{
    $registry = &templatePathCache();
    $registry = [];
    if (!defined('SETUP_FLOW')) {
        setOption('template_cache_version', (string) (templatePathCacheVersion() + 1));
    }
}

/** @return array<string, string> */
function &templatePathCache(): array
{
    static $cache = [];

    return $cache;
}

function resolveTemplate(string $template): string
{
    $roots = themeRoots();
    $key = str_replace(['..', '\\'], '', $template) . '|' . implode('|', $roots) . '|' . templatePathCacheVersion();
    $cache = &templatePathCache();
    if (isset($cache[$key])) {
        return $cache[$key];
    }

    return $cache[$key] = resolveTemplateUncached($template, $roots);
}

/** @param list<string> $roots */
function resolveTemplateUncached(string $template, array $roots): string
{
    // «..» и обратный слэш вырезаются: имя шаблона приходит из кода, но лишний барьер не мешает.
    $name = str_replace(['..', '\\'], '', $template);
    $parts = explode('/', $name);
    $root = dirname(__DIR__);

    $candidates = [];
    if (count($parts) >= 2) {
        // Обычно приложение идёт первым. Но если тема объявила шаблон в манифесте, её файл
        // встаёт раньше — это и есть контракт полной интеграции: тема меняет вёрстку раздела,
        // не трогая код приложения. Без объявления приоритет остаётся прежним.
        foreach ($roots as $theme) {
            if (themeAllowsTemplateOverride($theme, $name)) {
                $candidates[] = rtrim($theme, '/') . '/templates/' . $name . '.php';
            }
        }
        $candidates[] = $root . '/apps/' . $parts[0] . '/templates/' . implode('/', array_slice($parts, 1)) . '.php';
    }
    foreach ($roots as $theme) {
        $candidate = rtrim($theme, '/') . '/' . $name . '.php';
        if (!in_array($candidate, $candidates, true)) {
            $candidates[] = $candidate;
        }
    }
    $candidates[] = $root . '/core/templates/' . $name . '.php';

    foreach ($candidates as $candidate) {
        if (is_file($candidate)) {
            return $candidate;
        }
    }

    return $root . '/theme/404.php';
}

// partial() возвращает строку: её можно собрать в переменную и передать в layout, не смешивая
// вывод с данными.
/** @param array<string, mixed> $data */
function partial(string $template, array $data = []): string
{
    $file = resolveTemplate($template);

    ob_start();
    (static function (string $__file, array $__scope): void {
        /** @var array<string, mixed> $__scope */
        extract($__scope, EXTR_SKIP);
        require $__file;
    })($file, $data);

    return (string) ob_get_clean();
}

// render() печатает страницу целиком: шаблон внутри layout, метаданные из $page.
/**
 * @param array<string, mixed> $data
 * @param array{title?: string, description?: string, noindex?: bool, head?: string} $page
 */
function render(string $template, array $data = [], array $page = []): void
{
    // Рендер целиком идёт в собственный буфер: если каркас активной темы бросит исключение
    // после частичной печати, эту часть нужно выбросить до повторной отрисовки встроенной темой.
    // Внутрифункциональный флаг защищает от рекурсии, если смена темы не помогла.
    static $fallbackInProgress = false;

    $bufferLevel = ob_get_level();
    ob_start();

    try {
        renderPage($template, $data, $page);
    } catch (Throwable $error) {
        while (ob_get_level() > $bufferLevel) {
            ob_end_clean();
        }

        $slug = '';
        try {
            $slug = themeActiveSlug();
        } catch (Throwable) {
            // База недоступна: повторная запись настройки всё равно не поможет.
        }

        logError('theme.render_failed', [
            'theme' => $slug,
            'template' => $template,
            'message' => $error->getMessage(),
        ]);

        if ($slug !== '' && !$fallbackInProgress) {
            try {
                setOption('active_theme', '');
            } catch (Throwable $fallbackError) {
                // Запись настройки тоже упала: скрывать исходную причину отказа нельзя.
                logError('theme.fallback_failed', ['message' => $fallbackError->getMessage()]);
                throw $error;
            }
            $fallbackInProgress = true;

            try {
                render($template, $data, $page);
            } finally {
                $fallbackInProgress = false;
            }

            return;
        }

        throw $error;
    }

    /* @safe html */ echo (string) ob_get_clean();
}

/**
 * Сборка страницы внутри буфера render(). Вынесена отдельно, чтобы откат темы ловил любое
 * исключение — от шаблона, хука или каркаса — и перерисовывал страницу заново.
 *
 * @param array<string, mixed> $data
 * @param array{title?: string, description?: string, noindex?: bool, head?: string} $page
 */
function renderPage(string $template, array $data = [], array $page = []): void
{
    $content = partial($template, $data);

    $title = (string) ($page['title'] ?? (string) configValue('SITE_NAME', 'Сайт'));
    $description = (string) ($page['description'] ?? '');
    $noindex = (bool) ($page['noindex'] ?? false);
    $robots = (string) ($page['robots'] ?? '');
    // Сайтовая обвязка (шапка и подвал) по умолчанию есть. Установщик ставит chrome = false:
    // до успешного шага 2 сайтыи навигационный слой не существует, а читать базу на его экранах
    // нельзя — файл настроек может вести на недоступную базу (заготовка установщика), и любая
    // попытка подключения умерла бы пятисотым посреди разметки шага.
    $chrome = (bool) ($page['chrome'] ?? true);

    // Админка — рабочая поверхность: сайтовая шапка и подвал там не нужны. Они заменяются
    // боковым меню с профилем, которое собирает adminShell().
    //
    // Условие смотрит на шаблон, а не только на адрес: по адресу `/admin/...` печатаются ещё и
    // страницы отказа (`403`, `404`, `error`). Своего бокового меню у них нет — сняв обвязку по
    // одному адресу, мы оставили бы человека на голом тексте без единой ссылки. Правило простое:
    // обвязку теряет экран, который сам рисует меню, то есть шаблон каталога `admin/`.
    // Правило смотрит на шаблон, а не только на адрес: админки приложений живут по адресам
    // /commerce/admin, /news/admin и т. п., но рисуют то же боковое меню adminShell().
    if ($chrome && (str_starts_with($template, 'admin/') || str_contains($template, '/admin/'))
        && function_exists('currentUser') && currentUser() !== null) {
        $chrome = false;
    }

    // Фильтр page_meta — точка, где приложение правит страницу, не залезая в ядро: заголовок,
    // описание, директивы robots и свой HTML в head. Ядро отдаёт свои значения основой —
    // подписчик заменяет их своими, а не выдумывает страницу заново. Метку noindex снимать
    // нельзя: с ней страница лишается запрета хранения, который ставит ветка $noindex ниже.
    $meta = (array) applyFilters('page_meta', [
        'title' => $title,
        'description' => $description,
        'noindex' => $noindex,
        'robots' => $robots,
        'head' => (string) ($page['head'] ?? ''),
    ], $template, $data);

    $title = (string) ($meta['title'] ?? $title);
    $description = (string) ($meta['description'] ?? $description);
    $noindex = (bool) ($meta['noindex'] ?? $noindex);
    $robots = (string) ($meta['robots'] ?? $robots);

    // Общий флажок «Не индексировать сайт» закрывает публичные страницы от поисковиков.
    // Метка noindex и заголовок X-Robots-Tag ставятся тем же каналом, что и у приватных экранов.
    if (function_exists('siteNoindexEnabled') && siteNoindexEnabled()) {
        $noindex = true;
        // SEO-настройки страницы могут явно просить «index, follow» — общий запрет сильнее.
        $robots = 'noindex, nofollow';
    }

    ob_start();
    doAction('page_head');
    // Порядок: сначала вывод хука page_head, затем значение $page['head'] — читающий каскад видит их в этом порядке.
    // $page['head'] — сырой HTML по тому же правилу, что и вывод хука: его передаёт только первичный код
    // (ядро и приложения), никогда пользовательский ввод.
    $head = (string) ob_get_clean() . (string) ($meta['head'] ?? $page['head'] ?? '');

    // Оформление темы: палитра и размеры, сохранённые на экране «Дизайн → Оформление». Стиль идёт
    // в $head, а не в каркас: $head печатается всеми темами (и встроенной, и устанавливаемой) —
    // каркас темы, написанный до этой функции, иначе отключал бы палитру сайта. Сборка стилей
    // тут ни при чём: цвета — данные сайта, а не артефакт, и меняются без выкладки.
    //
    // Установщик (chrome = false) стиль не печатает: базы ещё нет, а экраны шага обязаны
    // открываться даже с заготовкой конфига, ведущей на недоступную базу.
    if ($chrome && function_exists('designSystemCurrent')) {
        $head .= designSystemCurrent()['css'];
    }

    ob_start();
    doAction('page_footer');
    $footer = (string) ob_get_clean();

    // Пакет V, находка 3 аудита просмотра: страница, помеченная `noindex`, запрещает кэширование своим
    // заголовком, а не значением `session.cache_limiter` по умолчанию. На хостинге со своей php.ini, где
    // этот лимитер выставлен в `public` или оставлен пустым, HTML админки, входа и установщика стал бы
    // кэшируемым, и метка `noindex` не спасла бы — она описывает индексирование, а не хранение ответа.
    // Вызов `header()` с таким же именем заменяет значение, поэтому наш заголовок перекрывает тот,
    // что прислал лимитер.
    if ($noindex && !headers_sent()) {
        header('Cache-Control: no-store');
        // X-Robots-Tag — второй канал запрета индексирования для ответов, у которых нет <meta>:
        // предпросмотр по ссылке и выгрузки. Заголовок дублирует метку и работает, даже если
        // страницу заберут без разбора HTML.
        header('X-Robots-Tag: noindex, nofollow');
    }

    // Каркас ищется по обычной иерархии: активная тема перекрывает встроенный `theme/layout.php`.
    // Прямой require встроенного пути сделал бы переключение темы декоративным — настройка менялась
    // бы, а страница оставалась прежней.
    //
    // Макет страницы доезжает до каркаса переменной: шаблон ветвится на именах макетов, а каркас
    // читает флаги описания (page-layout.php). Так новый макет не требует правки каркаса, и темы
    // получают его даром.
    $layout = (string) ($page['layout'] ?? PAGE_LAYOUT_DEFAULT);

    // Админка занимает всю ширину: макеты сайта с max-w-* остаются публичным страницам.
    if (!$chrome && (str_starts_with(requestPath(), '/admin') || str_contains($template, '/admin/'))) {
        $layout = 'blank';
    }

    // Тема может прислать свой каркас под конкретный макет (layout-<имя>.php). Файл проверен
    // ядром по whitelist манифеста, поэтому это дополнение, а не путь из пользовательского ввода.
    $layoutFile = themeLayoutFile($layout);

    require $layoutFile !== '' ? $layoutFile : resolveTemplate('layout');
}

// Страницы отказа задают статус и заголовки в respond(), поэтому им нужна собранная строка, а не
// печать: renderToString() — тот же render() с тем же каркасом темы, только вывод возвращается,
// а не печатается, и уходит в respond() единственным каналом ответа.
/**
 * @param array<string, mixed> $data
 * @param array{title?: string, description?: string, noindex?: bool, head?: string} $page
 */
function renderToString(string $template, array $data = [], array $page = []): string
{
    ob_start();
    render($template, $data, $page);

    return (string) ob_get_clean();
}

// Настоящие размеры картинки из публичного каталога: [ширина, высота] либо [0, 0], если файл не
// читается. Шаблоны считают от них height, а не приравнивают его к width: браузер по честным
// размерам заранее занимает под картинку место. Кэш живёт до конца процесса, а не до конца запроса:
// php -S и FPM обслуживают несколько запросов одним процессом, а файл за это время меняется только
// при сборке ассетов.
/** @return array{0: int, 1: int} */
function imageNaturalSize(string $relative): array
{
    /** @var array<string, array{0: int, 1: int}> $sizes */
    static $sizes = [];

    if (isset($sizes[$relative])) {
        return $sizes[$relative];
    }

    $public = realpath(__DIR__ . '/../public');
    // Путь опрашивается внутри публичного каталога: `..` и абсолютный адрес наружу не выводят, а
    // отсутствующий каталог означает «не читается», а не чужой файл вместо картинки.
    $path = is_string($public) ? realpath($public . '/' . str_replace('\\', '/', $relative)) : false;
    $info = (is_string($public) && is_string($path) && str_starts_with($path, $public . DIRECTORY_SEPARATOR))
        ? @getimagesize($path)
        : false;
    $sizes[$relative] = is_array($info) ? [(int) $info[0], (int) $info[1]] : [0, 0];

    return $sizes[$relative];
}

// Разметка абзаца: сырого HTML в материале нет, выделение задаётся **звёздочками**.
// Возвращает строку, которую шаблон печатает с пометкой /* @safe html */.
function richText(string $text): string
{
    $normalized = str_replace(["\r\n", "\r"], "\n", $text);
    $out = [];

    foreach (explode("\n", $normalized) as $line) {
        // textHtml() раскодирует сущности и разрешает безопасные строчные теги; поверх него
        // поддерживаем прежнее **выделение** из старых материалов только в тексте, не в атрибутах.
        $parts = preg_split('/(<[^>]*>)/u', textHtml($line), -1, PREG_SPLIT_DELIM_CAPTURE);

        if ($parts === false) {
            $out[] = textHtml($line);

            continue;
        }

        foreach ($parts as $index => $part) {
            if ($index % 2 === 0) {
                $parts[$index] = (string) preg_replace('/\*\*(.+?)\*\*/u', '<strong>$1</strong>', (string) $part);
            }
        }

        $out[] = implode('', $parts);
    }

    return implode('<br>', $out);
}

// Точка вывода, которую приложение наполняет своим содержимым: ядро знает только имя зоны.
// Печатает, а не возвращает строку, — вызов стоит внутри шаблона и обязан встать в общий поток
// страницы. Пустая зона не печатает ни байта, включая обёртку: сайт без раздела не обрастает
// пустыми рамками (решение 5 спецификации).
/**
 * @param array<string, mixed> $data контекст страницы для подписчика: адрес материала, рубрика
 */
function region(string $name, array $data = []): void
{
    $html = (string) applyFilters('region_' . $name, '', $name, $data);

    if (trim($html) === '') {
        return;
    }

    echo partial('region', ['zone' => $name, 'content' => $html]);
}
