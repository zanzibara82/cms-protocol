# Выкатка на боевой сервер novacms.ru — памятка

Рабочая памятка для выкладки этого репозитория на прод. Общие требования к выкладке —
`docs/deploy-checklist.md`, здесь — конкретные данные стенда и порядок действий, проверенный на
выкладках 15–19 декабря 2026 года.

## Доступ и расположение

| Что | Значение |
|---|---|
| SSH | `obogreygma@77.222.40.45` |
| Каталог проекта | `/home/o/obogreygma/public_html` |
| Документ-корень | `/home/o/obogreygma/public_html` (раскладка **root**: корневой `.htaccess` переписывает запросы в `public/`) |
| Сайт | `https://novacms.ru` |
| PHP CLI | `/usr/bin/php8.3` (команда `php` по умолчанию на сервере — **5.2**, она не подходит для ядра!) |
| Резервные копии | `/home/o/obogreygma/backup/` (вне документ-корня) |

Ключ для SSH с рабочей машины: `C:\Users\obogr\.ssh\id_ed25519` (публичная часть уже в
`~/.ssh/authorized_keys` пользователя `obogreygma`).

На Windows нет `rsync`, зато есть WSL Ubuntu. Для выкладки удобно скопировать ключ в WSL и
работать оттуда:

```bash
mkdir -p ~/.ssh && chmod 700 ~/.ssh
cp /mnt/c/Users/obogr/.ssh/id_ed25519 ~/.ssh/id_ed25519 && chmod 600 ~/.ssh/id_ed25519
cp /mnt/c/Users/obogr/.ssh/known_hosts ~/.ssh/known_hosts 2>/dev/null || true
```

Если WSL недоступен, файлы можно передавать через `scp`/`tar` из PowerShell (так делали
раньше: `tar -czf` → `scp` → распаковка на сервере → `sha256sum -c`). Прежние обёртки лежали в
`C:\Users\obogr\AppData\Local\Temp\opencode\deploy3-wrapper.sh`, `deploy-seo-core-wrapper.sh`,
`backup3.sh` — это только примеры, новый порядок ниже надёжнее.

## 1. Резервные копии перед выкладкой

Сначала — копия файлов и базы (при любых работах с прод-БД):

```bash
ssh -i ~/.ssh/id_ed25519 obogreygma@77.222.40.45 '
  set -e
  cd /home/o/obogreygma/public_html
  ts=$(date -u +%Y%m%d-%H%M%S)
  tar -czf /home/o/obogreygma/backup/pre-deploy-files-$ts.tar.gz .
  cp -p public/.htaccess /home/o/obogreygma/backup/public-htaccess-$ts.txt
  cp -p .htaccess /home/o/obogreygma/backup/root-htaccess-$ts.txt
'
```

База: `scripts/backup.sh` берёт параметры из `config.php`, но вызывает `php` из `PATH`, а там
PHP 5.2. Поэтому даём ему `php8.3` через временный каталог:

```bash
ssh -i ~/.ssh/id_ed25519 obogreygma@77.222.40.45 '
  set -e
  cd /home/o/obogreygma/public_html
  mkdir -p /tmp/php83 && ln -sf /usr/bin/php8.3 /tmp/php83/php
  PATH=/tmp/php83:$PATH bash scripts/backup.sh /home/o/obogreygma/backup
  ls -lh /home/o/obogreygma/backup | tail
'
```

Скрипт проверяет строку `-- Dump completed` и число таблиц. Копия должна появиться в
`backup/cms-*.sql` с правами 600.

## 2. Подготовка чистой сборки и защита серверных файлов

Не выкладываем рабочее дерево как есть: в нём могут лежать `config.php`, временные профили
Chrome, `node_modules`, неотслеживаемые файлы. Делаем архив коммита и распаковываем в WSL:

```bash
# в Windows, из корня репозитория
git archive --format=tar HEAD -o "$env:TEMP\opencode\deploy-src.tar"

# в WSL
rm -rf /tmp/cms-deploy-src && mkdir -p /tmp/cms-deploy-src
tar -xf /mnt/c/Users/obogr/AppData/Local/Temp/opencode/deploy-src.tar -C /tmp/cms-deploy-src
```

**Важно:** на проде `public/.htaccess` отличается от репозитория — там есть серверная правка
для TLS за прокси (`SetEnvIf X-Forwarded-Proto ^https$ HTTPS=on` и `RewriteRule (.*) … [R=302]`).
Не перезаписывайте её версией из репозитория (будет зацикливание редиректа на `/public/`).
Перед синхронизацией подменяем файл в распакованной сборке прод-версией:

```bash
# скачать актуальный прод-файл (или взять последний public-htaccess-*.txt из backup)
scp -i ~/.ssh/id_ed25519 obogreygma@77.222.40.45:/home/o/obogreygma/public_html/public/.htaccess \
  /tmp/cms-deploy-src/public/.htaccess
```

## 3. Синхронизация файлов

Скрипт `scripts/deploy.sh` рассчитан на Linux-путь и `rsync`; запускаем его из WSL, указав
сервер и режим `root`:

```bash
cd /tmp/cms-deploy-src
export CMS_DEPLOY_USER=obogreygma
export CMS_DEPLOY_HOST=77.222.40.45
export CMS_DEPLOY_PATH=/home/o/obogreygma/public_html
export CMS_DEPLOY_MODE=root
export CMS_DEPLOY_URL=https://novacms.ru

bash scripts/deploy.sh --dry-run   # сначала посмотреть, что изменится
bash scripts/deploy.sh             # выкладка + автоматическая проверка раскладки
```

`deploy.sh` не трогает `config.php`, `public/install.lock`, `public/uploads/*`, `core/storage/*`,
`backup/`, `dump/`, `.env*`, ключи и dev-каталоги. `--delete` уберёт с прода только лишние
файлы, которых нет в коммите (например, старые `config.php.pre-*` в корне); перед запуском
убедитесь, что архив коммита содержит нужные `themes/landing`, `public/assets/cms` и т. д.

После синхронизации на всякий случай сверяем, что прод-`.htaccess` на месте и ключевые файлы
совпали по sha256 с локальными (пример для одного файла):

```bash
sha256sum core/template-library.php | awk '{print $1}'
ssh -i ~/.ssh/id_ed25519 obogreygma@77.222.40.45 \
  'sha256sum /home/o/obogreygma/public_html/core/template-library.php'
```

Если `.htaccess` всё же перезаписался — вернуть его из `backup/public-htaccess-*.txt`.

## 4. Обновление контента и настроек на проде

Скрипты наполнения в прод не выкладываются (`deploy.sh` берёт из `scripts/` только
`backup.sh`), поэтому на время копируем нужные скрипты в `public_html/scripts/` (все они
проверяют `PHP_SAPI === 'cli'` и по HTTP отдают 404) и запускаем `/usr/bin/php8.3`, затем
удаляем. Однострочные PHP-обёртки для прод-БД можно класть в `/tmp` и запускать из каталога
`public_html` (или с абсолютным `require '/home/o/obogreygma/public_html/core/bootstrap.php'`).

Порядок для текущего набора страниц:

```bash
KEY="$HOME/.ssh/id_ed25519"
HOST=obogreygma@77.222.40.45
WEB=/home/o/obogreygma/public_html

# при необходимости — включить тему «Лендинг» и проверить миграции
scp -i "$KEY" /path/apply-content.php "$HOST:/tmp/apply-content.php"
ssh -i "$KEY" "$HOST" "cd $WEB && /usr/bin/php8.3 /tmp/apply-content.php; rm -f /tmp/apply-content.php"

# скрипты наполнения
scp -i "$KEY" scripts/seed-landing-cms.php scripts/seed-demo-content.php \
  scripts/check-all-blocks.php "$HOST:$WEB/scripts/"
ssh -i "$KEY" "$HOST" "cd $WEB && \
  /usr/bin/php8.3 scripts/seed-landing-cms.php --write && \
  /usr/bin/php8.3 scripts/seed-demo-content.php --write --reset --target=all && \
  /usr/bin/php8.3 scripts/check-all-blocks.php --write && \
  rm -f scripts/seed-landing-cms.php scripts/seed-demo-content.php scripts/check-all-blocks.php"
```

Что получается на проде:

- `seed-landing-cms.php --write` — главная `/` (14 блоков: современный первый экран, возможности,
  визуальный редактор, медиатека, приложения, галерея свежих экранов, шаги, таблица, FAQ и CTA;
  макет `home_layout=landing` без шапки и подвала, SEO главной с `canonical=/`, кнопка «Открыть
  демо-школу» ведёт на `/school-example`). Скриншоты для неё лежат в `public/assets/cms/` и
  должны быть выложены вместе с кодом; прежние секции главной уходят в корзину;
- `seed-demo-content.php --write --reset --target=all` — страница-пример школ `/school-example`
  (23 секции; создаётся, если её ещё нет) и демо-страница `/vitrina-blokov` (33 блока).
  `--reset` чистит только секции этих страниц, поэтому сначала обязательно бэкап базы;
- `check-all-blocks.php --write` — `/test-vse-bloki` (35 видов блоков) и служебный глобальный
  блок; нужна, чтобы ссылка «Все виды блоков» с главной не вела в 404;
- `/test-school-home` создаётся отдельной обёрткой `createPage()` + `templateLibraryApply()`
  из `core/template-library.php` (шаблон `school-home`, 22 блока). Полный
  `scripts/seed-template-pages.php --write` создаёт сразу все `test-*` шаблоны — на проде
  запускайте его, только если действительно нужны все тестовые страницы. Старую страницу
  `/test-novacms` после переноса контента на главную удалите (или настройте редирект на `/`).

Если активируется тема: `themeActivate('landing')` пишет опцию `active_theme=landing`; после
этого публичные страницы и главная `/` получают оформление темы «Лендинг». Значения
`design_color_*` на проде не заданы — берутся контрастные значения по умолчанию из
`core/design-system.php`.

## 5. Проверка прода после выкладки

```bash
for p in / /school-example /test-school-home /test-vse-bloki /admin /login /assets/app.css; do
  printf '%s  ' "$(curl -sS -o /dev/null -w '%{http_code}' --max-time 20 https://novacms.ru$p)"
  echo "$p"
done
curl -sSI http://novacms.ru/ | grep -iE '^HTTP/|^location:'
curl -sS https://novacms.ru/ | grep -oE '<title>[^<]*</title>'
```

Ожидаемо: публичные страницы отдают 200, `/admin` — 302 на `/login`, `http://` — 302 на
`https://`, `/assets/app.css` — 200, а `/core/bootstrap.php`, `/config.php`,
`/themes/landing/layout.php`, `/bin/cron.php` — не 200. Плюс проверить `tail
core/storage/errors.log` на сервере и что `config.php` / `public/install.lock` не изменились.

После проверки удалить временные скрипты из `public_html/scripts/` и `/tmp` на сервере;
резервные копии в `/home/o/obogreygma/backup/` оставить.

## Что уже случалось и что помнить

- Прод-раскладка — **root**, несмотря на слово `public` в ответе: документ-корень
  `public_html`, а точка входа лежит в `public_html/public/index.php`.
- `php` на сервере — 5.2 (ionCube), ядро и скрипты запускать только `/usr/bin/php8.3`.
- `scripts/backup.sh` вызывает `php` из `PATH` — нужен временный симлинк на `php8.3`.
- `public/.htaccess` на проде правили под TLS-прокси; репозиторная версия его не содержит.
- Ошибка `syntax error, unexpected '['` при запуске PHP-скрипта на сервере означала запуск
  через PHP 5.2, а не ошибку в коде.
- Ошибка `strict_types declaration must be the very first statement` у временного PHP-скрипта —
  это BOM в начале файла (PowerShell 5 `Set-Content -Encoding UTF8` его добавляет). Временные
  PHP-обёртки сохраняйте без BOM (UTF-8 без BOM).
- Временные обёртки прошлых выкладок (`deploy3`, `deploy-seo`, `backup3`, `https-fix2`,
  `seo-fill` и т. п.) лежат в `C:\Users\obogr\AppData\Local\Temp\opencode\` — там же примеры
  точечного `tar`+`sha256sum -c` и SQL-правок через `mysql` с разбором `config.php`.
