(function () {
    'use strict';

    var cards = Array.prototype.slice.call(document.querySelectorAll('[data-section-id]'));
    if (cards.length === 0) {
        return;
    }

    var panel = document.querySelector('[data-editorial-panel]');
    var tokenField = document.querySelector('input[name="_token"]');
    var target = null;

    cards.forEach(function (card) {
        card.setAttribute('draggable', 'true');

        card.addEventListener('dragover', function (event) {
            event.preventDefault();
            card.classList.add('border-accent');
        });

        card.addEventListener('dragleave', function () {
            card.classList.remove('border-accent');
        });

        card.addEventListener('drop', function (event) {
            event.preventDefault();
            card.classList.remove('border-accent');

            var id = event.dataTransfer ? event.dataTransfer.getData('text/plain') : '';
            if (!id || id === card.getAttribute('data-section-id')) {
                return;
            }

            var index = cards.indexOf(card);
            if (index < 0 || !tokenField || !panel) {
                return;
            }

            var form = card.querySelector('form[data-section-form]');
            if (!form) {
                return;
            }

            var body = new FormData();
            body.append('op', 'move-section-to');
            body.append('section', id);
            body.append('position', String(index));
            body.append('expected_version', panel.getAttribute('data-content-version') || '0');
            body.append('idempotency_key', '');
            body.append('_token', tokenField.value);

            window.fetch(form.action, {
                method: 'POST',
                body: body,
                credentials: 'same-origin',
                headers: { 'X-Requested-With': 'XMLHttpRequest' }
            }).then(function () {
                window.location.reload();
            });
        });
    });

    document.querySelectorAll('[data-drag-handle]').forEach(function (handle) {
        handle.addEventListener('dragstart', function (event) {
            var card = handle.closest('[data-section-id]');
            if (!card || !event.dataTransfer) {
                return;
            }
            target = card;
            event.dataTransfer.setData('text/plain', card.getAttribute('data-section-id'));
            event.dataTransfer.effectAllowed = 'move';
        });

        handle.addEventListener('dragend', function () {
            if (target) {
                target.classList.remove('border-accent');
                target = null;
            }
        });
    });
})();
