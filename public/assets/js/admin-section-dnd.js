(function () {
    'use strict';

    var cards = Array.prototype.slice.call(document.querySelectorAll('[data-section-id]'));
    if (cards.length === 0) {
        return;
    }

    var tokenField = document.querySelector('input[name="_token"]');
    var panel = document.querySelector('[data-editorial-panel]');
    var accent = window.getComputedStyle(document.documentElement).getPropertyValue('--color-accent').trim() || '#d97706';
    var drag = null;
    var suppressClick = false;

    function clearMarks() {
        cards.forEach(function (card) {
            card.style.outline = '';
            card.style.outlineOffset = '';
            card.style.boxShadow = '';
            card.style.opacity = '';
        });
    }

    function detach() {
        document.removeEventListener('pointermove', onMove);
        document.removeEventListener('pointerup', onUp);
        document.removeEventListener('pointercancel', onCancel);
    }

    function mark(card, after) {
        clearMarks();
        if (!card || !drag) {
            return;
        }
        drag.source.style.opacity = '0.6';
        card.style.outline = '3px solid ' + accent;
        card.style.outlineOffset = '2px';
        card.style.boxShadow = 'inset 0 ' + (after ? '-' : '') + '4px 0 0 ' + accent;
    }

    function cardAt(x, y) {
        var element = document.elementFromPoint(x, y);
        return element ? element.closest('[data-section-id]') : null;
    }

    function onMove(event) {
        if (!drag) {
            return;
        }
        drag.moved = true;
        var target = cardAt(event.clientX, event.clientY);
        if (!target || target === drag.source) {
            drag.target = null;
            clearMarks();
            if (drag.source) {
                drag.source.style.opacity = '0.6';
            }
            return;
        }
        var rect = target.getBoundingClientRect();
        drag.target = target;
        drag.after = event.clientY > rect.top + rect.height / 2;
        mark(target, drag.after);
    }

    function onCancel() {
        drag = null;
        detach();
        clearMarks();
    }

    function onUp(event) {
        if (!drag) {
            return;
        }

        var current = drag;
        drag = null;
        detach();
        clearMarks();

        if (!current.target || !current.moved || current.target === current.source || !tokenField) {
            return;
        }

        var form = current.source.querySelector('form[data-section-form]');
        if (!form) {
            return;
        }

        var from = cards.indexOf(current.source);
        var to = cards.indexOf(current.target);
        if (from < 0 || to < 0) {
            return;
        }
        var position = current.after ? to + 1 : to;
        if (from < position) {
            position -= 1;
        }

        var body = new FormData();
        body.append('op', 'move-section-to');
        body.append('section', current.id);
        body.append('position', String(position));
        // У главной страницы нет панели редакции: версия не ведётся, поэтому guard не получает
        // ожидаемое число вовсе — пустое поле значит «переставлять без проверки версии».
        body.append('expected_version', panel ? (panel.getAttribute('data-content-version') || '') : '');
        body.append('idempotency_key', 'drag-' + Date.now() + '-' + Math.random().toString(16).slice(2));
        body.append('_token', tokenField.value);

        suppressClick = true;
        window.fetch(form.action, {
            method: 'POST',
            body: body,
            credentials: 'same-origin',
            headers: { 'X-Requested-With': 'XMLHttpRequest' }
        }).then(function (response) {
            if (!response.ok) {
                window.alert('Не удалось изменить порядок блоков — попробуйте ещё раз.');
                return;
            }
            window.location.reload();
        }).catch(function () {
            window.alert('Не удалось изменить порядок блоков — проверьте соединение.');
        });
    }

    function start(event) {
        if (event.button !== 0 || drag) {
            return;
        }

        var handle = event.target.closest('[data-drag-handle]');
        var summary = event.target.closest('summary');
        // Ручка или заголовок карточки. Кнопки, поля и ссылки внутри карточки не перетаскивают.
        if (!handle && (!summary || event.target.closest('button, a, input, select, textarea'))) {
            return;
        }
        var card = (handle || summary).closest('[data-section-id]');
        if (!card) {
            return;
        }

        drag = {
            source: card,
            id: card.getAttribute('data-section-id'),
            target: null,
            after: false,
            moved: false
        };
        // Своё перетаскивание, а не выделение текста в нескольких карточках сразу.
        event.preventDefault();
        if (handle) {
            handle.style.touchAction = 'none';
        }
        document.addEventListener('pointermove', onMove);
        document.addEventListener('pointerup', onUp);
        document.addEventListener('pointercancel', onCancel);
    }

    document.querySelectorAll('[data-section-id] summary, [data-drag-handle]').forEach(function (element) {
        element.addEventListener('pointerdown', start);
        element.style.touchAction = 'none';
    });

    document.addEventListener('click', function (event) {
        if (!suppressClick) {
            return;
        }
        suppressClick = false;
        event.preventDefault();
        event.stopPropagation();
    }, true);
})();
