<?php

declare(strict_types=1);

namespace Cms\Tests\unit;

use PHPUnit\Framework\TestCase;

require_once dirname(__DIR__, 2) . '/core/text.php';
require_once dirname(__DIR__, 2) . '/core/escape.php';

final class TextTest extends TestCase
{
    public function testСклонениеЧислительного(): void
    {
        self::assertSame('материал', plural(1, ['материал', 'материала', 'материалов']));
        self::assertSame('материала', plural(3, ['материал', 'материала', 'материалов']));
        self::assertSame('материалов', plural(5, ['материал', 'материала', 'материалов']));
        self::assertSame('материалов', plural(11, ['материал', 'материала', 'материалов']));
        self::assertSame('материал', plural(21, ['материал', 'материала', 'материалов']));
        self::assertSame('материале', plural(1, ['материале', 'материалах', 'материалах']));
    }

    public function testВыдержкаОбрезаетсяПоСловамСМноготочием(): void
    {
        $text = str_repeat('слово ', 60);

        self::assertSame(161, mb_strlen(excerpt($text, 160)));
        self::assertStringEndsWith('…', excerpt($text, 160));
        self::assertSame('короткий текст', excerpt('  короткий   текст ', 160));
    }

    public function testВыводЭкранируетКавычкиИУгловыеСкобки(): void
    {
        self::assertSame('&lt;b&gt;&quot;кот&quot;&lt;/b&gt;', e('<b>"кот"</b>'));
        self::assertSame('', e(null));
    }

    public function testHTMLСущностиВТекстеРаскодируютсяБезПотериЭкранирования(): void
    {
        self::assertSame("в\u{00A0}одной", e('в&nbsp;одной'));
        self::assertSame('&lt;script&gt;', e('&lt;script&gt;'));
        self::assertSame('&lt;b&gt;текст&lt;/b&gt;', e('&lt;b&gt;текст&lt;/b&gt;'));
        self::assertSame('&amp;copy;', e('&amp;copy;'));
    }

    public function testTextHtmlРазрешаетТолькоБезопасныеСтрочныеТеги(): void
    {
        self::assertSame("Сайт, магазин и редакция — в\u{00A0}одной CMS", textHtml('Сайт, магазин и редакция — в&nbsp;одной CMS'));
        self::assertSame('<strong>важно</strong> и <em>курсив</em><br>новая строка', textHtml('<STRONG>важно</STRONG> и <em>курсив</em><br/>новая строка'));
        self::assertSame('&lt;script&gt;alert(1)&lt;/script&gt;', textHtml('<script>alert(1)</script>'));
        self::assertSame('&lt;b onclick=&quot;x&quot;&gt;', textHtml('<b onclick="x">'));
        self::assertSame('&lt;img src=x onerror=1&gt;', textHtml('<img src=x onerror=1>'));
    }
}
