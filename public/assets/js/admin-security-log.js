(function () {
    'use strict';

    document.querySelectorAll('[data-log-window]').forEach(function (windowElement) {
        windowElement.scrollTop = windowElement.scrollHeight;
    });
})();
