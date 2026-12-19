<?php

declare(strict_types=1);

namespace Cms\Tests\http;

use Cms\Tests\TestDb;
use CURLFile;
use PHPUnit\Framework\TestCase;

/**
 * Экран «Настройки» /admin/settings: гость уходит на вход или получает 403, редактор видит поля
 * шапки и подвала и сохраняет их одной формой. Тексты и копирайт после сохранения печатаются
 * темой на каждой странице; ключ уведомления — settings_saved.
 */
final class SettingsAdminTest extends TestCase
{
    private const EDITOR_EMAIL = 'redaktor@school.dev';
    private const EDITOR_PASSWORD = 'верный-пароль';

    public static function setUpBeforeClass(): void
    {
        TestDb::reset();
        TestDb::clearTable('user');
        TestDb::seedUser(self::EDITOR_EMAIL, self::EDITOR_PASSWORD, 'editor');

        Kernel::start();
    }

    public static function tearDownAfterClass(): void
    {
        Kernel::stop();
    }

    protected function setUp(): void
    {
        Kernel::freshCookies();
    }

    private function login(): void
    {
        $page = Kernel::get('/login');

        Kernel::post('/login', [
            '_token' => Kernel::tokenFrom($page['body']),
            'email' => self::EDITOR_EMAIL,
            'password' => self::EDITOR_PASSWORD,
        ]);
    }

    public function testАдминкаБезСайтовойОбвязкиИСПрофилемСправаВверху(): void
    {
        $this->login();
        $screen = Kernel::get('/admin/settings');

        self::assertSame(200, $screen['status']);
        self::assertStringContainsString('class="flex w-full flex-col gap-6 px-2 py-6 sm:px-3 lg:flex-row"', $screen['body']);
        self::assertStringContainsString('<main id="main" class="w-full">', $screen['body']);
        self::assertStringNotContainsString('max-w-[92rem]', $screen['body']);
        self::assertStringContainsString('aria-label="Разделы админки"', $screen['body']);
        self::assertStringContainsString('action="/logout"', $screen['body']);
        self::assertStringContainsString('Выйти из админки', $screen['body']);
        self::assertStringContainsString('aria-label="Открыть сайт в новом окне"', $screen['body']);
        self::assertStringContainsString('target="_blank" rel="noopener noreferrer"', $screen['body']);
        self::assertMatchesRegularExpression(
            '~<header[^>]*>\s*<h1[^>]*>.*?</h1>.*?action="/logout".*?</header>~s',
            $screen['body'],
            'профиль с кнопками стоит справа в шапке страницы'
        );
        self::assertStringContainsString(
            'flex flex-nowrap items-center gap-2',
            $screen['body'],
            'кнопки «Сайт» и «Выйти из админки» стоят в одной строке'
        );
        self::assertStringNotContainsString('<footer', $screen['body']);
        self::assertStringNotContainsString('class="cat-idle"', $screen['body']);
    }

    public function testГостюЭкранНастроекНедоступен(): void
    {
        $page = Kernel::get('/admin/settings', ['follow' => false]);

        self::assertSame(302, $page['status'], 'анонима ядро ведёт на вход');
        self::assertStringContainsString('/login?next=%2Fadmin%2Fsettings', $page['headers']['location']);

        $denied = Kernel::post('/admin/settings', [
            'header_text' => 'Взлом',
            'footer_text' => 'Взлом',
        ]);

        self::assertSame(403, $denied['status']);
        self::assertStringContainsString('Раздел открыт только редактору и администратору.', $denied['body']);
    }

    public function testЭкранОткрытРедакторуИПоказываетПоляШапкиИПодвала(): void
    {
        $this->login();

        $screen = Kernel::get('/admin/settings');

        self::assertSame(200, $screen['status']);
        self::assertStringContainsString('<title>Настройки — админка</title>', $screen['body']);
        self::assertStringContainsString('Шапка сайта', $screen['body']);
        self::assertStringContainsString('Подвал сайта', $screen['body']);
        self::assertStringContainsString('name="header_logo"', $screen['body'], 'поле пути логотипа шапки');
        self::assertStringContainsString('name="header_logo_file"', $screen['body'], 'выбор файла логотипа шапки');
        self::assertStringContainsString('name="header_text"', $screen['body'], 'текст шапки');
        self::assertStringContainsString('name="footer_logo"', $screen['body'], 'поле пути логотипа подвала');
        self::assertStringContainsString('name="footer_logo_file"', $screen['body'], 'выбор файла логотипа подвала');
        self::assertStringContainsString('name="footer_text"', $screen['body'], 'текст подвала');
        self::assertStringContainsString('name="footer_copyright"', $screen['body'], 'копирайт подвала');
        self::assertStringContainsString('Значок сайта', $screen['body'], 'секция фавикона');
        self::assertStringContainsString('name="favicon"', $screen['body'], 'путь фавикона');
        self::assertStringContainsString('name="favicon_file"', $screen['body'], 'выбор файла фавикона');
        self::assertStringContainsString('name="site_noindex"', $screen['body'], 'чекбокс запрета индексирования');
        self::assertStringContainsString('Не индексировать сайт', $screen['body']);
        self::assertStringContainsString('class="flex items-start gap-3"', $screen['body'], 'превью слева, поле справа');
        self::assertGreaterThan(
            (int) strpos($screen['body'], 'data-admin-image-preview'),
            (int) strpos($screen['body'], 'name="header_logo"'),
            'поле пути стоит справа от картинки'
        );
        self::assertStringContainsString('noindex, nofollow', $screen['body'], 'приватный экран поисковой машине закрыт');
        self::assertStringContainsString('href="/admin/menu"', $screen['body'], 'вкладка меню в каркасе админки');
        self::assertStringContainsString('aria-label="Вкладки настроек"', $screen['body']);
        self::assertStringContainsString('href="/admin"', $screen['body'], 'сводка стала вкладкой настроек');
        self::assertStringContainsString('href="/admin/security"', $screen['body'], 'безопасность стала вкладкой настроек');
        self::assertStringNotContainsString('<a class="flex min-h-[44px] items-center rounded-lg px-3 py-2 text-sm font-medium text-ink/70 hover:bg-ink/5" href="/admin">Сводка</a>', $screen['body'], 'пункт убран из списка разделов');

        // У обоих полей загрузки есть подпись-кнопка с иконкой папки: нативное поле человек
        // находит по браузерной строке «Выберите файл», а иконку ищет глазами. Страж
        // FilePickerIconTest читает исходник шаблона, поэтому здесь проверяется уже напечатанный
        // экран — ровно то, что видит администратор.
        foreach (['header_logo', 'footer_logo', 'favicon'] as $logoKey) {
            self::assertMatchesRegularExpression(
                '~<label\b[^>]*\bfor="file-' . $logoKey . '-' . $logoKey . '_file"[^>]*>\s*<span[^>]*>\s*<svg\b~u',
                $screen['body'],
                'у поля «' . $logoKey . '» нет иконки папки внутри строки пути'
            );
        }
    }

    public function testСохранениеПишетТекстыИВозвращаетПлашку(): void
    {
        $this->login();
        $token = Kernel::tokenFrom(Kernel::get('/admin/settings')['body']);

        $saved = Kernel::post('/admin/settings', [
            '_token' => $token,
            'header_logo' => '',
            'header_text' => 'Школа у реки',
            'footer_logo' => '',
            'footer_text' => 'Подпись подвала из настроек.',
            'footer_copyright' => 'Сделано командой школы.',
        ]);

        self::assertSame(302, $saved['status']);
        self::assertSame('/admin/settings?notice=settings_saved', $saved['headers']['location']);

        $screen = Kernel::get($saved['headers']['location']);

        self::assertStringContainsString('Настройки шапки и подвала сохранены.', $screen['body'], 'плашка успеха');
        self::assertStringContainsString('value="Школа у реки"', $screen['body'], 'текст шапки вернулся в форму');
        self::assertStringContainsString('Подпись подвала из настроек.', $screen['body'], 'текст подвала вернулся в форму');
        self::assertStringContainsString('value="Сделано командой школы."', $screen['body'], 'копирайт вернулся в форму');

        $home = Kernel::get('/');

        self::assertStringContainsString('Школа у реки', $home['body'], 'текст шапки печатается темой');
        self::assertStringContainsString('Подпись подвала из настроек.', $home['body'], 'текст подвала печатается темой');
        self::assertStringContainsString('Сделано командой школы.', $home['body'], 'копирайт печатается темой');
    }

    public function testЛоготипШапкиМожноЗагрузитьСКомпьютера(): void
    {
        $source = dirname(__DIR__, 2) . '/public/assets/img/brand/og-default.png';

        self::assertFileExists($source);

        $this->login();
        $token = Kernel::tokenFrom(Kernel::get('/admin/settings')['body']);

        try {
            $saved = Kernel::post('/admin/settings', [
                '_token' => $token,
                'header_logo' => '',
                'header_text' => 'Школа у реки',
                'footer_logo' => '',
                'footer_text' => 'Подпись подвала из настроек.',
                'footer_copyright' => 'Сделано командой школы.',
                'header_logo_file' => new CURLFile($source, 'image/png', 'shapka.png'),
            ]);

            self::assertSame(302, $saved['status']);
            self::assertSame('/admin/settings?notice=settings_saved', $saved['headers']['location']);

            $logo = getOption('header_logo');
            self::assertMatchesRegularExpression(
                '#^/uploads/images/[0-9a-hjkmnp-tv-z]{26}\.png$#',
                $logo,
                'сервер сам назвал файл логотипа'
            );
            self::assertFileExists(dirname(__DIR__, 2) . '/public' . $logo, 'логотип лёг в каталог загрузок');

            $screen = Kernel::get($saved['headers']['location']);
            self::assertStringContainsString('Настройки шапки и подвала сохранены.', $screen['body'], 'плашка успеха');
            self::assertStringContainsString('value="' . $logo . '"', $screen['body'], 'путь логотипа вернулся в форму');

            $home = Kernel::get('/');
            self::assertStringContainsString('src="' . $logo . '"', $home['body'], 'логотип печатается темой');
        } finally {
            $logo = getOption('header_logo');

            if ($logo !== '') {
                pageImageDelete($logo);
            }

            deleteOption('header_logo');
        }
    }

    public function testСвойФавиконЗагружаетсяИПечатаетсяВБраузернойВкладке(): void
    {
        $source = dirname(__DIR__, 2) . '/public/assets/img/brand/og-default.png';
        self::assertFileExists($source);

        $this->login();
        $before = Kernel::get('/');
        self::assertStringContainsString(
            'rel="icon" href="' . SITE_FAVICON_DEFAULT . '"',
            $before['body'],
            'пока свой фавикон не задан, печатается встроенный'
        );

        $token = Kernel::tokenFrom(Kernel::get('/admin/settings')['body']);
        try {
            $saved = Kernel::post('/admin/settings', [
                '_token' => $token,
                'favicon' => '',
                'favicon_file' => new CURLFile($source, 'image/png', 'favicon.png'),
            ]);
            self::assertSame(302, $saved['status']);
            self::assertStringContainsString('notice=settings_saved', $saved['headers']['location']);

            $favicon = getOption('favicon');
            self::assertMatchesRegularExpression(
                '#^/uploads/images/[0-9a-hjkmnp-tv-z]{26}\.png$#',
                $favicon,
                'сервер сам назвал файл фавикона'
            );
            self::assertFileExists(dirname(__DIR__, 2) . '/public' . $favicon);

            $home = Kernel::get('/');
            self::assertStringContainsString('rel="icon" href="' . $favicon . '"', $home['body'], 'свой фавикон печатается темой');

            $screen = Kernel::get('/admin/settings');
            self::assertStringContainsString('value="' . $favicon . '"', $screen['body'], 'путь вернулся в форму');
        } finally {
            $favicon = getOption('favicon');

            if ($favicon !== '') {
                pageImageDelete($favicon);
            }
            deleteOption('favicon');
        }
    }

    public function testПустойКопирайтУбираетСтрокуИзПодвала(): void
    {
        $this->login();
        $token = Kernel::tokenFrom(Kernel::get('/admin/settings')['body']);

        $saved = Kernel::post('/admin/settings', [
            '_token' => $token,
            'header_logo' => '',
            'header_text' => 'Школа у реки',
            'footer_logo' => '',
            'footer_text' => 'Подпись подвала из настроек.',
            'footer_copyright' => '',
        ]);

        self::assertSame(302, $saved['status']);

        $home = Kernel::get('/');

        self::assertStringNotContainsString('Сделано с котом и заботой о языке.', $home['body'], 'пустой копирайт не печатается');
    }
}
