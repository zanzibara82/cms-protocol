(function () {
    'use strict';

    var blocks = Array.prototype.slice.call(document.querySelectorAll('[data-studio-block][data-studio-from]'));
    var palette = Array.prototype.slice.call(document.querySelectorAll('[data-studio-kind]'));
    var lists = Array.prototype.slice.call(document.querySelectorAll('[data-studio-target]'));
    if (blocks.length === 0 && lists.length === 0) {
        return;
    }

    var tokenField = document.querySelector('input[name="_token"]');
    var dragging = null;
    var paletteKind = null;
    var knownKinds = palette.map(function (chip) {
        return chip.getAttribute('data-studio-kind');
    });

    function post(fields) {
        if (!tokenField) {
            return;
        }

        var body = new FormData();
        Object.keys(fields).forEach(function (key) {
            body.append(key, String(fields[key]));
        });
        body.append('_token', tokenField.value);

        window.fetch('/admin/templates', {
            method: 'POST',
            body: body,
            credentials: 'same-origin',
            headers: { 'X-Requested-With': 'XMLHttpRequest' }
        }).then(function (response) {
            if (!response.ok) {
                window.alert('Не удалось изменить макет — попробуйте ещё раз.');
                return;
            }
            window.location.reload();
        }).catch(function () {
            window.alert('Не удалось изменить макет — проверьте соединение.');
        });
    }

    var accent = window.getComputedStyle(document.documentElement).getPropertyValue('--color-accent').trim() || '#d97706';

    function clearMarks() {
        blocks.forEach(function (block) {
            block.classList.remove('border-accent');
            block.style.boxShadow = '';
        });
    }

    // Линия вставки показывает, куда именно встанет блок: в верхнюю или нижнюю половину строки.
    // Цвет берётся из палитры темы, а стиль ставится напрямую: transient-класс не должен жить
    // в артефакте стилей, который собирается из разметки.
    function dropMark(block, event) {
        clearMarks();
        var rect = block.getBoundingClientRect();
        var after = event.clientY > rect.top + rect.height / 2;
        block.style.boxShadow = 'inset 0 ' + (after ? '-' : '') + '3px 0 0 ' + accent;
        return after;
    }

    // Блок из палитры перетаскивается в карточку: вид запоминается здесь и уходит в форму
    // вместе с идентификатором шаблона. Перетаскивание блока внутри карточки использует ту же
    // кнопку-ручку, что и раньше, и не трогает палитру.
    palette.forEach(function (chip) {
        chip.addEventListener('dragstart', function (event) {
            paletteKind = chip.getAttribute('data-studio-kind');
            if (paletteKind === null || !event.dataTransfer) {
                return;
            }
            event.dataTransfer.setData('text/plain', paletteKind);
            event.dataTransfer.effectAllowed = 'copy';
        });

        chip.addEventListener('dragend', function () {
            paletteKind = null;
            clearMarks();
        });
    });

    blocks.forEach(function (block) {
        // Строка целиком draggable: перетаскивание за подпись должно работать так же, как за ручку.
        block.addEventListener('dragstart', function (event) {
            if (paletteKind !== null || !event.dataTransfer) {
                return;
            }
            dragging = Number(block.getAttribute('data-studio-from'));
            event.dataTransfer.setData('text/plain', block.getAttribute('data-studio-block') || '');
            event.dataTransfer.effectAllowed = 'move';
        });

        block.addEventListener('dragover', function (event) {
            event.preventDefault();
            event.stopPropagation();
            dropMark(block, event);
        });

        block.addEventListener('dragleave', function () {
            clearMarks();
        });

        block.addEventListener('drop', function (event) {
            event.preventDefault();
            event.stopPropagation();

            var id = block.getAttribute('data-studio-block');
            var index = Number(block.getAttribute('data-studio-from'));
            if (id === null) {
                return;
            }

            var rect = block.getBoundingClientRect();
            var at = index + (event.clientY > rect.top + rect.height / 2 ? 1 : 0);
            clearMarks();

            if (paletteKind !== null && knownKinds.indexOf(paletteKind) !== -1) {
                post({ op: 'studio-add', studio_id: id, kind: paletteKind, at: String(at) });
                return;
            }

            if (dragging === null || dragging === at || (dragging === index && at === index + 1)) {
                return;
            }
            post({ op: 'studio-move', studio_id: id, from: String(dragging), to: String(at) });
        });
    });

    // Бросок ниже последнего блока добавляет элемент в конец макета и подсвечивает это место.
    lists.forEach(function (list) {
        list.addEventListener('dragover', function (event) {
            event.preventDefault();
            if (paletteKind === null || knownKinds.indexOf(paletteKind) === -1) {
                return;
            }
            clearMarks();
            var own = Array.prototype.slice.call(list.querySelectorAll('[data-studio-block]'));
            if (own.length > 0) {
                own[own.length - 1].style.boxShadow = 'inset 0 -3px 0 0 ' + accent;
            }
        });

        list.addEventListener('drop', function (event) {
            event.preventDefault();

            var id = list.getAttribute('data-studio-target');
            clearMarks();
            if (id === null || paletteKind === null || knownKinds.indexOf(paletteKind) === -1) {
                return;
            }
            post({ op: 'studio-add', studio_id: id, kind: paletteKind });
        });
    });

    document.querySelectorAll('[data-studio-handle]').forEach(function (handle) {
        handle.addEventListener('dragstart', function (event) {
            var block = handle.closest('[data-studio-block]');
            if (!block || !event.dataTransfer) {
                return;
            }
            dragging = Number(block.getAttribute('data-studio-from'));
            event.dataTransfer.setData('text/plain', block.getAttribute('data-studio-block'));
            event.dataTransfer.effectAllowed = 'move';
        });

        handle.addEventListener('dragend', function () {
            clearMarks();
            dragging = null;
        });
    });
})();
