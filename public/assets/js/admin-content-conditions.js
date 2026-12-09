(function () {
    'use strict';

    var blocks = Array.prototype.slice.call(document.querySelectorAll('[data-condition-field]'));
    if (blocks.length === 0) {
        return;
    }

    function valuesOf(field) {
        var name = 'fields[' + field + ']';
        var controls = document.querySelectorAll('[name="' + name + '"], [name="' + name + '[]"]');
        var values = [];

        controls.forEach(function (control) {
            if (control.tagName === 'SELECT') {
                Array.prototype.forEach.call(control.selectedOptions, function (option) {
                    values.push(option.value);
                });
            } else if (control.type === 'checkbox') {
                values.push(control.checked ? '1' : '0');
            } else {
                values.push(control.value || '');
            }
        });

        return values;
    }

    function update() {
        blocks.forEach(function (block) {
            var field = block.getAttribute('data-condition-field') || '';
            var expected = block.getAttribute('data-condition-value') || '';
            var visible = valuesOf(field).indexOf(expected) !== -1;

            block.classList.toggle('hidden', !visible);
        });
    }

    document.querySelectorAll('input, select, textarea').forEach(function (control) {
        control.addEventListener('change', update);
        control.addEventListener('input', update);
    });
    update();
})();
