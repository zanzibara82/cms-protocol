/*
 * Модальное окно выбора картинки для полей partials/file-picker.php и обложки
 * материала новостей. По клику на кнопку с папкой человек выбирает: загрузить
 * файл с компьютера или выбрать уже загруженную картинку из медиатеки.
 *
 * Без JavaScript кнопка-подпись остаётся обычной меткой скрытого input[type=file]
 * и открывает системный выбор файла, как раньше. Модальное окно строится только
 * для полей с текстовым путём и принимающих картинки: загрузка CSV/ZIP и форма
 * медиатеки, где путь задаёт сервер, работают напрямую.
 */
(function () {
    'use strict';

    var initialized = new WeakSet();
    var blobUrls = new WeakMap();
    var modal = null;
    var current = null;
    var searchTimer = 0;
    var requestSeq = 0;

    function isImageInput(input) {
        var accept = String(input.getAttribute('accept') || '').toLowerCase();

        if (accept === '') {
            return true;
        }

        return accept.indexOf('image/') !== -1 || accept.indexOf('image') !== -1;
    }

    function findPathInput(picker) {
        var inputs = picker.querySelectorAll('input');

        for (var i = 0; i < inputs.length; i++) {
            var candidate = inputs[i];

            if (candidate.type === 'text' && candidate.name) {
                return candidate;
            }
        }

        return null;
    }

    function triggerLabels(picker, input) {
        var labels = [];

        if (!input.id) {
            return labels;
        }

        Array.prototype.forEach.call(picker.querySelectorAll('label[for]'), function (label) {
            if (label.getAttribute('for') === input.id) {
                labels.push(label);
            }
        });

        return labels;
    }

    function setPickedNote(picker, text) {
        var note = picker.querySelector('[data-file-picker-picked]');

        if (text === '') {
            if (note) {
                note.hidden = true;
                note.textContent = '';
            }

            return;
        }

        if (!note) {
            note = document.createElement('span');
            note.setAttribute('data-file-picker-picked', '');

            var pathInput = findPathInput(picker);
            var row = pathInput ? pathInput.parentNode : null;

            if (row && row.parentNode) {
                row.parentNode.insertBefore(note, row.nextSibling);
            } else {
                picker.appendChild(note);
            }
        }

        note.textContent = text;
        note.hidden = false;
    }

    function updatePreview(picker, src, alt) {
        if (!src) {
            return;
        }

        var existing = picker.querySelector('img');

        if (existing) {
            existing.src = src;
            existing.alt = alt || existing.alt || 'Картинка';

            return;
        }

        var preview = document.createElement('div');
        preview.setAttribute('data-admin-image-preview', '');
        preview.className = 'mb-2 inline-flex max-w-full overflow-hidden rounded-lg border border-ink/10 bg-cream p-2';

        var image = document.createElement('img');
        image.className = 'max-h-40 w-auto max-w-full rounded object-contain';
        image.loading = 'lazy';
        image.src = src;
        image.alt = alt || 'Картинка';
        preview.appendChild(image);

        var layout = picker.getAttribute('data-file-picker-layout') || '';

        if (layout === 'side') {
            if (picker.firstElementChild && !picker.firstElementChild.hasAttribute('data-file-picker-main')) {
                picker.replaceChild(preview, picker.firstElementChild);
            } else {
                picker.insertBefore(preview, picker.firstChild);
            }

            return;
        }

        if (layout === 'above') {
            var pathInput = findPathInput(picker);
            var row = pathInput ? pathInput.parentNode : null;

            if (row && row.parentNode) {
                row.parentNode.insertBefore(preview, row);
            } else {
                picker.insertBefore(preview, picker.firstChild);
            }

            return;
        }

        picker.appendChild(preview);
    }

    function revokePickerBlob(picker) {
        var previous = blobUrls.get(picker);

        if (previous && typeof URL !== 'undefined' && typeof URL.revokeObjectURL === 'function') {
            URL.revokeObjectURL(previous);
        }

        blobUrls.delete(picker);
    }

    function applyLibraryPath(picker, input, pathInput, path, title) {
        if (input.value !== '') {
            try {
                input.value = '';
            } catch (error) {
                // Некоторые старые браузеры не разрешают обнулить file-поле — не критично:
                // сервер всё равно отдаёт приоритет файлу, но библиотечный выбор важнее.
            }
        }

        revokePickerBlob(picker);
        setPickedNote(picker, '');

        pathInput.value = path;
        pathInput.dispatchEvent(new Event('input', {bubbles: true}));
        pathInput.dispatchEvent(new Event('change', {bubbles: true}));
        updatePreview(picker, path, title);
    }

    function handleFileChange(picker, input) {
        var files = input.files;

        if (!files || files.length === 0) {
            setPickedNote(picker, '');

            return;
        }

        var file = files[0];
        setPickedNote(picker, 'Выбран файл: ' + String(file.name));

        if (typeof URL !== 'undefined' && typeof URL.createObjectURL === 'function') {
            revokePickerBlob(picker);
            var url = URL.createObjectURL(file);
            blobUrls.set(picker, url);
            updatePreview(picker, url, file.name);
        }
    }

    function isModalOpen() {
        return modal !== null && modal.hasAttribute('open');
    }

    function showChoiceView() {
        if (!modal) {
            return;
        }

        requestSeq++;
        var choice = modal.querySelector('[data-media-picker-choice]');
        var browser = modal.querySelector('[data-media-picker-browser]');
        var error = modal.querySelector('[data-media-picker-error]');
        var search = modal.querySelector('[data-media-picker-search]');

        if (choice) {
            choice.hidden = false;
        }

        if (browser) {
            browser.hidden = true;
        }

        if (error) {
            error.hidden = true;
            error.textContent = '';
        }

        if (search) {
            search.value = '';
        }
    }

    function renderLibrary(grid, status, error, items, query) {
        grid.innerHTML = '';
        error.hidden = true;
        error.textContent = '';

        if (items.length === 0) {
            status.hidden = false;
            status.textContent = query !== ''
                ? 'В медиатеке ничего не нашлось по запросу «' + query + '».'
                : 'В медиатеке пока нет картинок — загрузите первую с компьютера.';

            return;
        }

        status.hidden = true;
        status.textContent = '';

        items.forEach(function (item) {
            if (!item || typeof item.path !== 'string' || item.path === '') {
                return;
            }

            var path = item.path;
            var title = typeof item.title === 'string' && item.title.trim() !== ''
                ? item.title.trim()
                : path.split('/').pop();
            var alt = typeof item.alt === 'string' ? item.alt : title;

            var button = document.createElement('button');
            button.type = 'button';
            button.setAttribute('data-media-picker-item', '');
            button.setAttribute('title', title + ' — ' + path);

            var thumb = document.createElement('span');
            thumb.setAttribute('data-media-picker-thumb', '');

            var image = document.createElement('img');
            image.loading = 'lazy';
            image.src = path;
            image.alt = alt;
            thumb.appendChild(image);

            var caption = document.createElement('span');
            caption.setAttribute('data-media-picker-caption', '');
            caption.textContent = title;

            var pathLine = document.createElement('span');
            pathLine.setAttribute('data-media-picker-path', '');
            pathLine.textContent = path;

            button.appendChild(thumb);
            button.appendChild(caption);
            button.appendChild(pathLine);
            button.addEventListener('click', function () {
                if (!current) {
                    return;
                }

                var context = current;
                var onPick = context.mode === 'callback' ? context.onPick : null;

                if (context.mode === 'callback') {
                    closeModal();

                    if (typeof onPick === 'function') {
                        onPick({path: path, title: title, alt: alt});
                    }

                    return;
                }

                applyLibraryPath(context.picker, context.input, context.pathInput, path, title);
                closeModal();
            });

            grid.appendChild(button);
        });
    }

    function loadLibrary(query) {
        if (!modal) {
            return;
        }

        var grid = modal.querySelector('[data-media-picker-grid]');
        var status = modal.querySelector('[data-media-picker-status]');
        var error = modal.querySelector('[data-media-picker-error]');
        var seq = ++requestSeq;

        grid.innerHTML = '';
        error.hidden = true;
        error.textContent = '';
        status.hidden = false;
        status.textContent = 'Загружаем медиатеку…';

        fetch('/admin/media?format=json&q=' + encodeURIComponent(query), {
            method: 'GET',
            credentials: 'same-origin',
            cache: 'no-store',
            headers: {'Accept': 'application/json'}
        }).then(function (response) {
            if (!response.ok) {
                throw new Error('HTTP ' + response.status);
            }

            return response.json();
        }).then(function (data) {
            if (seq !== requestSeq || !isModalOpen()) {
                return;
            }

            var items = data && Array.isArray(data.items) ? data.items : [];
            renderLibrary(grid, status, error, items, query);
        }).catch(function () {
            if (seq !== requestSeq || !isModalOpen()) {
                return;
            }

            status.hidden = true;
            status.textContent = '';
            grid.innerHTML = '';
            error.textContent = 'Не удалось загрузить медиатеку — обновите страницу и попробуйте ещё раз.';
            error.hidden = false;
        });
    }

    function showLibraryView() {
        if (!modal) {
            return;
        }

        var choice = modal.querySelector('[data-media-picker-choice]');
        var browser = modal.querySelector('[data-media-picker-browser]');
        var search = modal.querySelector('[data-media-picker-search]');

        if (choice) {
            choice.hidden = true;
        }

        if (browser) {
            browser.hidden = false;
        }

        if (search) {
            search.value = '';
        }

        loadLibrary('');

        if (search) {
            search.focus();
        }
    }

    function closeModal() {
        if (!modal || !isModalOpen()) {
            return;
        }

        if (typeof modal.close === 'function') {
            modal.close();
        } else {
            modal.removeAttribute('open');
        }
    }

    function iconSvg(kind) {
        if (kind === 'computer') {
            return '<svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M12 16V4m0 0-4 4m4-4 4 4" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/><path d="M4 16v3a1 1 0 0 0 1 1h14a1 1 0 0 0 1-1v-3" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/></svg>';
        }

        return '<svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><rect x="3" y="4" width="18" height="16" rx="2" stroke="currentColor" stroke-width="1.8"/><circle cx="8.5" cy="9.5" r="1.5" fill="currentColor"/><path d="m4 17 5-5 4 4 2-2 5 5" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/></svg>';
    }

    function ensureModal() {
        if (modal) {
            return modal;
        }

        modal = document.createElement('dialog');
        modal.setAttribute('data-media-picker-modal', '');
        modal.setAttribute('aria-labelledby', 'media-picker-title');

        modal.innerHTML =
            '<div data-media-picker-box>'
            + '<header data-media-picker-head>'
            + '<h2 id="media-picker-title" data-media-picker-title>Выбрать картинку</h2>'
            + '<button type="button" data-media-picker-close aria-label="Закрыть окно выбора">×</button>'
            + '</header>'
            + '<div data-media-picker-choice>'
            + '<button type="button" data-media-picker-computer>'
            + iconSvg('computer')
            + '<span><strong>Загрузить с компьютера</strong><small>jpg, png или webp до 5 МБ</small></span>'
            + '</button>'
            + '<button type="button" data-media-picker-library>'
            + iconSvg('library')
            + '<span><strong>Выбрать из медиатеки</strong><small>Уже загруженная картинка сайта</small></span>'
            + '</button>'
            + '</div>'
            + '<div data-media-picker-browser hidden>'
            + '<div data-media-picker-searchbar>'
            + '<label data-media-picker-search-label>Поиск в медиатеке'
            + '<input type="search" data-media-picker-search placeholder="Название, ALT или путь" autocomplete="off">'
            + '</label>'
            + '<button type="button" data-media-picker-back>Назад</button>'
            + '<button type="button" data-media-picker-upload>С компьютера</button>'
            + '</div>'
            + '<p data-media-picker-status role="status"></p>'
            + '<p data-media-picker-error role="alert" hidden></p>'
            + '<div data-media-picker-grid></div>'
            + '</div>'
            + '</div>';

        document.body.appendChild(modal);

        modal.querySelector('[data-media-picker-close]').addEventListener('click', closeModal);
        modal.querySelector('[data-media-picker-library]').addEventListener('click', showLibraryView);
        modal.querySelector('[data-media-picker-back]').addEventListener('click', showChoiceView);

        Array.prototype.forEach.call(modal.querySelectorAll('[data-media-picker-computer], [data-media-picker-upload]'), function (button) {
            button.addEventListener('click', function () {
                var context = current;

                if (!context) {
                    return;
                }

                closeModal();

                if (context.mode === 'callback') {
                    if (typeof context.onComputer === 'function') {
                        context.onComputer();
                    }

                    return;
                }

                context.input.click();
            });
        });

        var search = modal.querySelector('[data-media-picker-search]');
        search.addEventListener('input', function () {
            window.clearTimeout(searchTimer);
            var value = search.value;

            searchTimer = window.setTimeout(function () {
                if (isModalOpen()) {
                    loadLibrary(value);
                }
            }, 250);
        });
        search.addEventListener('keydown', function (event) {
            if (event.key === 'Enter') {
                event.preventDefault();
                window.clearTimeout(searchTimer);
                loadLibrary(search.value);
            }
        });

        modal.addEventListener('click', function (event) {
            if (event.target === modal) {
                closeModal();
            }
        });
        modal.addEventListener('close', function () {
            current = null;
            requestSeq++;
        });

        return modal;
    }

    function setModalTitle(title) {
        if (!modal) {
            return;
        }

        var heading = modal.querySelector('[data-media-picker-title]');

        if (heading) {
            heading.textContent = title;
        }
    }

    function openModalWindow() {
        if (typeof modal.showModal === 'function') {
            if (!modal.hasAttribute('open')) {
                modal.showModal();
            }
        } else {
            modal.setAttribute('open', '');
        }

        var computer = modal.querySelector('[data-media-picker-computer]');

        if (computer) {
            computer.focus();
        }
    }

    function openPicker(picker, input, pathInput, trigger) {
        ensureModal();
        current = {
            mode: 'field',
            picker: picker,
            input: input,
            pathInput: pathInput,
            trigger: trigger
        };

        setModalTitle('Выбрать картинку');
        showChoiceView();
        openModalWindow();
    }

    function initPicker(picker) {
        if (!picker || initialized.has(picker)) {
            return;
        }

        var input = picker.querySelector('input[type="file"]');
        var pathInput = findPathInput(picker);

        if (!input || !pathInput || input.multiple || !isImageInput(input)) {
            return;
        }

        initialized.add(picker);
        input.setAttribute('tabindex', '-1');
        input.setAttribute('aria-hidden', 'true');

        var clonedNote = picker.querySelector('[data-file-picker-picked]');
        if (clonedNote) {
            clonedNote.hidden = true;
            clonedNote.textContent = '';
        }

        triggerLabels(picker, input).forEach(function (label) {
            label.setAttribute('role', 'button');
            label.setAttribute('aria-haspopup', 'dialog');
            if (!label.hasAttribute('tabindex')) {
                label.setAttribute('tabindex', '0');
            }

            label.addEventListener('click', function (event) {
                if (event.defaultPrevented) {
                    return;
                }

                event.preventDefault();
                openPicker(picker, input, pathInput, label);
            });

            label.addEventListener('keydown', function (event) {
                if (event.key === 'Enter' || event.key === ' ' || event.key === 'Spacebar') {
                    event.preventDefault();
                    openPicker(picker, input, pathInput, label);
                }
            });
        });

        input.addEventListener('change', function () {
            handleFileChange(picker, input);
        });
    }

    function upgrade(node) {
        if (!node || node.nodeType !== 1) {
            return;
        }

        if (node.matches && node.matches('[data-file-picker]')) {
            initPicker(node);
        }

        if (node.querySelectorAll) {
            Array.prototype.forEach.call(node.querySelectorAll('[data-file-picker]'), initPicker);
        }
    }

    function boot() {
        Array.prototype.forEach.call(document.querySelectorAll('[data-file-picker]'), initPicker);

        if (typeof MutationObserver !== 'undefined') {
            new MutationObserver(function (mutations) {
                mutations.forEach(function (mutation) {
                    Array.prototype.forEach.call(mutation.addedNodes, function (node) {
                        if (node.nodeType === 1) {
                            upgrade(node);
                        }
                    });
                });
            }).observe(document.body || document.documentElement, {childList: true, subtree: true});
        }
    }

    // Публичный вход для других редакторов (например, вставки картинки в текст):
    // то же окно выбора, но вместо записи пути в поле вызываются переданные обработчики.
    window.cmsMediaPicker = {
        open: function (options) {
            options = options || {};
            ensureModal();
            current = {
                mode: 'callback',
                onPick: typeof options.onPick === 'function' ? options.onPick : null,
                onComputer: typeof options.onComputer === 'function' ? options.onComputer : null
            };
            setModalTitle(typeof options.title === 'string' && options.title !== '' ? options.title : 'Выбрать картинку');
            showChoiceView();
            openModalWindow();
        },
        close: closeModal,
        isOpen: isModalOpen
    };

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', boot);
    } else {
        boot();
    }
})();
