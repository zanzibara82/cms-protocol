<?php

declare(strict_types=1);

// Установка темы из ZIP. Отдельный слой с жёсткой проверкой архива: распаковка чужого файла
// в документ-корень — это Zip Slip, символические ссылки, исполняемые файлы и перезапись чужого
// каталога. Нельзя доверять ни имени из архива, ни расширению загруженного файла.
//
// Архив обязан содержать ровно один каталог с безопасным slug; внутри разрешены только
// theme.json, layout.php, файлы разметки и картинки превью. При любом отказе временный каталог
// удаляется, а существующая тема не трогается.

const THEME_ZIP_MAX_BYTES = 5242880;
const THEME_ZIP_MAX_ENTRY_BYTES = 1048576;
const THEME_ZIP_MAX_TOTAL_BYTES = 20971520;

/** Проверка одного имени из архива: только вложенные пути внутри каталога темы. */
function themeZipEntryName(string $name): bool
{
    if ($name === '' || str_contains($name, '\\') || str_contains($name, "\0")) {
        return false;
    }

    if (str_starts_with($name, '/') || preg_match('/(^|\/)\.\.(\/|$)/', $name) === 1) {
        return false;
    }

    return preg_match('#^[a-z0-9][a-z0-9-]*(/.*)?$#', $name) === 1;
}

/** Разрешённые типы файлов внутри архива темы. PHP нужен только для каркаса и его вариантов. */
function themeZipEntryAllowed(string $relative, bool $directory): bool
{
    if ($directory) {
        return true;
    }

    $extension = strtolower((string) pathinfo($relative, PATHINFO_EXTENSION));

    return in_array($extension, ['php', 'json', 'png', 'jpg', 'jpeg', 'webp'], true);
}

/** Рекурсивная уборка временного каталога при любом отказе установки. */
function themeZipRemoveDir(string $dir): void
{
    if (!is_dir($dir)) {
        return;
    }

    $entries = @scandir($dir);
    if (is_array($entries)) {
        foreach ($entries as $entry) {
            if ($entry === '.' || $entry === '..') {
                continue;
            }
            $path = $dir . DIRECTORY_SEPARATOR . $entry;
            if (is_dir($path) && !is_link($path)) {
                themeZipRemoveDir($path);
            } else {
                @unlink($path);
            }
        }
    }

    @rmdir($dir);
}

/**
 * Проверка архива до любой записи на диск. Вынесена отдельно, чтобы правила можно было
 * тестировать на временных архивах без настоящей multipart-загрузки.
 *
 * @return array{ok: bool, error: string, slug: string, entries: list<array{index: int, relative: string, directory: bool}>, manifest: array<string, mixed>}
 */
function themeZipPlan(string $tmp): array
{
    $fail = static fn (string $error): array => [
        'ok' => false, 'error' => $error, 'slug' => '', 'entries' => [], 'manifest' => [],
    ];

    if (!class_exists('ZipArchive')) {
        return $fail('На сервере нет расширения zip — установка темы из архива недоступна.');
    }

    $zip = new ZipArchive();
    if ($zip->open($tmp) !== true) {
        return $fail('Файл не является архивом ZIP.');
    }

    $slug = '';
    $entries = [];
    $paths = [];
    $total = 0;

    for ($index = 0; $index < $zip->numFiles; $index++) {
        $stat = $zip->statIndex($index);
        if (!is_array($stat)) {
            $zip->close();

            return $fail('Не удалось прочитать содержимое архива.');
        }

        $name = str_replace('\\', '/', (string) ($stat['name'] ?? ''));
        if (!themeZipEntryName($name)) {
            $zip->close();

            return $fail('В архиве небезопасный путь: ' . $name);
        }

        $parts = explode('/', $name);
        $top = $parts[0];
        if ($slug === '') {
            if (preg_match('/^[a-z0-9](?:[a-z0-9-]*[a-z0-9])?$/', $top) !== 1) {
                $zip->close();

                return $fail('В архиве нет каталога темы с безопасным именем.');
            }
            $slug = $top;
        } elseif ($top !== $slug) {
            $zip->close();

            return $fail('Архив содержит несколько каталогов верхнего уровня.');
        }

        $relative = implode('/', array_slice($parts, 1));
        if ($relative === '') {
            continue; // запись самого каталога
        }

        $directory = str_ends_with($relative, '/');
        $relative = rtrim($relative, '/');
        if (!themeZipEntryAllowed($relative, $directory)) {
            $zip->close();

            return $fail('В архиве недопустимый тип файла: ' . $relative);
        }

        $opsys = 0;
        $attributes = 0;
        if ($zip->getExternalAttributesIndex($index, $opsys, $attributes)
            && $opsys === ZipArchive::OPSYS_UNIX
            && (($attributes >> 16) & 0170000) === 0120000) {
            $zip->close();

            return $fail('В архиве символическая ссылка: ' . $relative);
        }

        $entrySize = (int) ($stat['size'] ?? 0);
        if ($entrySize > THEME_ZIP_MAX_ENTRY_BYTES) {
            $zip->close();

            return $fail('Файл в архиве больше 1 МБ: ' . $relative);
        }
        $total += $entrySize;
        if ($total > THEME_ZIP_MAX_TOTAL_BYTES) {
            $zip->close();

            return $fail('Распакованный архив больше 20 МБ.');
        }

        if (!$directory && isset($paths[$relative])) {
            $zip->close();

            return $fail('В архиве дублируется файл: ' . $relative);
        }

        $paths[$relative] = true;
        $entries[] = ['index' => $index, 'relative' => $relative, 'directory' => $directory];
    }

    if ($slug === '') {
        $zip->close();

        return $fail('Архив пуст.');
    }

    if (!isset($paths['theme.json'], $paths['layout.php'])) {
        $zip->close();

        return $fail('В архиве нет theme.json или layout.php.');
    }

    $manifestJson = $zip->getFromName($slug . '/theme.json');
    $zip->close();
    if (!is_string($manifestJson)) {
        return $fail('theme.json не читается.');
    }

    $manifest = themeManifestParse($manifestJson);
    if ($manifest['error'] !== '') {
        return $fail($manifest['error']);
    }
    if ($manifest['slug'] !== $slug) {
        return $fail('Имя каталога и slug в манифесте не совпадают.');
    }
    foreach ([
        'layouts' => '/^[a-z0-9-]+$/',
        'templates' => '/^[a-z0-9-]+\/[a-z0-9-]+$/',
        'appStyles' => '/^[a-z0-9-]+$/',
    ] as $field => $pattern) {
        foreach ((array) $manifest[$field] as $value) {
            if (preg_match($pattern, (string) $value) !== 1) {
                return $fail('В манифесте небезопасное имя ' . $field . ': ' . (string) $value);
            }
        }
    }

    return ['ok' => true, 'error' => '', 'slug' => $slug, 'entries' => $entries, 'manifest' => $manifest];
}

/**
 * Проверка и установка архива темы. Возвращает результат значением: экран показывает причину
 * отказа, а не страницу 500. Запись в `themes/` идёт только после полной проверки содержимого.
 *
 * @param array<string, mixed> $file элемент $_FILES
 * @return array{ok: bool, error: string, slug: string, notice: string}
 */
function themeInstallZip(array $file): array
{
    $fail = static fn (string $error): array => ['ok' => false, 'error' => $error, 'slug' => '', 'notice' => ''];

    if ((int) ($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
        return $fail('Архив не загрузился — попробуйте ещё раз.');
    }

    $tmp = (string) ($file['tmp_name'] ?? '');
    if ($tmp === '' || !is_uploaded_file($tmp) || !is_file($tmp)) {
        return $fail('Файл пришёл не через форму — установка отклонена.');
    }

    $size = (int) (@filesize($tmp) ?: 0);
    if ($size <= 0 || $size > THEME_ZIP_MAX_BYTES) {
        return $fail('Архив пуст или больше 5 МБ.');
    }

    $plan = themeZipPlan($tmp);
    if (!$plan['ok']) {
        return $fail($plan['error']);
    }

    $slug = $plan['slug'];
    $root = themesRoot();
    $target = rtrim($root, '/\\') . DIRECTORY_SEPARATOR . $slug;
    if (is_dir($target) || is_file($target)) {
        return $fail('Тема с таким slug уже установлена.');
    }

    $temp = rtrim($root, '/\\') . DIRECTORY_SEPARATOR . '.install-' . bin2hex(random_bytes(8));
    if (!is_dir($root) && !mkdir($root, 0777, true) && !is_dir($root)) {
        return $fail('Каталог тем недоступен для записи.');
    }
    if (!mkdir($temp, 0777, true)) {
        return $fail('Не удалось создать временный каталог.');
    }

    $zip = new ZipArchive();
    if ($zip->open($tmp) !== true) {
        themeZipRemoveDir($temp);

        return $fail('Архив изменился между проверкой и распаковкой.');
    }

    foreach ($plan['entries'] as $entry) {
        if ($entry['directory']) {
            continue;
        }
        $path = $temp . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $entry['relative']);
        $parent = dirname($path);
        if (!is_dir($parent) && !mkdir($parent, 0777, true) && !is_dir($parent)) {
            themeZipRemoveDir($temp);
            $zip->close();

            return $fail('Не удалось создать каталог внутри темы.');
        }
        $realParent = realpath($parent);
        $realTemp = realpath($temp);
        if ($realParent === false || $realTemp === false
            || !str_starts_with($realParent . DIRECTORY_SEPARATOR, $realTemp . DIRECTORY_SEPARATOR)) {
            themeZipRemoveDir($temp);
            $zip->close();

            return $fail('Файл архива вышел за пределы темы.');
        }
        $bytes = $zip->getFromIndex((int) $entry['index']);
        if (!is_string($bytes) || file_put_contents($path, $bytes) === false) {
            themeZipRemoveDir($temp);
            $zip->close();

            return $fail('Не удалось распаковать файл: ' . $entry['relative']);
        }
    }
    $zip->close();

    if (!is_file($temp . DIRECTORY_SEPARATOR . 'layout.php') || !is_file($temp . DIRECTORY_SEPARATOR . 'theme.json')) {
        themeZipRemoveDir($temp);

        return $fail('В архиве нет обязательных файлов темы.');
    }

    if (!rename($temp, $target)) {
        themeZipRemoveDir($temp);

        return $fail('Не удалось установить тему — каталог уже занят или недоступен.');
    }

    logInfo('theme.zip_installed', ['slug' => $slug, 'bytes' => $size]);

    return ['ok' => true, 'error' => '', 'slug' => $slug, 'notice' => 'theme_installed'];
}
