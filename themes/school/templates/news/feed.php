<?php

declare(strict_types=1);

/**
 * Пример перекрытия шаблона приложения темой. Имя объявлено в `templates` манифеста, поэтому
 * ядро берёт этот файл раньше `apps/news/templates/feed.php`. Метка нужна тесту, а содержимое
 * ленты печатает исходный шаблон приложения — тема добавляет обвязку, а не заменяет логику.
 */
?>
<p class="mb-4 text-xs text-ink/50" data-theme-template="news/feed">Лента оформлена темой «Школа».</p>
<?php
require dirname(__DIR__, 4) . '/apps/news/templates/feed.php';
