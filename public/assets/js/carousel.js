(function () {
    'use strict';

    function stepOf(track) {
        var item = track.querySelector('[data-carousel-item]');
        if (!item) {
            return track.clientWidth;
        }

        var styles = window.getComputedStyle(track);
        var gap = parseFloat(styles.columnGap || styles.gap || '0');
        if (!isFinite(gap)) {
            gap = 0;
        }

        return item.getBoundingClientRect().width + gap;
    }

    Array.prototype.forEach.call(document.querySelectorAll('[data-carousel]'), function (root) {
        var track = root.querySelector('[data-carousel-track]');
        var prev = root.querySelector('[data-carousel-prev]');
        var next = root.querySelector('[data-carousel-next]');

        if (!track) {
            return;
        }

        if (prev && next) {
            prev.addEventListener('click', function () {
                track.scrollBy({ left: -stepOf(track), behavior: 'smooth' });
            });

            next.addEventListener('click', function () {
                track.scrollBy({ left: stepOf(track), behavior: 'smooth' });
            });
        }

        if (root.getAttribute('data-carousel-autoplay') === '1'
            && !window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
            var timer = window.setInterval(function () {
                track.scrollBy({ left: stepOf(track), behavior: 'smooth' });
            }, 5000);

            root.addEventListener('mouseenter', function () {
                window.clearInterval(timer);
            });

            root.addEventListener('mouseleave', function () {
                timer = window.setInterval(function () {
                    track.scrollBy({ left: stepOf(track), behavior: 'smooth' });
                }, 5000);
            });
        }
    });
})();
