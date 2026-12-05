(function () {
    'use strict';

    var blocks = Array.prototype.slice.call(document.querySelectorAll('[data-studio-block][data-studio-from]'));
    if (blocks.length === 0) {
        return;
    }

    var tokenField = document.querySelector('input[name="_token"]');
    var dragging = null;

    blocks.forEach(function (block) {
        block.addEventListener('dragover', function (event) {
            event.preventDefault();
            block.classList.add('border-accent');
        });

        block.addEventListener('dragleave', function () {
            block.classList.remove('border-accent');
        });

        block.addEventListener('drop', function (event) {
            event.preventDefault();
            block.classList.remove('border-accent');

            var from = dragging;
            var to = Number(block.getAttribute('data-studio-from'));
            var id = block.getAttribute('data-studio-block');
            if (id === null || from === null || from === to || !tokenField) {
                return;
            }

            var body = new FormData();
            body.append('op', 'studio-move');
            body.append('studio_id', id);
            body.append('from', String(from));
            body.append('to', String(to));
            body.append('_token', tokenField.value);

            window.fetch('/admin/templates', {
                method: 'POST',
                body: body,
                credentials: 'same-origin',
                headers: { 'X-Requested-With': 'XMLHttpRequest' }
            }).then(function () {
                window.location.reload();
            });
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
                block.classList.remove('border-accent');
            });
            dragging = null;
        });
    });
})();
