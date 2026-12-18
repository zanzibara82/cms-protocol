<?php

declare(strict_types=1);

/**
 * Экран «Безопасность»: настройки защиты от подбора пароля, забаненные адреса и журнал.
 * Журнал читается с диска, но наружу идут только разобранные строки — сам файл не отдаётся.
 *
 * @var string $notice
 * @var string $alertTitle
 * @var string $alertReason
 * @var array{enabled: bool, attempts: int, window: int} $settings
 * @var list<array{ip: string, attempts: int, last_at: string}> $bans
 * @var list<array{at: string, level: string, event: string, context: string}> $logs
 * @var int $attemptsMin
 * @var int $attemptsMax
 * @var int $windowMin
 * @var int $windowMax
 * @var array{attempts: int, window: int} $defaults
 */

$input = 'mt-1.5 w-full rounded-lg border border-ink/20 bg-white px-3 py-2 text-sm';

$settingsForm = '<form class="space-y-4 rounded-lg border border-ink/10 bg-white p-4" method="post" action="/admin/security">'
    . csrfField()
    . '<input type="hidden" name="op" value="save-security">'
    . '<h2 class="text-base font-semibold">Защита от подбора пароля</h2>'
    . '<p class="text-sm text-ink/70">После нужного числа неудачных попыток адрес блокируется на всё окно. '
    . 'Бан снимается сам, когда попытки выпадают из окна, или вручную в списке ниже.</p>'
    . adminCheckbox('enabled', 'Включить блокировку по адресу', '1', $settings['enabled'])
    . '<div class="grid min-w-0 gap-3 sm:grid-cols-2">'
    . '<label class="block text-sm"><span class="block font-medium">Неудачных попыток</span>'
    . '<input class="min-h-[44px] ' . e($input) . '" type="number" name="attempts"'
    . ' min="' . $attemptsMin . '" max="' . $attemptsMax . '" value="' . e((string) $settings['attempts']) . '">'
    . '<span class="mt-1.5 block text-ink/70">По умолчанию ' . $defaults['attempts'] . '.</span></label>'
    . '<label class="block text-sm"><span class="block font-medium">Окно блокировки, минут</span>'
    . '<input class="min-h-[44px] ' . e($input) . '" type="number" name="window"'
    . ' min="' . $windowMin . '" max="' . $windowMax . '" value="' . e((string) $settings['window']) . '">'
    . '<span class="mt-1.5 block text-ink/70">По умолчанию ' . $defaults['window'] . ' минут.</span></label>'
    . '</div>'
    . '<button class="inline-flex min-h-[44px] items-center rounded-lg bg-ink px-4 text-sm font-medium text-cream hover:opacity-90" type="submit">Сохранить настройки</button>'
    . '</form>';

$banRows = '';
foreach ($bans as $ban) {
    $banRows .= '<tr class="border-b border-ink/10">'
        . '<td class="py-2 pr-3 font-mono text-sm">' . e($ban['ip']) . '</td>'
        . '<td class="py-2 pr-3 text-sm">' . e((string) $ban['attempts']) . '</td>'
        . '<td class="py-2 pr-3 text-sm text-ink/70">' . e($ban['last_at']) . '</td>'
        . '<td class="py-2 text-right"><form method="post" action="/admin/security">' . csrfField()
        . '<input type="hidden" name="op" value="unban-ip">'
        . '<input type="hidden" name="ip" value="' . e($ban['ip']) . '">'
        . '<button class="inline-flex min-h-[44px] items-center rounded-lg border border-ink/20 px-3 text-sm hover:bg-ink/5" type="submit">Разблокировать</button>'
        . '</form></td></tr>';
}

$banTable = '<section class="min-w-0 rounded-lg border border-ink/10 bg-white p-4">'
    . '<h2 class="text-base font-semibold">Заблокированные адреса</h2>'
    . ($banRows === ''
        ? '<p class="mt-2 text-sm text-ink/70">Сейчас заблокированных адресов нет.</p>'
        : '<div class="relative mt-3 overflow-x-auto"><table class="w-full min-w-[36rem] text-left text-sm">'
        . '<thead><tr class="border-b border-ink/10 text-ink/70"><th class="py-2 pr-3">Адрес</th>'
        . '<th class="py-2 pr-3">Неудач</th><th class="py-2 pr-3">Последняя попытка</th>'
        . '<th class="py-2 text-right">Действие</th></tr></thead><tbody>' . $banRows . '</tbody></table></div>')
    . '</section>';

$logRows = '';
foreach ($logs as $entry) {
    $levelClass = $entry['level'] === 'error' || $entry['level'] === 'warn'
        ? 'text-bad'
        : 'text-ink/70';
    $logRows .= '<tr class="border-b border-ink/10 align-top">'
        . '<td class="py-2 pr-3 font-mono text-xs text-ink/70">' . e($entry['at']) . '</td>'
        . '<td class="py-2 pr-3 text-xs ' . $levelClass . '">' . e($entry['level']) . '</td>'
        . '<td class="py-2 pr-3 text-xs">' . e($entry['event']) . '</td>'
        . '<td class="py-2 text-xs break-all text-ink/70">' . e($entry['context']) . '</td></tr>';
}

$logTable = '<section class="min-w-0 rounded-lg border border-ink/10 bg-white p-4">'
    . '<h2 class="text-base font-semibold">Журнал событий</h2>'
    . '<p class="mt-1 text-sm text-ink/70">Окно показывает последние ' . count($logs) . ' строк журнала ядра: входы, отказы и ошибки. '
    . 'Прокрутите вверх, чтобы увидеть более ранние. Файл лежит вне документ-корня и браузером не отдаётся.</p>'
    . ($logRows === ''
        ? '<p class="mt-2 text-sm text-ink/70">Журнал пока пуст.</p>'
        : '<div class="mt-3 max-h-[32rem] overflow-auto" data-log-window>'
        . '<table class="w-full min-w-[44rem] text-left">'
        . '<thead class="sticky top-0 bg-white"><tr class="border-b border-ink/10 text-xs text-ink/70"><th class="py-2 pr-3">Время UTC</th>'
        . '<th class="py-2 pr-3">Уровень</th><th class="py-2 pr-3">Событие</th>'
        . '<th class="py-2">Контекст</th></tr></thead><tbody>' . $logRows . '</tbody></table></div>')
    . '</section>';

$alert = partial('admin/alert', ['title' => $alertTitle, 'reason' => $alertReason]);

$tabs = partial('admin/settings-tabs', ['active' => 'security']);

/* @safe html */ echo adminShell('Безопасность', $alert . $tabs . '<div class="space-y-4">' . $settingsForm . $banTable . $logTable . '</div>', $notice);
