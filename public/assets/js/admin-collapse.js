/*
 * Сворачиваемые карточки админки и левое меню разделов. Скрипт необязательный: без него
 * details раскрываются и сворачиваются браузером, а меню остаётся открытым.
 *
 * Состояние карточек хранится по data-collapse-id и адресу экрана: страница после сохранения
 * перезагружается, и без сохранённого состояния блоки раскрылись бы заново. Состояние левого
 * меню общее для всех экранов админки.
 */
(function () {
    'use strict';

    var collapsedKey = 'cms-admin-collapsed:' + window.location.pathname;
    var collapsed = {};

    try {
        var saved = JSON.parse(window.localStorage.getItem(collapsedKey) || '{}');
        collapsed = saved && typeof saved === 'object' ? saved : {};
    } catch (error) {
        collapsed = {};
    }

    function saveCollapsed() {
        try {
            window.localStorage.setItem(collapsedKey, JSON.stringify(collapsed));
        } catch (error) {
            // Хранилище недоступно: карточки останутся раскрытыми после перезагрузки.
        }
    }

    Array.prototype.forEach.call(document.querySelectorAll('details[data-collapse-id]'), function (details) {
        var id = details.getAttribute('data-collapse-id');

        if (!id) {
            return;
        }

        if (collapsed[id] === true) {
            details.open = false;
        }

        details.addEventListener('toggle', function () {
            if (details.open) {
                delete collapsed[id];
            } else {
                collapsed[id] = true;
            }

            saveCollapsed();
        });
    });

    var sidebar = document.querySelector('[data-admin-sidebar]');
    var sidebarToggle = document.querySelector('[data-admin-sidebar-toggle]');

    if (!sidebar || !sidebarToggle) {
        return;
    }

    var sidebarKey = 'cms-admin-sidebar-collapsed';
    var compact = false;

    try {
        compact = window.localStorage.getItem(sidebarKey) === '1';
    } catch (error) {
        compact = false;
    }

    function applySidebar() {
        var label = sidebarToggle.querySelector('[data-admin-sidebar-label]');
        var title = compact ? 'Развернуть меню' : 'Свернуть меню';

        if (compact) {
            sidebar.setAttribute('data-collapsed', '1');
        } else {
            sidebar.removeAttribute('data-collapsed');
        }

        sidebarToggle.setAttribute('aria-expanded', compact ? 'false' : 'true');
        sidebarToggle.setAttribute('aria-label', title);
        sidebarToggle.setAttribute('title', title);

        if (label) {
            label.textContent = title;
        }
    }

    sidebarToggle.hidden = false;
    applySidebar();

    sidebarToggle.addEventListener('click', function () {
        compact = !compact;

        try {
            window.localStorage.setItem(sidebarKey, compact ? '1' : '0');
        } catch (error) {
            // Хранилище недоступно: меню всё равно свернётся до перезагрузки страницы.
        }

        applySidebar();
    });
})();
