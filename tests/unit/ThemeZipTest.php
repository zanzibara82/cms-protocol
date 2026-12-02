<?php

declare(strict_types=1);

namespace Cms\Tests\unit;

use PHPUnit\Framework\TestCase;

/**
 * Правила проверки архива темы до распаковки. Здесь нет загрузки через форму — вариант загрузки
 * проверяет http-тест, а чистые правила держат Zip Slip, символические ссылки и чужие типы.
 */
final class ThemeZipTest extends TestCase
{
    public function testГодныйАрхивПроходитПроверку(): void
    {
        $file = $this->zip([
            'good/theme.json' => $this->manifest('good'),
            'good/layout.php' => "<?php\n",
            'good/templates/news/feed.php' => "<?php\n",
        ]);

        try {
            $plan = themeZipPlan($file);
            self::assertTrue($plan['ok'], $plan['error']);
            self::assertSame('good', $plan['slug']);
            self::assertCount(3, $plan['entries']);
        } finally {
            @unlink($file);
        }
    }

    public function testПутиЗаДеламиКаталогаТемыОтклоняются(): void
    {
        foreach (['../evil.php', 'good/../../evil.php', 'good/a\\b.php', '/good/layout.php'] as $path) {
            self::assertFalse(themeZipEntryName($path), 'Путь «' . $path . '» обязан быть отклонён');
        }

        $file = $this->zip([
            'good/theme.json' => $this->manifest('good'),
            'good/layout.php' => "<?php\n",
            'good/../../evil.php' => "<?php\n",
        ]);

        try {
            self::assertFalse(themeZipPlan($file)['ok']);
        } finally {
            @unlink($file);
        }
    }

    public function testСимволическаяСсылкаОтклоняется(): void
    {
        $file = $this->zip([
            'good/theme.json' => $this->manifest('good'),
            'good/layout.php' => "<?php\n",
        ], static function (\ZipArchive $zip): void {
            $zip->setExternalAttributesName('good/layout.php', \ZipArchive::OPSYS_UNIX, 0120000 << 16);
        });

        try {
            $plan = themeZipPlan($file);
            self::assertFalse($plan['ok']);
            self::assertStringContainsString('символическая', $plan['error']);
        } finally {
            @unlink($file);
        }
    }

    public function testЧужиеТипыИНесколькоКаталоговОтклоняются(): void
    {
        $badFile = $this->zip([
            'good/theme.json' => $this->manifest('good'),
            'good/layout.php' => "<?php\n",
            'good/evil.exe' => 'MZ',
        ]);
        $twoRoots = $this->zip([
            'good/theme.json' => $this->manifest('good'),
            'good/layout.php' => "<?php\n",
            'other/layout.php' => "<?php\n",
        ]);

        try {
            self::assertFalse(themeZipPlan($badFile)['ok']);
            self::assertFalse(themeZipPlan($twoRoots)['ok']);
        } finally {
            @unlink($badFile);
            @unlink($twoRoots);
        }
    }

    public function testSlugМанифестаДолженСовпадатьСКаталогом(): void
    {
        $file = $this->zip([
            'good/theme.json' => $this->manifest('other'),
            'good/layout.php' => "<?php\n",
        ]);

        try {
            $plan = themeZipPlan($file);
            self::assertFalse($plan['ok']);
            self::assertStringContainsString('не совпадают', $plan['error']);
        } finally {
            @unlink($file);
        }
    }

    private function manifest(string $slug): string
    {
        return (string) json_encode([
            'slug' => $slug,
            'name' => 'Тестовая тема',
            'version' => '1.0.0',
            'templates' => ['news/feed'],
        ], JSON_THROW_ON_ERROR);
    }

    /**
     * @param array<string, string> $files
     * @return string путь к временному ZIP
     */
    private function zip(array $files, ?callable $tune = null): string
    {
        $path = (string) tempnam(sys_get_temp_dir(), 'cmszip');
        $zip = new \ZipArchive();
        self::assertTrue($zip->open($path, \ZipArchive::OVERWRITE) === true);

        foreach ($files as $name => $content) {
            self::assertTrue($zip->addFromString($name, $content));
        }
        if ($tune !== null) {
            $tune($zip);
        }
        $zip->close();

        return $path;
    }
}
