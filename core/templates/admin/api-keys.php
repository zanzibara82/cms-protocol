<?php

declare(strict_types=1);

/** @var string $notice */
/** @var string $alertTitle */
/** @var string $alertReason */
/** @var string $created полный ключ, показанный ровно один раз после создания */
/** @var list<array{id: string, label: string, prefix: string, created_at: string, last_used_at: string, revoked_at: string}> $keys */

$rows = '';
foreach ($keys as $key) {
    $status = ($key['revoked_at'] ?? '') !== ''
        ? '<span class="text-bad">Отозван</span>'
        : '<span class="text-good">Действует</span>';
    $rows .= '<tr class="border-t border-ink/10">'
        . '<td class="py-2 pr-3 font-mono text-xs">' . e($key['prefix']) . '…</td>'
        . '<td class="py-2 pr-3">' . e($key['label']) . '</td>'
        . '<td class="py-2 pr-3 text-xs text-ink/70">' . e($key['created_at']) . '</td>'
        . '<td class="py-2 pr-3 text-xs text-ink/70">' . e($key['last_used_at'] !== '' ? $key['last_used_at'] : '—') . '</td>'
        . '<td class="py-2 pr-3 text-xs">' . $status . '</td>'
        . '<td class="py-2">' . (($key['revoked_at'] ?? '') === ''
            ? '<form class="inline" method="post" action="/admin/api-keys">' . csrfField()
                . '<input type="hidden" name="op" value="key_revoke">'
                . '<input type="hidden" name="id" value="' . e($key['id']) . '">'
                . '<button class="inline-flex min-h-[44px] items-center rounded-lg border border-bad/30 px-2 text-xs text-bad hover:bg-bad/10" type="submit">Отозвать</button>'
                . '</form>'
            : '—')
        . '</td></tr>';
}

$secretBlock = '';
if ($created !== '') {
    $secretBlock = '<div class="rounded-lg border border-good/30 bg-good/10 p-3">'
        . '<h2 class="text-sm font-semibold">Ключ показан один раз</h2>'
        . '<p class="mt-1 text-sm text-ink/70">Скопируйте его сейчас — после обновления страницы полный ключ получить нельзя.</p>'
        . '<code class="mt-2 block break-all rounded bg-white p-2 text-sm">' . e($created) . '</code></div>';
}

$content = '<section class="space-y-4 rounded-lg border border-ink/10 bg-white p-4">'
    . '<h2 class="text-base font-semibold">Ключи доступа к API</h2>'
    . '<p class="text-sm text-ink/70">Ключ передаётся в заголовке <code>Authorization: Bearer &lt;ключ&gt;</code> '
    . 'и позволяет записывать страницы через <code>/api/v1/*</code>. Отозванный ключ перестаёт работать сразу. '
    . 'В базе хранится только хеш и префикс.</p>'
    . $secretBlock
    . '<form class="flex flex-wrap items-end gap-2" method="post" action="/admin/api-keys">' . csrfField()
    . '<input type="hidden" name="op" value="key_create">'
    . '<label class="block text-sm"><span class="block font-medium">Метка ключа</span>'
    . '<input class="min-h-[44px] mt-1.5 rounded-lg border border-ink/20 bg-white px-3 py-2 text-sm" type="text" name="label" maxlength="190" required></label>'
    . '<button class="inline-flex min-h-[44px] items-center rounded-lg bg-ink px-3 text-sm font-medium text-cream hover:opacity-90" type="submit">Создать ключ</button>'
    . '</form>'
    . ($rows !== ''
        ? '<div class="relative overflow-x-auto"><table class="w-full text-left text-sm"><thead><tr class="text-xs uppercase tracking-wide text-ink/70">'
        . '<th class="py-2 pr-3">Ключ</th><th class="py-2 pr-3">Метка</th><th class="py-2 pr-3">Создан</th>'
        . '<th class="py-2 pr-3">Использован</th><th class="py-2 pr-3">Состояние</th><th class="py-2">Действие</th>'
        . '</tr></thead><tbody>' . $rows . '</tbody></table></div>'
        : '<p class="text-sm text-ink/70">Ключей пока нет.</p>')
    . '</section>';

$alert = partial('admin/alert', ['title' => $alertTitle, 'reason' => $alertReason]);

/* @safe html */ echo adminShell('API-ключи', $alert . $content, $notice);
