<?php

declare(strict_types=1);

namespace Cms\Tests\http;

use Cms\Tests\TestDb;
use PHPUnit\Framework\TestCase;

/**
 * Публичная навигация читает базу: шапка печатает только созданные администратором пункты
 * по sort, подвал группирует их в колонки по подписи. Включение и выключение приложений
 * состав меню не меняет. Смотрится гостьей на главной — состояние экрана описывают данные,
 * а не роль.
 */
final class MenuPublicTest extends TestCase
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
    }

    public function testПустоеМенюДень1СайтОткрывается(): void
    {
        $home = Kernel::get('/');

        self::assertSame(200, $home['status']);
        self::assertStringContainsString('href="/login"', $home['body'], 'вход остаётся статикой шапки');
        self::assertStringNotContainsString('Карта сайта', $home['body'], 'статической карты сайта в подвале больше нет — там своё меню');
        self::assertStringNotContainsString('>Новости</a>', $home['body'], 'раздел не установлен — навигационной ссылки «Новости» нет: статика ушла, пункт из базы не создан');
    }

    public function testШапкаЧитаетПунктыБазыВПорядке(): void
    {
        createMenuItem('HEADER', ['label' => 'О школе', 'href' => '/o-shkole'], nowUtc());
        createMenuItem('HEADER', ['label' => 'Расписание', 'href' => '/raspisanie'], nowUtc());

        $body = Kernel::get('/')['body'];

        self::assertMatchesRegularExpression('/<a\b[^>]*href="\/o-shkole"[^>]*>О школе<\/a>/', $body, 'пункт печатается ссылкой с подписью');
        self::assertMatchesRegularExpression('/<a\b[^>]*href="\/raspisanie"[^>]*>Расписание<\/a>/', $body);
        self::assertTrue(
            $this->inOrder($body, '>Расписание</a>', 'href="/login"'),
            'пункты базы печатаются по sort, статика входа идёт следом'
        );
    }

    public function testНовоеОкноПечатаетсяПравильнымиАтрибутами(): void
    {
        createMenuItem('HEADER', ['label' => 'Правила', 'href' => '/pravila', 'blank' => '1'], nowUtc());
        createMenuItem('HEADER', ['label' => 'Чат', 'href' => '/chat'], nowUtc());

        $body = Kernel::get('/')['body'];

        $blankTag = $this->tagOf($body, 'href="/pravila"', 'якорь пункта «в новом окне» не напечатан');
        self::assertStringContainsString('target="_blank"', $blankTag);
        self::assertStringContainsString('rel="noopener noreferrer"', $blankTag, 'target=_blank обязан прийти с парным rel');

        $plainTag = $this->tagOf($body, 'href="/chat"', 'якорь обычного пункта не напечатан');
        self::assertStringNotContainsString('target=', $plainTag, 'обычному пункту target не нужен');
    }

    public function testСкрытыйПунктНеПечатается(): void
    {
        // Приманка рядом: тест обязан различать «скрытие работает» от «наивная статика вообще
        // не читает базу». Видимый пункт печатается, скрытый — нет.
        createMenuItem('HEADER', ['label' => 'Архив', 'href' => '/arhiv'], nowUtc());
        $item = createMenuItem('HEADER', ['label' => 'Досье', 'href' => '/dossier'], nowUtc());
        toggleMenuItem((string) $item['id']);

        $body = Kernel::get('/')['body'];

        self::assertSame(1, substr_count($body, 'href="/arhiv"'), 'видимый пункт напечатан ровно один раз');
        self::assertSame(0, substr_count($body, '/dossier'), 'скрытый пункт не печатается публично');
    }

    public function testВключениеРазделаНеДобавляетПунктСамо(): void
    {
        $this->ensureNewsInstalled();

        $body = Kernel::get('/')['body'];

        self::assertStringNotContainsString(
            '>Новости</a>',
            $body,
            'пункт появляется только после создания администратором, а не при включении раздела'
        );

        createMenuItem('HEADER', ['label' => 'Новости', 'href' => '/news'], nowUtc());

        self::assertStringContainsString('>Новости</a>', Kernel::get('/')['body'], 'созданный вручную пункт печатается');
    }

    public function testПунктМенюНеЗависитОтСостоянияРаздела(): void
    {
        $this->ensureNewsInstalled();
        createMenuItem('HEADER', ['label' => 'Новости', 'href' => '/news'], nowUtc());

        run('UPDATE ' . t('app_installation') . " SET enabled = 0 WHERE id = 'news'");

        self::assertStringContainsString(
            '>Новости</a>',
            Kernel::get('/')['body'],
            'выключение раздела не удаляет пункт, созданный администратором'
        );

        run('UPDATE ' . t('app_installation') . " SET enabled = 1 WHERE id = 'news'");

        self::assertStringContainsString('>Новости</a>', Kernel::get('/')['body']);
    }

    public function testПодвалГруппируетПунктыПоКолонкам(): void
    {
        createMenuItem('FOOTER', ['label' => 'Абонемент', 'href' => '/abonement', 'section' => 'Обучение'], nowUtc());
        createMenuItem('FOOTER', ['label' => 'Форум', 'href' => '/forum', 'section' => 'Обучение'], nowUtc());
        createMenuItem('FOOTER', ['label' => 'Телефон', 'href' => '/telefon', 'section' => 'Связь'], nowUtc());
        createMenuItem('FOOTER', ['label' => 'Почта', 'href' => '/pochta', 'section' => ''], nowUtc());

        $body = Kernel::get('/')['body'];

        foreach (['Обучение', 'Связь', 'Ссылки'] as $text) {
            self::assertStringContainsString($text, $body, 'заголовки колонок: подписи базы и запасная «Ссылки»');
        }

        self::assertTrue(
            $this->inOrder($body, 'Обучение', '>Абонемент</a>', '>Форум</a>', 'Связь', '>Телефон</a>', 'Ссылки', '>Почта</a>'),
            'группы печатаются по первому появлению подписи, пустая подпись заменяется «Ссылками»'
        );
        self::assertSame(1, substr_count($body, 'href="/abonement"'), 'пункт подвала печатается один раз — в подвале, не в шапке');
        self::assertStringNotContainsString('href="/sitemap.xml"', $body, 'статическая ссылка на карту сайта из подвала убрана');
    }

    public function testЛоготипПодвалаСтоитЛевееКолонокМеню(): void
    {
        setOption('footer_logo', '/uploads/images/footer-logo-test.png');
        createMenuItem('FOOTER', ['label' => 'Абонемент', 'href' => '/abonement', 'section' => 'Обучение'], nowUtc());

        try {
            $body = Kernel::get('/')['body'];
            $logo = (int) mb_strpos($body, 'src="/uploads/images/footer-logo-test.png"');
            $menu = (int) mb_strpos($body, '>Абонемент</a>');

            self::assertGreaterThan(0, $logo, 'логотип подвала напечатан');
            self::assertGreaterThan(0, $menu, 'пункт меню подвала напечатан');
            self::assertLessThan($menu, $logo, 'логотип стоит слева от колонок меню, а не под ними');
            self::assertStringContainsString(
                'flex shrink-0 flex-col items-start gap-2',
                $body,
                'колонка бренда не растягивает картинку по ширине — логотип остаётся круглым'
            );
            self::assertStringNotContainsString('sm:w-48', $body, 'бренд не занимает лишнюю ширину — меню стоит рядом с логотипом');
        } finally {
            deleteOption('footer_logo');
        }
    }

    /** Раздел «Новости» нужен тестам независимости меню от приложений; ставим один раз. */
    private function ensureNewsInstalled(): void
    {
        if (one('SELECT id FROM ' . t('app_installation') . " WHERE id = 'news'") !== null) {
            return;
        }

        $result = installApp('news');

        self::assertTrue(
            ($result['ok'] ?? false) === true,
            'раздел «Новости» не установился: ' . (string) ($result['error'] ?? '')
        );
    }

    /** Каждая следующая подстрока впервые встречается строго после предыдущей. */
    private function inOrder(string $body, string ...$needles): bool
    {
        $previous = -1;

        foreach ($needles as $needle) {
            $pos = mb_strpos($body, $needle);

            if ($pos === false || $pos <= $previous) {
                return false;
            }

            $previous = $pos;
        }

        return true;
    }

    /** Весь тег <a> по адресу ссылки: атрибутный состав одного якоря (target, rel и классы). */
    private function tagOf(string $body, string $needle, string $message): string
    {
        if (preg_match('/<a\b[^>]*' . preg_quote($needle, '/') . '[^>]*>/u', $body, $matches) !== 1) {
            self::fail($message . ' (не найдено ' . $needle . ')');
        }

        return (string) $matches[0];
    }
}
