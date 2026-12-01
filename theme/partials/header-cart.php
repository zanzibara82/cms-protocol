<?php

declare(strict_types=1);

// Ссылка на корзину магазина. Показывается только когда приложение установлено: иначе адрес
// /shop/cart вёлся бы на страницу отказа, а в шапке висела бы мёртвая кнопка.
?>
<a class="inline-flex min-h-[44px] items-center rounded-lg border border-ink/20 bg-white px-3 text-sm font-medium hover:bg-ink/5"
   href="/shop/cart">Корзина</a>
