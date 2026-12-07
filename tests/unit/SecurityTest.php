<?php

declare(strict_types=1);

namespace Cms\Tests\unit;

use Cms\Tests\TestDb;
use PHPUnit\Framework\TestCase;

/**
 * Безопасность: порог бана выводится из журнала попыток, а настройки не принимают
 * числа вне предела. Журнал читается хвостом и разбирается по строкам.
 */
final class SecurityTest extends TestCase
{
    public static function setUpBeforeClass(): void
    {
        TestDb::reset();
    }

    protected function setUp(): void
    {
        run('DELETE FROM ' . t('login_attempt'));
        $this->clearOptions();
    }

    protected function tearDown(): void
    {
        run('DELETE FROM ' . t('login_attempt'));
        $this->clearOptions();
    }

    private function clearOptions(): void
    {
        foreach (['security_enabled', 'security_attempts', 'security_window'] as $key) {
            deleteOption($key);
        }
        optionsReset();
    }

    public function testНастройкиПроверяютПределы(): void
    {
        $good = securityValidate(['enabled' => '1', 'attempts' => '3', 'window' => '30']);
        self::assertTrue($good['ok'], $good['error']);
        self::assertTrue($good['enabled']);

        self::assertFalse(securityValidate(['attempts' => '0', 'window' => '30'])['ok']);
        self::assertFalse(securityValidate(['attempts' => '3', 'window' => '5000'])['ok']);
    }

    public function testБанВыводитсяИзЖурналаИСнимаетсяУдалением(): void
    {
        setOption('security_attempts', '3');
        setOption('security_window', '30');
        optionsReset();

        $moment = utcStamp(nowUtc());
        foreach (['198.51.100.4', '198.51.100.4', '198.51.100.4', '203.0.113.9'] as $ip) {
            insert('login_attempt', [
                'email' => 'admin@school.dev', 'ip' => $ip, 'attempted_at' => $moment,
            ]);
        }

        self::assertTrue(securityIsBanned('198.51.100.4'));
        self::assertFalse(securityIsBanned('203.0.113.9'));

        $bans = securityBannedIps();
        self::assertCount(1, $bans);
        self::assertSame('198.51.100.4', $bans[0]['ip']);
        self::assertSame(3, $bans[0]['attempts']);

        self::assertTrue(securityUnbanIp('198.51.100.4'));
        self::assertFalse(securityIsBanned('198.51.100.4'));
        self::assertFalse(securityUnbanIp('не адрес'));
    }

    public function testЖурналЧитаетсяХвостомИПропускаетБитыеСтроки(): void
    {
        $previous = getenv('CMS_LOG_PATH');
        $path = sys_get_temp_dir() . '/cms-security-' . bin2hex(random_bytes(4)) . '.log';
        file_put_contents($path, implode("\n", [
            (string) json_encode(['at' => '2026-01-01 00:00:00', 'level' => 'warn', 'event' => 'auth.blocked', 'context' => ['ip' => '198.51.100.4']]),
            'битая строка',
            (string) json_encode(['at' => '2026-01-01 00:01:00', 'level' => 'info', 'event' => 'auth.login', 'context' => []]),
        ]));
        putenv('CMS_LOG_PATH=' . $path);

        try {
            $lines = securityLog(2);
            self::assertCount(2, $lines);
            self::assertSame('auth.login', $lines[0]['event']);
            self::assertSame('auth.blocked', $lines[1]['event']);
            self::assertStringContainsString('198.51.100.4', $lines[1]['context']);
        } finally {
            if (is_string($previous) && $previous !== '') {
                putenv('CMS_LOG_PATH=' . $previous);
            } else {
                putenv('CMS_LOG_PATH');
            }
            if (is_file($path)) {
                unlink($path);
            }
        }
    }
}
