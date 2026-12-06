<?php

declare(strict_types=1);

namespace Cms\Tests\unit;

use PHPUnit\Framework\TestCase;

/**
 * ИИ-агент: адрес API не должен вести во внутреннюю сеть, а форма подключения
 * не должна принимать чужую модель или ключ с пробелами.
 */
final class AiAgentTest extends TestCase
{
    public function testАдресAPIПроверяетсяПоСхемеИСети(): void
    {
        self::assertSame('', aiAgentBaseUrlProblem('https://api.openai.com/v1'));
        self::assertStringContainsString('https', aiAgentBaseUrlProblem('http://api.openai.com/v1'));
        self::assertStringContainsString('Логин', aiAgentBaseUrlProblem('https://user:pass@api.openai.com/v1'));
        self::assertStringContainsString('внутренние', mb_strtolower(aiAgentBaseUrlProblem('https://127.0.0.1:8080')));
        self::assertStringContainsString('внутренние', mb_strtolower(aiAgentBaseUrlProblem('https://127.0.0.1')));

        $resolver = static fn (string $host): array => $host === 'api.test' ? ['127.0.0.1'] : ['8.8.8.8'];
        self::assertStringContainsString('внутреннюю', mb_strtolower(aiAgentBaseUrlProblem('https://api.test/v1', $resolver)));
    }

    public function testФормаПодключенияПроверяетМодельИКлюч(): void
    {
        $good = aiAgentValidate([
            'model' => 'gpt-4o-mini',
            'base_url' => 'https://api.openai.com/v1/',
            'api_key' => 'sk-test-1234',
        ]);
        self::assertTrue($good['ok'], $good['error']);
        self::assertSame('https://api.openai.com/v1', $good['base_url']);

        $bad = aiAgentValidate([
            'model' => 'модель с пробелом',
            'base_url' => 'http://127.0.0.1',
            'api_key' => 'ключ с пробелом',
        ]);
        self::assertFalse($bad['ok']);

        $emptyKey = aiAgentValidate(['model' => 'gpt-4o-mini', 'base_url' => 'https://api.openai.com/v1']);
        self::assertTrue($emptyKey['ok'], 'пустой ключ означает «оставить прежний»');
        self::assertFalse($emptyKey['clear_key']);
    }

    public function testТелоЗапросаНесётЗаданиеИТекущийТекст(): void
    {
        $payload = aiAgentPayload('Сократите текст', 'Длинный текст', [
            'model' => 'gpt-4o-mini', 'api_key' => 'скрыт', 'base_url' => 'https://api.openai.com/v1',
        ]);

        self::assertSame('gpt-4o-mini', $payload['model']);
        self::assertStringContainsString('Сократите текст', $payload['messages'][1]['content']);
        self::assertStringContainsString('Длинный текст', $payload['messages'][1]['content']);
        self::assertStringNotContainsString('скрыт', (string) json_encode($payload));
    }
}
