(function () {
    'use strict';

    function paint(node) {
        var endsAt = Date.parse(node.getAttribute('data-ends-at'));
        if (!isFinite(endsAt)) {
            node.textContent = 'Срок указан неверно';
            return;
        }

        var left = endsAt - Date.now();
        if (left <= 0) {
            node.textContent = 'Акция завершилась';
            return;
        }

        var days = Math.floor(left / 86400000);
        var hours = Math.floor((left % 86400000) / 3600000);
        var minutes = Math.floor((left % 3600000) / 60000);
        node.textContent = 'Осталось ' + days + ' д. ' + hours + ' ч. ' + minutes + ' мин.';
    }

    var nodes = document.querySelectorAll('[data-promo-countdown]');
    if (nodes.length === 0) {
        return;
    }

    Array.prototype.forEach.call(nodes, paint);
    window.setInterval(function () {
        Array.prototype.forEach.call(nodes, paint);
    }, 60000);
})();
