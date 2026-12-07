<?php

declare(strict_types=1);

// Стили раздела «Новости» от темы «Школа». Подключаются только на страницах новостей
// и только когда тема объявила поддержку app-styles и сам раздел ждёт эти стили.
?>
<style data-theme-app-style="news">
    [data-theme-template="news/feed"] .font-semibold { letter-spacing: -0.01em; }
</style>
