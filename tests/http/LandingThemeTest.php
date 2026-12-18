<?php

declare(strict_types=1);

namespace Cms\Tests\http;

use Cms\Tests\TestDb;
use PHPUnit\Framework\TestCase;

/**
 * Тема «Лендинг»: полноширинный каркас, собственные первый экран, баннер и видео.
 * Проверяется настоящим запросом: тема активна в настройках, страница с макетом landing
 * получает layout-landing.php, main не ограничивает ширину, а hero/banner/video печатают
 * бесшовную разметку и отсекают чужие видеофайлы.
 */
final class LandingThemeTest extends TestCase
{
    public static function setUpBeforeClass(): void
    {
        TestDb::reset();

        Kernel::start();
    }

    public static function tearDownAfterClass(): void
    {
        Kernel::stop();
    }

    protected function setUp(): void
    {
        Kernel::freshCookies();

        foreach (['trash', 'page_old_slug', 'page_section', 'page'] as $table) {
            TestDb::clearTable($table);
        }

        setOption('active_theme', 'landing');
    }

    protected function tearDown(): void
    {
        deleteOption('active_theme');
    }

    public function testТемаЛендингЗарегистрированаИАктивируется(): void
    {
        deleteOption('active_theme');

        $activated = themeActivate('landing');
        self::assertTrue($activated['ok'], $activated['error']);
        self::assertSame('landing', getOption('active_theme'));

        $found = null;
        foreach (themeRegistryRead(themesRoot())['themes'] as $theme) {
            if ((string) $theme['slug'] === 'landing') {
                $found = $theme;
            }
        }

        self::assertNotNull($found, 'Тема landing обязана быть в реестре');
        self::assertSame(['landing', 'blank'], $found['layouts']);
        self::assertContains('custom-layouts', $found['supports']);
        self::assertSame('preview.jpg', $found['preview']);
        self::assertStringStartsWith('data:image/jpeg;base64,', themePreviewSrc($found));
    }

    public function testЛендингПечатаетсяБезОбвязкиИВоВсюШирину(): void
    {
        $page = $this->page('landing', 'tema-lending');
        $this->section((string) $page['id'], 'hero', [
            'anchor' => 'pervyy-ekran',
            'badge' => 'Новая подписка',
            'title' => 'Автомобиль по подписке',
            'lead_text' => "Оплачивайте помесячно.\n\nБез залога.",
            'note' => 'Условия акции',
            'image' => '/assets/demo/themashina/iphone-hero-04.png',
            'image_alt' => 'Приложение',
            'buttons' => [
                ['label' => 'Скачать', 'href' => '#skachat', 'blank' => '1'],
                ['label' => 'Выбрать', 'href' => '#vybor', 'blank' => ''],
            ],
        ]);

        $response = Kernel::get('/tema-lending');
        self::assertSame(200, $response['status']);
        $body = $response['body'];

        self::assertStringContainsString('data-theme-layout="landing"', $body);
        self::assertStringNotContainsString('<header', $body, 'Лендинг обязан быть без шапки');
        self::assertStringNotContainsString('<footer', $body, 'Лендинг обязан быть без подвала');
        self::assertStringNotContainsString('aria-label="Хлебные крошки"', $body, 'На лендинге крошек нет');

        $main = $this->tag($body, '<main');
        self::assertStringContainsString('class="w-full"', $main);
        self::assertStringNotContainsString('max-w-', $main, 'main не ограничивает ширину');
        self::assertStringNotContainsString('px-', $main, 'main не добавляет боковых полей');
        self::assertStringNotContainsString('py-', $main);

        $hero = $this->sectionHtml($body, 'pervyy-ekran');
        self::assertStringContainsString('min-h-screen', $hero);
        self::assertStringContainsString('src="/assets/demo/themashina/iphone-hero-04.png"', $hero);
        self::assertStringContainsString('absolute inset-0 size-full object-cover', $hero);
        self::assertStringContainsString('bg-linear-to-r', $hero);
        self::assertStringContainsString('from-ink/90', $hero);
        self::assertStringContainsString('text-cream', $hero);
        self::assertStringContainsString('<h1', $hero);
        self::assertStringContainsString('inline-flex min-h-[44px] items-center', $hero);
    }

    public function testБаннерИВидеоПечатаютсяБезПолейИСветлымТекстом(): void
    {
        $page = $this->page('landing', 'tema-bloki');
        $this->section((string) $page['id'], 'banner', [
            'anchor' => 'banner',
            'badge' => 'Акция',
            'title' => 'Первый платёж со скидкой',
            'lead_text' => 'Промокод действует до конца месяца.',
            'image' => '/assets/demo/themashina/speed.png',
            'image_alt' => 'Скорость',
            'items' => [
                ['note' => 'До', 'text' => '5000 рублей'],
                ['note' => 'После', 'text' => '0 рублей'],
            ],
            'buttons' => [['label' => 'Оформить', 'href' => '#oformit', 'blank' => '']],
            'note' => 'Подробности на сайте',
        ]);
        $this->section((string) $page['id'], 'video', [
            'anchor' => 'rolik',
            'title' => 'Как это работает',
            'items' => [
                ['video' => '/assets/demo/demo-lesson.mp4?v=2', 'image' => '/uploads/images/poster.jpg', 'title' => 'Ролик', 'text' => 'Минута о подписке'],
                ['video' => 'https://evil.example/video.mp4', 'image' => '/uploads/images/no.jpg', 'title' => 'Чужой', 'text' => 'Не должен попасть'],
                ['video' => '/files/document.pdf', 'image' => '', 'title' => 'Не видео', 'text' => 'Тоже нет'],
            ],
        ]);

        $response = Kernel::get('/tema-bloki');
        self::assertSame(200, $response['status']);
        $body = $response['body'];

        $banner = $this->sectionHtml($body, 'banner');
        self::assertStringContainsString('src="/assets/demo/themashina/speed.png"', $banner);
        self::assertStringContainsString('absolute inset-0 size-full object-cover', $banner);
        self::assertStringContainsString('from-ink/95', $banner, 'Тёмный градиент баннера');
        self::assertStringNotContainsString('from-paper', $banner, 'Светлая подложка ядра не осталась');
        self::assertStringContainsString('text-cream', $banner, 'Светлый текст баннера');
        self::assertStringContainsString('bg-cream', $banner, 'Карточки «до/после» на светлых плашках');
        self::assertStringContainsString('До', $banner);
        self::assertStringContainsString('После', $banner);
        self::assertStringContainsString('min-h-[44px]', $banner);

        $video = $this->sectionHtml($body, 'rolik');
        self::assertStringContainsString('src="/assets/demo/demo-lesson.mp4?v=2"', $video);
        self::assertStringContainsString('poster="/uploads/images/poster.jpg"', $video);
        self::assertStringNotContainsString('evil.example', $video, 'Чужой адрес видео не печатается');
        self::assertStringNotContainsString('/files/document.pdf', $video, 'Не-видео файл не печатается');

        $player = $this->tag($video, '<video');
        self::assertStringContainsString('w-full', $player, 'Плеер во всю ширину');
        self::assertStringNotContainsString('rounded', $player, 'У полноширинного плеера нет скруглений');
        self::assertStringNotContainsString('px-', $player, 'Плеер без боковых полей');
        self::assertStringNotContainsString('mx-auto', $player);
    }

    public function testГлавнаяИСтандартнаяСтраницаОстаютсяПолноширинными(): void
    {
        $this->section(PAGES_HOME_ID, 'hero', [
            'anchor' => 'glavnaya-hero',
            'title' => 'Главная секциями',
            'image' => '/assets/demo/themashina/best-1.png',
            'image_alt' => 'Автомобиль',
        ]);

        $home = Kernel::get('/');
        self::assertSame(200, $home['status']);
        self::assertStringContainsString('<header', $home['body'], 'Главная без макета оставляет стандартную шапку');
        self::assertStringContainsString('<footer', $home['body'], 'Главная без макета оставляет стандартный подвал');
        self::assertStringContainsString('glavnaya-hero', $home['body']);
        self::assertMatchesRegularExpression('~<main id="main" class="w-full">~', $home['body']);
        self::assertStringNotContainsString('data-theme-layout="landing"', $home['body']);

        $page = $this->page('default', 'tema-obychnaya');
        $this->section((string) $page['id'], 'prose', [
            'anchor' => 'tekst',
            'title' => 'Обычная страница',
            'lead_text' => 'Текст страницы.',
        ]);

        $ordinary = Kernel::get('/tema-obychnaya');
        self::assertSame(200, $ordinary['status']);
        self::assertStringContainsString('<header', $ordinary['body']);
        self::assertStringContainsString('<footer', $ordinary['body']);
        self::assertStringContainsString('aria-label="Хлебные крошки"', $ordinary['body']);
        self::assertStringNotContainsString('data-theme-layout="landing"', $ordinary['body']);
        self::assertMatchesRegularExpression('~<main id="main" class="w-full">~', $ordinary['body']);
    }

    public function testСтраницыПриложенийВТемеЛендингаПолучаютКонтейнер(): void
    {
        $login = Kernel::get('/login');

        self::assertSame(200, $login['status']);
        self::assertMatchesRegularExpression(
            '~<main id="main" class="w-full">\s*<div class="mx-auto w-full max-w-5xl px-4 py-8 sm:px-6">~',
            $login['body'],
            'шаблоны без собственного контейнера получают ограничитель ширины внутри main'
        );
        self::assertStringContainsString('Вход для редактора', $login['body']);
    }

    public function testШиринаСекцийВТемеЛендинга(): void
    {
        $page = $this->page('landing', 'tema-shirina');
        $this->section((string) $page['id'], 'band', [
            'anchor' => 'polnaya',
            'title' => 'Полная ширина',
            'width' => 'full',
        ]);
        $this->section((string) $page['id'], 'band', [
            'anchor' => 'svoya',
            'title' => 'Своя ширина',
            'width' => 'custom',
            'width_custom' => '900',
        ]);

        $response = Kernel::get('/tema-shirina');
        self::assertSame(200, $response['status']);

        $full = $this->sectionHtml($response['body'], 'polnaya');
        self::assertStringContainsString('w-full px-4 sm:px-6 lg:px-10', $full, 'Полная ширина — край экрана и читаемые поля');
        self::assertStringNotContainsString('max-w-', $full);

        $custom = $this->sectionHtml($response['body'], 'svoya');
        self::assertStringContainsString('max-width: 900px', $custom);
        self::assertStringContainsString('mx-auto', $custom);
    }

    public function testПерекрытыеСекцииТемыЛендингаДержатЕдиныйРитм(): void
    {
        $page = $this->page('landing', 'tema-perekrytiya');
        $pageId = (string) $page['id'];
        $full = ['width' => 'full'];

        $this->section($pageId, 'hero', $full + [
            'anchor' => 'verh',
            'title' => 'Первый экран',
            'note' => 'Подпись первого экрана',
        ]);
        $this->section($pageId, 'page_nav', $full + ['anchor' => 'menu']);
        $this->section($pageId, 'band', $full + [
            'anchor' => 'polosa',
            'badge' => 'О системе',
            'title' => 'Полоса',
            'note' => 'Короткий факт',
        ]);
        $this->section($pageId, 'cards', $full + [
            'anchor' => 'kartochki',
            'title' => 'Карточки',
            'items' => [
                ['title' => 'Первая', 'text' => 'Текст первой', 'note' => 'Шаг'],
                ['title' => 'Вторая', 'text' => 'Текст второй', 'note' => 'Шаг'],
            ],
        ]);
        $this->section($pageId, 'split', $full + [
            'anchor' => 'tekst-kartinka',
            'title' => 'Текст и картинка',
            'image' => '/assets/cms/admin.png',
            'image_alt' => 'Админка',
            'items' => [['title' => 'Пункт', 'text' => 'Пояснение']],
            'buttons' => [['label' => 'Кнопка', 'href' => '#dal-she', 'blank' => '']],
        ]);
        $this->section($pageId, 'gallery', $full + [
            'anchor' => 'galereya',
            'title' => 'Галерея',
            'items' => [
                ['image' => '/assets/cms/admin.png', 'title' => 'Кадр 1'],
                ['image' => '/assets/cms/admin-news.png', 'title' => 'Кадр 2'],
                ['image' => '/assets/cms/admin-commerce.png', 'title' => 'Кадр 3'],
                ['image' => '/assets/cms/admin-classifieds.png', 'title' => 'Кадр 4'],
            ],
        ]);
        $this->section($pageId, 'steps', $full + [
            'anchor' => 'shagi',
            'title' => 'Шаги',
            'items' => [
                ['title' => 'Шаг 1', 'text' => 'Первый'],
                ['title' => 'Шаг 2', 'text' => 'Второй'],
                ['title' => 'Шаг 3', 'text' => 'Третий'],
                ['title' => 'Шаг 4', 'text' => 'Четвёртый'],
            ],
        ]);
        $this->section($pageId, 'table', $full + [
            'anchor' => 'tablica',
            'title' => 'Ведомость',
            'items' => [['title' => 'Строка', 'text' => 'Значение', 'note' => 'Примечание']],
        ]);
        $this->section($pageId, 'faq', $full + [
            'anchor' => 'voprosy',
            'title' => 'Вопросы',
            'items' => [['title' => 'Вопрос?', 'text' => 'Ответ.']],
        ]);
        $this->section($pageId, 'cta', $full + [
            'anchor' => 'dal-she',
            'title' => 'Дальше',
            'buttons' => [
                ['label' => 'Первая', 'href' => '/', 'blank' => ''],
                ['label' => 'Вторая', 'href' => '/login', 'blank' => ''],
            ],
        ]);

        $response = Kernel::get('/tema-perekrytiya');
        self::assertSame(200, $response['status']);
        $body = $response['body'];

        $nav = $this->sectionHtml($body, 'menu');
        self::assertStringContainsString('sticky top-0', $nav);
        self::assertStringContainsString('href="#polosa"', $nav);
        self::assertStringContainsString('О системе', $nav, 'В меню идёт короткая подпись из badge');
        self::assertStringContainsString('min-h-[44px]', $nav);

        $band = $this->sectionHtml($body, 'polosa');
        self::assertStringContainsString('w-full px-4 sm:px-6 lg:px-10', $band);
        self::assertStringContainsString('bg-cream', $band);
        self::assertStringContainsString('Короткий факт', $band);

        $cards = $this->sectionHtml($body, 'kartochki');
        self::assertStringContainsString('sm:grid-cols-2 lg:grid-cols-3', $cards);
        self::assertStringContainsString('bg-cream', $cards);

        $split = $this->sectionHtml($body, 'tekst-kartinka');
        self::assertStringContainsString('lg:grid-cols-2', $split);
        self::assertStringContainsString('src="/assets/cms/admin.png"', $split);
        self::assertStringContainsString('min-h-[44px]', $split);

        $gallery = $this->sectionHtml($body, 'galereya');
        self::assertStringContainsString('sm:grid-cols-2', $gallery);
        self::assertStringNotContainsString('lg:grid-cols-3', $gallery, 'Большая галерея идёт в две колонки');
        self::assertSame(4, substr_count($gallery, '<figure'));

        $steps = $this->sectionHtml($body, 'shagi');
        self::assertStringContainsString('lg:grid-cols-4', $steps);
        self::assertStringContainsString('bg-ink text-base', $steps);

        $table = $this->sectionHtml($body, 'tablica');
        self::assertStringContainsString('<table', $table);
        self::assertStringContainsString('overflow-x-auto', $table);
        self::assertStringContainsString('Примечание', $table);

        $faq = $this->sectionHtml($body, 'voprosy');
        self::assertStringContainsString('<details', $faq);
        self::assertStringContainsString('faq-summary', $faq);
        self::assertStringContainsString('bg-cream', $faq);

        $cta = $this->sectionHtml($body, 'dal-she');
        self::assertStringContainsString('bg-ink', $cta);
        self::assertStringContainsString('bg-cream', $cta);
        self::assertSame(2, substr_count($cta, 'min-h-[44px]'));
    }

    /** @return array<string, mixed> */
    private function page(string $layout, string $slug): array
    {
        $created = createPage([
            'title' => 'Страница ' . $slug,
            'slug' => $slug,
            'description' => '',
            'status' => PAGES_STATUS_PUBLISHED,
            'noindex' => '1',
            'layout' => $layout,
        ]);

        self::assertTrue($created['ok'], $created['error']);

        $page = pageById($created['id']);
        self::assertNotNull($page);

        return $page;
    }

    /** @param array<string, mixed> $values */
    private function section(string $pageId, string $kind, array $values): void
    {
        $created = createSection($pageId, array_merge(['kind' => $kind], $values));

        self::assertTrue($created['ok'], $created['error']);
    }

    /** Открывающий тег по началу разметки: нужен, чтобы проверять атрибуты конкретного элемента. */
    private function tag(string $body, string $needle): string
    {
        $start = strpos($body, $needle);
        self::assertNotFalse($start, 'В ответе нет ' . $needle);

        $end = strpos($body, '>', (int) $start);
        self::assertNotFalse($end, 'Тег ' . $needle . ' не закрыт');

        return substr($body, (int) $start, (int) $end - (int) $start + 1);
    }

    /** Разметка секции по её якорю: от открывающей <section> до её закрытия. */
    private function sectionHtml(string $body, string $anchor): string
    {
        $start = strpos($body, 'id="' . $anchor . '"');
        self::assertNotFalse($start, 'Секция «' . $anchor . '» не напечаталась');

        $from = (int) strrpos(substr($body, 0, (int) $start), '<section');
        $end = strpos($body, '</section>', (int) $start);
        self::assertNotFalse($end, 'Секция «' . $anchor . '» не закрыта');

        return substr($body, $from, (int) $end + strlen('</section>') - $from);
    }
}
