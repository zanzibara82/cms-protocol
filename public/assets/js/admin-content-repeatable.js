(function () {
    'use strict';

    document.querySelectorAll('[data-repeat-editor]').forEach(function (editor) {
        var button = editor.querySelector('[data-repeat-add]');
        if (!button) {
            return;
        }

        var limit = Number(editor.getAttribute('data-repeat-limit')) || 20;

        button.addEventListener('click', function () {
            var rows = editor.querySelectorAll('[data-repeat-row]');
            if (rows.length >= limit) {
                return;
            }

            var clone = rows[rows.length - 1].cloneNode(true);
            clone.querySelectorAll('input, select, textarea').forEach(function (control) {
                if (control.tagName === 'SELECT') {
                    control.selectedIndex = 0;
                } else {
                    control.value = '';
                }
            });
            editor.insertBefore(clone, button);
        });
    });
})();
