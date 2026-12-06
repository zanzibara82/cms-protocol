(function () {
    'use strict';

    var buttons = Array.prototype.slice.call(document.querySelectorAll('[data-ai-button]'));
    var tokenField = document.querySelector('input[name="_token"]');
    if (buttons.length === 0 || !tokenField) {
        return;
    }

    buttons.forEach(function (button) {
        button.addEventListener('click', function () {
            var name = button.getAttribute('data-ai-target');
            var field = name ? document.querySelector('[name="' + name + '"]') : null;
            if (!field) {
                return;
            }

            var body = new FormData();
            body.append('_token', tokenField.value);
            body.append('prompt', button.getAttribute('data-ai-prompt') || '');
            body.append('value', field.value || '');

            button.disabled = true;
            window.fetch('/admin/ai/generate', {
                method: 'POST',
                body: body,
                credentials: 'same-origin',
                headers: { 'X-Requested-With': 'XMLHttpRequest' }
            }).then(function (response) {
                return response.json();
            }).then(function (data) {
                if (data && data.ok === true && typeof data.text === 'string') {
                    field.value = data.text;
                    field.dispatchEvent(new Event('input', { bubbles: true }));
                } else if (data && data.error) {
                    window.alert(data.error);
                }
            }).catch(function () {
                window.alert('Не удалось получить текст — попробуйте ещё раз.');
            }).then(function () {
                button.disabled = false;
            });
        });
    });
})();
