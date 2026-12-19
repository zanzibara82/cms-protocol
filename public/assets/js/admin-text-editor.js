/*
 * Визуальный редактор больших текстовых полей админки (новости, глобальные блоки,
 * текстовые поля записей, лид блока страницы). Работает поверх обычного textarea:
 * без JavaScript остаётся исходное поле, а с ним появляется contenteditable-область
 * с панелью форматирования и переключателем «Исходный текст».
 *
 * Хранимый формат не меняется: новости — абзацы через пустую строку, заголовок «## »,
 * остальные поля — абзацы через пустую строку; внутри допустимы безопасные строчные
 * теги <strong>, <em>, <u>, <s>, <sub>, <sup> и <br>, которые печатают richText()/textHtml().
 */
(function () {
    'use strict';

    var FORMATS = {news: true, rich: true, html: true};
    var BLOCK_TAGS = {
        P: true, DIV: true, H1: true, H2: true, H3: true, H4: true,
        LI: true, BLOCKQUOTE: true, PRE: true
    };
    var initialized = new WeakSet();
    var activeSurface = null;

    function decodeEntities(text) {
        if (!text) {
            return '';
        }

        var area = document.createElement('textarea');
        area.innerHTML = text.replace(/</g, '&lt;');

        return area.value;
    }

    function appendMarkdown(parent, text) {
        var re = /(\*\*[^*\n]+\*\*|\*[^*\n]+\*)/g;
        var last = 0;
        var match;

        while ((match = re.exec(text)) !== null) {
            if (match.index > last) {
                parent.appendChild(document.createTextNode(text.slice(last, match.index)));
            }

            var token = match[0];
            var element;

            if (token.slice(0, 2) === '**') {
                element = document.createElement('strong');
                element.textContent = token.slice(2, -2);
            } else {
                element = document.createElement('em');
                element.textContent = token.slice(1, -1);
            }

            parent.appendChild(element);
            last = re.lastIndex;
        }

        if (last < text.length) {
            parent.appendChild(document.createTextNode(text.slice(last)));
        }
    }

    function appendTextWithBreaks(parent, text) {
        var lines = text.split('\n');

        for (var i = 0; i < lines.length; i++) {
            if (i > 0) {
                parent.appendChild(document.createElement('br'));
            }

            appendMarkdown(parent, lines[i]);
        }
    }

    function appendInline(parent, raw) {
        var source = String(raw === null || raw === undefined ? '' : raw).replace(/\r\n?/g, '\n');
        var re = /<[^>]*>/g;
        var stack = [parent];
        var names = [''];
        var last = 0;
        var match;

        while ((match = re.exec(source)) !== null) {
            if (match.index > last) {
                appendTextWithBreaks(stack[stack.length - 1], decodeEntities(source.slice(last, match.index)));
            }

            last = re.lastIndex;
            var token = match[0];
            var parsed = /^<\s*(\/?)\s*(b|strong|i|em|u|s|sub|sup|br)\s*\/?\s*>$/i.exec(token);

            if (!parsed) {
                appendTextWithBreaks(stack[stack.length - 1], decodeEntities(token));

                continue;
            }

            var name = parsed[2].toLowerCase();
            var closing = parsed[1] === '/';

            if (name === 'b') {
                name = 'strong';
            } else if (name === 'i') {
                name = 'em';
            }

            if (name === 'br') {
                stack[stack.length - 1].appendChild(document.createElement('br'));

                continue;
            }

            if (closing) {
                for (var k = stack.length - 1; k >= 1; k--) {
                    if (names[k] === name) {
                        stack.length = k;
                        names.length = k;
                        break;
                    }
                }

                continue;
            }

            var element = document.createElement(name);
            stack[stack.length - 1].appendChild(element);
            stack.push(element);
            names.push(name);
        }

        if (last < source.length) {
            appendTextWithBreaks(stack[stack.length - 1], decodeEntities(source.slice(last)));
        }
    }

    function renderVisual(surface, raw, format) {
        surface.innerHTML = '';

        var source = String(raw === null || raw === undefined ? '' : raw).replace(/\r\n?/g, '\n');
        var blocks = source.split(/\n{2,}/);
        var made = false;

        for (var i = 0; i < blocks.length; i++) {
            var lines = blocks[i].split('\n');

            while (lines.length > 0 && lines[0].trim() === '') {
                lines.shift();
            }

            while (lines.length > 0 && lines[lines.length - 1].trim() === '') {
                lines.pop();
            }

            if (lines.length === 0) {
                continue;
            }

            if (format === 'news' && lines[0].trim().indexOf('## ') === 0) {
                var heading = document.createElement('h2');
                appendInline(heading, lines.shift().trim().slice(3).trim());

                if (!heading.firstChild) {
                    heading.appendChild(document.createElement('br'));
                }

                surface.appendChild(heading);

                if (lines.length > 0) {
                    var afterHeading = document.createElement('p');
                    appendInline(afterHeading, lines.join('\n'));
                    surface.appendChild(afterHeading);
                }

                made = true;

                continue;
            }

            var paragraph = document.createElement('p');
            appendInline(paragraph, lines.join('\n'));
            surface.appendChild(paragraph);
            made = true;
        }

        if (!made || !surface.firstChild) {
            var empty = document.createElement('p');
            empty.appendChild(document.createElement('br'));
            surface.appendChild(empty);
        }

        surface.setAttribute('data-empty', (surface.textContent || '').replace(/\u00A0/g, ' ').trim() === '' ? 'true' : 'false');
    }

    function escapeStorageText(text) {
        return String(text)
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/\u00A0/g, '&nbsp;')
            .replace(/\n/g, '<br>');
    }

    function serializeNode(node) {
        if (node.nodeType === 3) {
            return escapeStorageText(node.nodeValue || '');
        }

        if (node.nodeType !== 1) {
            return '';
        }

        var tag = node.tagName.toLowerCase();

        if (tag === 'br') {
            return '<br>';
        }

        var inner = '';

        for (var child = node.firstChild; child; child = child.nextSibling) {
            inner += serializeNode(child);
        }

        if (tag === 'b' || tag === 'strong') {
            return '<strong>' + inner + '</strong>';
        }

        if (tag === 'i' || tag === 'em') {
            return '<em>' + inner + '</em>';
        }

        if (tag === 'u') {
            return '<u>' + inner + '</u>';
        }

        if (tag === 's' || tag === 'strike' || tag === 'del') {
            return '<s>' + inner + '</s>';
        }

        if (tag === 'sub' || tag === 'sup') {
            return '<' + tag + '>' + inner + '</' + tag + '>';
        }

        if (tag === 'div' || tag === 'p') {
            return inner;
        }

        return inner;
    }

    function serializeInline(node) {
        var out = '';

        for (var child = node.firstChild; child; child = child.nextSibling) {
            out += serializeNode(child);
        }

        return out;
    }

    function plainTextOfNode(node) {
        var text = node.textContent || '';

        return text.replace(/\u00A0/g, ' ').trim();
    }

    function collectBlocks(root, allowHeadings) {
        var blocks = [];

        function pushInlineRun(nodes) {
            if (nodes.length === 0) {
                return;
            }

            var html = '';
            var plain = '';

            for (var i = 0; i < nodes.length; i++) {
                html += serializeNode(nodes[i]);
                plain += nodes[i].textContent || '';
            }

            if (plain.replace(/\u00A0/g, ' ').trim() !== '') {
                blocks.push({heading: false, html: html.trim()});
            }
        }

        function pushElement(node, tag) {
            var html = serializeInline(node);
            var plain = plainTextOfNode(node);

            if (plain === '') {
                return;
            }

            var heading = allowHeadings && (tag === 'H1' || tag === 'H2' || tag === 'H3');

            if (heading) {
                html = html.replace(/<br>/g, ' ');
            }

            blocks.push({heading: heading, html: html.trim()});
        }

        function walk(parent) {
            var run = [];
            var children = parent.childNodes;

            for (var i = 0; i < children.length; i++) {
                var node = children[i];

                if (node.nodeType === 1 && BLOCK_TAGS[node.tagName]) {
                    pushInlineRun(run);
                    run = [];

                    if ((node.tagName === 'DIV' || node.tagName === 'LI' || node.tagName === 'BLOCKQUOTE')
                        && node.querySelector && node.querySelector('p,h1,h2,h3,h4,div')) {
                        walk(node);
                    } else {
                        pushElement(node, node.tagName);
                    }
                } else if (node.nodeType === 1 || node.nodeType === 3) {
                    run.push(node);
                }
            }

            pushInlineRun(run);
        }

        walk(root);

        return blocks;
    }

    function serializeSurface(surface, format) {
        var blocks = collectBlocks(surface, format === 'news');
        var parts = [];

        for (var i = 0; i < blocks.length; i++) {
            if (format === 'news' && blocks[i].heading) {
                // В новостях заголовок и текст одного абзаца хранятся через один перенос:
                // «## Заголовок\nТекст». Пустая строка между ними сделала бы из текста
                // отдельный абзац, поэтому склеиваем заголовок с ближайшим текстовым блоком.
                if (i + 1 < blocks.length && !blocks[i + 1].heading) {
                    parts.push('## ' + blocks[i].html.trim() + '\n' + blocks[i + 1].html.trim());
                    i++;

                    continue;
                }

                parts.push('## ' + blocks[i].html.trim());

                continue;
            }

            parts.push(blocks[i].html.trim());
        }

        return parts.join('\n\n');
    }

    function closestBlock(node, surface) {
        while (node && node !== surface) {
            if (node.parentNode === surface && node.nodeType === 1) {
                return node;
            }

            node = node.parentNode;
        }

        return null;
    }

    function currentRange(surface) {
        var selection = window.getSelection();

        if (!selection || selection.rangeCount === 0) {
            return null;
        }

        var range = selection.getRangeAt(0);

        if (!surface.contains(range.commonAncestorContainer)) {
            return null;
        }

        return {selection: selection, range: range};
    }

    function placeCaretAtEnd(element) {
        var range = document.createRange();
        var selection = window.getSelection();

        if (!selection) {
            return;
        }

        range.selectNodeContents(element);
        range.collapse(false);
        selection.removeAllRanges();
        selection.addRange(range);
    }

    function createButton(label, title, handler, className, pressed) {
        var button = document.createElement('button');
        button.type = 'button';
        button.className = 'cms-text-editor-btn' + (className ? ' ' + className : '');
        button.title = title;
        button.setAttribute('aria-label', title);
        button.textContent = label;

        if (pressed !== undefined) {
            button.setAttribute('aria-pressed', pressed ? 'true' : 'false');
        }

        button.addEventListener('mousedown', function (event) {
            event.preventDefault();
        });

        button.addEventListener('click', function (event) {
            event.preventDefault();
            event.stopPropagation();
            handler(button);
        });

        return button;
    }

    function initEditor(textarea) {
        if (initialized.has(textarea)) {
            return;
        }

        initialized.add(textarea);

        var format = textarea.getAttribute('data-text-editor') || 'rich';

        if (!FORMATS[format]) {
            format = 'rich';
        }

        var editor = {
            textarea: textarea,
            format: format,
            sourceMode: false,
            required: textarea.hasAttribute('required'),
            surface: null,
            error: null,
            buttons: {}
        };

        var wrapper = document.createElement('div');
        wrapper.className = 'cms-text-editor';
        wrapper.setAttribute('data-cms-text-editor', format);
        wrapper.setAttribute('data-format', format);

        var toolbar = document.createElement('div');
        toolbar.className = 'cms-text-editor-toolbar';
        toolbar.setAttribute('data-cms-text-editor-toolbar', '');
        toolbar.setAttribute('role', 'toolbar');
        toolbar.setAttribute('aria-label', 'Форматирование текста');

        var surface = document.createElement('div');
        surface.className = 'cms-text-editor-surface';
        surface.setAttribute('data-cms-text-editor-surface', '');
        surface.contentEditable = 'true';
        surface.setAttribute('role', 'textbox');
        surface.setAttribute('aria-multiline', 'true');
        surface.setAttribute('data-placeholder', textarea.getAttribute('placeholder') || '');
        surface.spellcheck = true;
        var rows = parseInt(textarea.getAttribute('rows') || '8', 10) || 8;
        wrapper.style.setProperty('--cms-editor-min-height', Math.max(96, rows * 24) + 'px');

        var label = textarea.closest ? textarea.closest('label') : null;
        var labelTitle = label ? label.querySelector('.font-medium') : null;
        var ariaLabel = textarea.getAttribute('aria-label')
            || (labelTitle ? labelTitle.textContent.trim() : '')
            || textarea.getAttribute('placeholder')
            || 'Текст';
        surface.setAttribute('aria-label', ariaLabel);

        editor.surface = surface;

        function updateState() {
            if (editor.sourceMode) {
                return;
            }

            var selection = window.getSelection();
            var inSurface = selection && selection.anchorNode && surface.contains(selection.anchorNode);

            if (!inSurface) {
                return;
            }

            ['bold', 'italic', 'underline'].forEach(function (commandName) {
                var button = editor.buttons[commandName];

                if (!button) {
                    return;
                }

                var state = false;

                try {
                    state = document.queryCommandState(commandName);
                } catch (error) {
                    state = false;
                }

                button.setAttribute('aria-pressed', state ? 'true' : 'false');
            });

            if (editor.buttons.heading) {
                var block = closestBlock(selection.anchorNode, surface);
                var heading = !!block && (block.tagName === 'H2' || block.tagName === 'H3');
                editor.buttons.heading.setAttribute('aria-pressed', heading ? 'true' : 'false');
            }
        }

        function updateEmptyState() {
            var empty = (surface.textContent || '').replace(/\u00A0/g, ' ').trim() === '';
            surface.setAttribute('data-empty', empty ? 'true' : 'false');
        }

        function syncToTextarea() {
            if (editor.sourceMode) {
                return;
            }

            updateEmptyState();
            var value = serializeSurface(surface, format);

            if (textarea.value !== value) {
                textarea.value = value;
                textarea.dispatchEvent(new Event('input', {bubbles: true}));
            }

            if (editor.error) {
                editor.error.hidden = true;
            }
        }

        function exec(commandName, value) {
            surface.focus();

            try {
                document.execCommand('styleWithCSS', false, false);
            } catch (error) {
                // Старый браузер без styleWithCSS — команда всё равно попробует отработать.
            }

            var ok = false;

            try {
                ok = document.execCommand(commandName, false, value === undefined ? null : value);
            } catch (error) {
                return false;
            }

            syncToTextarea();
            updateState();

            return ok;
        }

        function toggleHeading() {
            surface.focus();
            var selection = window.getSelection();

            if (!selection || selection.rangeCount === 0 || !surface.contains(selection.anchorNode)) {
                return;
            }

            var block = closestBlock(selection.anchorNode, surface);

            if (!block) {
                return;
            }

            var isHeading = block.tagName === 'H2' || block.tagName === 'H3';
            var replacement = document.createElement(isHeading ? 'p' : 'h2');

            while (block.firstChild) {
                replacement.appendChild(block.firstChild);
            }

            if (!replacement.firstChild) {
                replacement.appendChild(document.createElement('br'));
            }

            block.parentNode.replaceChild(replacement, block);
            placeCaretAtEnd(replacement);
            syncToTextarea();
            updateState();
        }

        function insertNbsp() {
            surface.focus();

            if (!exec('insertText', '\u00A0')) {
                var current = currentRange(surface);

                if (!current) {
                    return;
                }

                current.range.deleteContents();
                current.range.insertNode(document.createTextNode('\u00A0'));
                current.range.collapse(false);
                current.selection.removeAllRanges();
                current.selection.addRange(current.range);
                syncToTextarea();
            }
        }

        function addButton(key, label, title, handler, className, pressed) {
            var button = createButton(label, title, handler, className, pressed);
            button.setAttribute('data-cms-text-editor-action', key);
            editor.buttons[key] = button;
            toolbar.appendChild(button);

            return button;
        }

        function addSeparator() {
            var separator = document.createElement('span');
            separator.className = 'cms-text-editor-sep';
            separator.setAttribute('data-cms-text-editor-sep', '');
            separator.setAttribute('aria-hidden', 'true');
            toolbar.appendChild(separator);
        }

        addButton('bold', 'B', 'Полужирный', function () { exec('bold'); }, 'cms-text-editor-btn-bold', false);
        addButton('italic', 'I', 'Курсив', function () { exec('italic'); }, 'cms-text-editor-btn-italic', false);
        addButton('underline', 'U', 'Подчёркнутый', function () { exec('underline'); }, 'cms-text-editor-btn-underline', false);

        if (format === 'news') {
            addButton('heading', 'H2', 'Заголовок абзаца', toggleHeading, 'cms-text-editor-btn-heading', false);
        }

        addButton('nbsp', '␣', 'Неразрывный пробел', insertNbsp, 'cms-text-editor-btn-nbsp', undefined);
        addSeparator();
        addButton('undo', '↶', 'Отменить', function () { exec('undo'); }, 'cms-text-editor-btn-undo', undefined);
        addButton('redo', '↷', 'Повторить', function () { exec('redo'); }, 'cms-text-editor-btn-redo', undefined);
        addSeparator();
        addButton('clear', 'Очистить', 'Очистить форматирование', function () { exec('removeFormat'); }, 'cms-text-editor-btn-text', undefined);

        var sourceButton = addButton(
            'source',
            'Исходный текст',
            'Показать исходный текст',
            function () {
                setSourceMode(!editor.sourceMode);
            },
            'cms-text-editor-btn-text cms-text-editor-btn-source',
            false
        );
        sourceButton.title = 'Переключить визуальный режим и исходный текст';

        var error = document.createElement('p');
        error.className = 'cms-text-editor-error';
        error.setAttribute('data-cms-text-editor-error', '');
        error.setAttribute('role', 'alert');
        error.hidden = true;
        error.textContent = 'Заполните поле.';
        editor.error = error;

        textarea.classList.add('cms-text-editor-source');
        textarea.setAttribute('data-cms-text-editor-source', '');
        textarea.hidden = true;

        if (editor.required) {
            textarea.removeAttribute('required');
            surface.setAttribute('aria-required', 'true');
        }

        var parent = textarea.parentNode;

        if (parent) {
            parent.insertBefore(wrapper, textarea);
        }

        wrapper.appendChild(toolbar);
        wrapper.appendChild(surface);
        wrapper.appendChild(textarea);
        wrapper.appendChild(error);

        if (label) {
            label.addEventListener('click', function (event) {
                if (event.defaultPrevented || event.target === textarea) {
                    return;
                }

                if (event.target.closest && event.target.closest('[data-cms-text-editor-toolbar]')) {
                    return;
                }

                event.preventDefault();

                if (editor.sourceMode) {
                    textarea.focus();
                } else {
                    surface.focus();
                }
            });
        }

        function setSourceMode(showSource) {
            if (showSource) {
                syncToTextarea();
                editor.sourceMode = true;
                surface.hidden = true;
                textarea.hidden = false;
                sourceButton.textContent = 'Визуально';
                sourceButton.setAttribute('aria-pressed', 'true');
                textarea.focus();
            } else {
                editor.sourceMode = false;
                textarea.hidden = true;
                surface.hidden = false;
                sourceButton.textContent = 'Исходный текст';
                sourceButton.setAttribute('aria-pressed', 'false');
                renderVisual(surface, textarea.value, format);
                surface.focus();
            }
        }

        wrapper.addEventListener('click', function (event) {
            event.stopPropagation();
        });

        surface.addEventListener('input', syncToTextarea);
        surface.addEventListener('keyup', updateState);
        surface.addEventListener('mouseup', updateState);
        surface.addEventListener('focus', function () {
            activeSurface = surface;
            updateState();
        });
        surface.addEventListener('blur', syncToTextarea);

        function insertLineBreak() {
            var current = currentRange(surface);

            if (!current) {
                return;
            }

            current.range.deleteContents();
            var br = document.createElement('br');
            current.range.insertNode(br);
            current.range.setStartAfter(br);
            current.range.collapse(true);
            current.selection.removeAllRanges();
            current.selection.addRange(current.range);
        }

        surface.addEventListener('keydown', function (event) {
            if (event.key === 'Enter' && event.shiftKey && !event.isComposing) {
                event.preventDefault();

                if (!exec('insertLineBreak')) {
                    insertLineBreak();
                    syncToTextarea();
                    updateState();
                }

                return;
            }

            if (event.key === 'Enter' && !event.shiftKey && !event.isComposing) {
                event.preventDefault();

                var current = currentRange(surface);

                if (!current) {
                    return;
                }

                var block = closestBlock(current.range.startContainer, surface);

                if (!block) {
                    block = document.createElement('p');
                    block.appendChild(document.createElement('br'));
                    surface.appendChild(block);
                    placeCaretAtEnd(block);
                    syncToTextarea();

                    return;
                }

                var range = current.range;
                range.deleteContents();

                var after = document.createRange();

                try {
                    after.setStart(range.endContainer, range.endOffset);
                    after.setEnd(block, block.childNodes.length);
                } catch (error) {
                    return;
                }

                var fragment = after.extractContents();
                var nextBlock = document.createElement('p');
                nextBlock.appendChild(fragment);

                if (!nextBlock.firstChild || (nextBlock.textContent === '' && !nextBlock.querySelector('br'))) {
                    nextBlock.innerHTML = '';
                    nextBlock.appendChild(document.createElement('br'));
                }

                block.parentNode.insertBefore(nextBlock, block.nextSibling);

                if (!block.firstChild || (block.textContent === '' && !block.querySelector('br'))) {
                    block.innerHTML = '';
                    block.appendChild(document.createElement('br'));
                }

                var caret = document.createRange();
                caret.setStart(nextBlock, 0);
                caret.collapse(true);
                current.selection.removeAllRanges();
                current.selection.addRange(caret);
                syncToTextarea();
                updateState();
            }
        });

        surface.addEventListener('paste', function (event) {
            var clipboard = event.clipboardData || window.clipboardData;

            if (!clipboard) {
                return;
            }

            var text = clipboard.getData('text/plain');

            if (!text) {
                return;
            }

            event.preventDefault();
            // Вставка только простым текстом: чужую разметку из буфера не переносим.
            // Многострочный текст вставляет команда браузера, а сериализация сама собирает
            // получившиеся блоки обратно в абзацы.
            var normalized = text.replace(/\r\n?/g, '\n');

            if (normalized.indexOf('\n') === -1) {
                exec('insertText', normalized);

                return;
            }

            var current = currentRange(surface);

            if (!current) {
                return;
            }

            current.range.deleteContents();
            var lines = normalized.split('\n');
            var fragment = document.createDocumentFragment();
            var lastNode = null;

            for (var i = 0; i < lines.length; i++) {
                if (i > 0) {
                    lastNode = document.createElement('br');
                    fragment.appendChild(lastNode);
                }

                if (lines[i] !== '') {
                    lastNode = document.createTextNode(lines[i]);
                    fragment.appendChild(lastNode);
                }
            }

            current.range.insertNode(fragment);

            if (lastNode) {
                var afterNode = document.createRange();
                afterNode.setStartAfter(lastNode);
                afterNode.collapse(true);
                current.selection.removeAllRanges();
                current.selection.addRange(afterNode);
            }

            syncToTextarea();
            updateState();
        });

        textarea.addEventListener('input', function () {
            if (editor.sourceMode && editor.error) {
                editor.error.hidden = true;
            }
        });

        document.addEventListener('selectionchange', function () {
            if (activeSurface === surface) {
                updateState();
            }
        });

        if (textarea.form) {
            textarea.form.addEventListener('submit', function (event) {
                syncToTextarea();

                if (editor.required && textarea.value.trim() === '') {
                    event.preventDefault();
                    editor.error.hidden = false;

                    if (editor.sourceMode) {
                        textarea.focus();
                    } else {
                        surface.focus();
                    }
                }
            });
        }

        renderVisual(surface, textarea.value, format);
        updateEmptyState();
    }

    function upgrade(node) {
        if (!node || node.nodeType !== 1) {
            return;
        }

        var list = [];

        if (node.matches && node.matches('textarea[data-text-editor]')) {
            list.push(node);
        }

        if (node.querySelectorAll) {
            list = list.concat(Array.prototype.slice.call(node.querySelectorAll('textarea[data-text-editor]')));
        }

        list.forEach(function (textarea) {
            if (initialized.has(textarea)) {
                return;
            }

            var stale = textarea.closest ? textarea.closest('[data-cms-text-editor]') : null;

            if (stale && stale.parentNode) {
                stale.parentNode.insertBefore(textarea, stale);
                stale.parentNode.removeChild(stale);
            }

            textarea.removeAttribute('data-editor-ready');
            initEditor(textarea);
        });
    }

    function boot() {
        Array.prototype.forEach.call(document.querySelectorAll('textarea[data-text-editor]'), function (textarea) {
            if (!initialized.has(textarea)) {
                initEditor(textarea);
            }
        });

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

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', boot);
    } else {
        boot();
    }
})();
