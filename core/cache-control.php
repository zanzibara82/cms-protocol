<?php

declare(strict_types=1);

// Общий сброс кешей CMS: путь шаблона, права темы, манифест перекрытий и опции.
// Хуки не трогаются — это подписки работающего запроса, а не кеш данных.

/**
 * @return list<string> имена сброшенных кешей
 */
function cmsCacheReset(): array
{
    templatePathCacheReset();
    templateOverrideCacheReset();
    themeSupportsCacheReset();
    optionsReset();

    return ['Пути шаблонов', 'Перекрытия шаблонов', 'Возможности темы', 'Настройки сайта'];
}
