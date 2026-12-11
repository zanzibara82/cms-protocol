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

    function mark(target, on) {
        if (on) {
            target.classList.add('border-accent');
        } else {
            target.classList.remove('border-accent');
        }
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
        });
    });

    blocks.forEach(function (block) {
        block.addEventListener('dragover', function (event) {
            event.preventDefault();
            mark(block, true);
        });

        block.addEventListener('dragleave', function () {
            mark(block, false);
        });

        block.addEventListener('drop', function (event) {
            event.preventDefault();
            event.stopPropagation();
            mark(block, false);

            var id = block.getAttribute('data-studio-block');
            var to = Number(block.getAttribute('data-studio-from'));
            if (id === null) {
                return;
            }

            if (paletteKind !== null && knownKinds.indexOf(paletteKind) !== -1) {
                post({ op: 'studio-add', studio_id: id, kind: paletteKind, at: String(to) });
                return;
            }

            if (dragging === null || dragging === to) {
                return;
            }
            post({ op: 'studio-move', studio_id: id, from: String(dragging), to: String(to) });
        });
    });

    // Бросок ниже последнего блока добавляет элемент в конец макета.
    lists.forEach(function (list) {
        list.addEventListener('dragover', function (event) {
            event.preventDefault();
        });

        list.addEventListener('drop', function (event) {
            event.preventDefault();

            var id = list.getAttribute('data-studio-target');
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
            blocks.forEach(function (block) {
                mark(block, false);
            });
            dragging = null;
        });
    });
})();
