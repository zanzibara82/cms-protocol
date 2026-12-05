<?php

declare(strict_types=1);

// Поиск в шапке: обычная GET-форма без скрипта. Раздел «Новости» сам читает параметр q,
// поэтому поиск работает и при отключённом JavaScript. Кнопка и поле несут зону нажатия 44 px.
?>
<form class="flex min-w-0 items-center gap-2" method="get" action="/news">
    <label class="sr-only" for="header-search"><?= e(loc('search_label', 'Поиск по материалам')) ?></label>
    <input class="min-h-[44px] min-w-0 flex-1 rounded-lg border border-ink/20 bg-white px-3 text-sm"
           id="header-search" name="q" type="search" placeholder="<?= e(loc('search_placeholder', 'Поиск по сайту')) ?>">
    <button class="inline-flex min-h-[44px] items-center rounded-lg border border-ink/20 bg-white px-3 text-sm font-medium hover:bg-ink/5"
            type="submit"><?= e(loc('search_submit', 'Найти')) ?></button>
</form>
