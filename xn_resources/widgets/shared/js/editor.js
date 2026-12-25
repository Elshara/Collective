/**
 * Turns text boxes into editors: <textarea data-editor="settings">, see XG_EditorHelper.
 *
 * The text box stays the field of the form; it gets the text of the editor after every change. Texts are stored as the
 * network has always stored them: line breaks are line breaks, everything else is HTML. People without scripts can edit
 * the same texts, and old posts look as before. Texts with the setting "isHtml" are HTML throughout.
 */
(function () {
    'use strict';

    var data = document.getElementById('xg_editor_data');
    if (! data || ! document.execCommand || ! window.DOMParser) { return; }
    data = JSON.parse(data.textContent);
    var texts = data.texts;

    var INLINE = words('a abbr b bdi bdo big br cite code del dfn em font i img ins kbd mark q s samp small span strike strong sub sup time tt u var wbr');
    var BLOCKS = words('address article blockquote caption center col colgroup dd div dl dt figcaption figure footer h1 h2 h3 h4 h5 h6 header hr li ol p pre section table tbody td tfoot th thead tr ul');
    var EMPTY = words('br col hr img wbr');
    // The same elements as XG_BLOCK_LEVEL_ELEMENT_PATTERN: lines with one of them get no additional line break
    var HAS_BLOCK = /<.?(?:object|embed|param|applet|iframe|script|br|address|blockquote|center|dir|div|dl|fieldset|form|h1|h2|h3|h4|h5|h6|hr|isindex|menu|noframes|noscript|ol|p|pre|table|ul|dd|dt|frameset|li|tbody|td|tfoot|th|thead|tr)\b/i;
    var EMBED_CODE = /^\s*<(iframe|object|embed|script|video|audio|blockquote)\b[\s\S]*>\s*$/i;

    function words(text) { return text.split(' ').reduce(function (list, word) { list[word] = true; return list; }, {}); }
    function nameOf(node) { return node.nodeType === 1 ? node.localName : ''; }
    function isBlock(node) { return BLOCKS[nameOf(node)] === true; }
    function escape(text) { return text.replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/\u00a0/g, '&nbsp;'); }
    function escapeAttribute(text) { return escape(text).replace(/"/g, '&quot;'); }
    function isAddress(text) { return /^(https?:\/\/|www\.)[^\s<>"]+$/i.test(text.trim()); }
    function completeAddress(text) {
        text = text.trim();
        if (/^[a-z][a-z0-9+.-]*:/i.test(text)) { return /^(https?|mailto|tel):/i.test(text) ? text : ''; }
        if (/^[^\s@\/]+@[^\s@\/]+\.[a-z]{2,}$/i.test(text)) { return 'mailto:' + text; }
        return text === '' || /^[\/#?]/.test(text) ? text : 'https://' + text;
    }

    function make(name, attributes, contents) {
        var element = document.createElement(name);
        Object.keys(attributes || {}).forEach(function (key) {
            if (attributes[key] === true) { element.setAttribute(key, ''); } else if (attributes[key] !== false && attributes[key] != null) { element.setAttribute(key, attributes[key]); }
        });
        [].concat(contents || []).forEach(function (part) { element.append(part); });
        return element;
    }

    // Reading a stored text ------------------------------------------------------------------------

    // The styles that people have written themselves. Browsers add others while somebody types: those are not stored
    var knownStyles = {};

    /** Returns the text as elements that can be edited. */
    function read(text, isHtml) {
        if (! isHtml) { text = text.split(/\r?\n/).map(function (line) { return HAS_BLOCK.test(line) ? line : line + '<br>'; }).join('\n').replace(/(?:<br>|\s)+$/, ''); }
        // Scripts in a document made by a parser never run
        var body = new DOMParser().parseFromString('<body>' + text, 'text/html').body;
        protect(body);
        makeParagraphs(body);
        tidySpaces(body);
        var fragment = document.createDocumentFragment();
        while (body.firstChild) { fragment.append(document.adoptNode(body.firstChild)); }
        return fragment;
    }

    /** Replaces everything that cannot be edited here, such as players, with a label that remembers the code. */
    function protect(parent) {
        Array.from(parent.childNodes).forEach(function (node) {
            if (node.nodeType === 3) { return; }
            if (node.nodeType !== 1) { node.remove(); return; }
            if (! INLINE[node.localName] && ! BLOCKS[node.localName]) { node.replaceWith(island(node.outerHTML)); return; }
            if (node.getAttribute('style')) { knownStyles[node.getAttribute('style')] = true; }
            Array.from(node.attributes).forEach(function (attribute) {
                if (/^on/i.test(attribute.name) || /^(href|src)$/i.test(attribute.name) && /^\s*(javascript|vbscript|data):/i.test(attribute.value)) { node.removeAttribute(attribute.name); }
            });
            protect(node);
        });
    }

    /** Spaces and line breaks in the code are one space. The editor shows spaces as they are typed, so that browsers need no hard spaces. */
    function tidySpaces(parent) {
        Array.from(parent.childNodes).forEach(function (node) {
            if (node.nodeType === 1) { if (node.localName !== 'pre' && ! node.classList.contains('xg_editor_island')) { tidySpaces(node); } return; }
            var text = node.data.replace(/[ \t\r\n\f]+/g, ' ');
            // Players have a line of their own: this break stays one
            if (/^[ \t]*\r?\n/.test(node.data) && node.previousSibling && node.previousSibling.nodeType === 1 && node.previousSibling.classList.contains('xg_editor_island')) { text = text.replace(/^ /, '\n'); }
            else if (! node.previousSibling || nameOf(node.previousSibling) === 'br' || isBlock(node.previousSibling)) { text = text.replace(/^ /, ''); }
            if (! node.nextSibling || nameOf(node.nextSibling) === 'br' || isBlock(node.nextSibling)) { text = text.replace(/ $/, ''); }
            if (text) { node.data = text; } else { node.remove(); }
        });
    }

    function island(html) {
        var address = /\b(?:src|data|href|value)\s*=\s*["']?(?:https?:)?\/\/([^\/"'\s>?]+)/i.exec(html);
        return make('span', {'class': 'xg_editor_island', contenteditable: 'false', 'data-html': html}, texts.embedded + (address ? ': ' + address[1].replace(/^www\./, '') : ''));
    }

    /** Puts loose text into paragraphs. Two line breaks end a paragraph, further ones are empty paragraphs. */
    function makeParagraphs(root) {
        var paragraph = null, lastBreak = null;
        function finish() { if (paragraph) { trimEnd(paragraph); if (! paragraph.firstChild) { paragraph.append(document.createElement('br')); } } paragraph = lastBreak = null; }
        Array.from(root.childNodes).forEach(function (node) {
            if (isBlock(node)) { finish(); return; }
            var isSpace = node.nodeType === 3 && ! /[^\s]/.test(node.data.replace(/\u00a0/g, 'x')), isBreak = nameOf(node) === 'br';
            if (isSpace && ! paragraph) { node.remove(); return; }
            if (! paragraph) { paragraph = document.createElement('p'); root.insertBefore(paragraph, node); if (isBreak) { paragraph.append(node); finish(); return; } }
            paragraph.append(node);
            if (isBreak && lastBreak) { finish(); } else if (isBreak) { lastBreak = node; } else if (! isSpace) { lastBreak = null; }
        });
        finish();
    }

    function trimEnd(element) {
        for (var last = element.lastChild; last && (nameOf(last) === 'br' || last.nodeType === 3 && ! last.data.replace(/\u00a0/g, 'x').trim()); last = element.lastChild) { last.remove(); }
    }

    // Writing the text -----------------------------------------------------------------------------

    function isEmpty(root) {
        return ! root.textContent.replace(/[\s\u00a0\u200b\ufeff]/g, '') && ! root.querySelector('img, hr, table, .xg_editor_island');
    }

    function write(root, isHtml) {
        if (isEmpty(root)) { return ''; }
        var parts = [];
        collect(root, parts);
        var text = '';
        parts.forEach(function (part, i) {
            if (isHtml) { text += part.isPlain ? '<p>' + (part.html || '<br>') + '</p>\n' : part.html + '\n'; return; }
            if (! part.isPlain) { text += part.html + '\n'; return; }
            var next = parts[i + 1];
            text += part.html + (! part.html || next && ! next.isPlain ? '\n' : '\n\n');
        });
        return text.replace(/^\n+|\s+$/g, '');

        function collect(parent, parts) {
            var loose = null;
            Array.from(parent.childNodes).forEach(function (node) {
                if (! isBlock(node)) {
                    if (node.nodeType === 3 && ! node.data.trim() && ! loose) { return; }
                    if (! loose) { loose = {isPlain: true, nodes: []}; parts.push(loose); }
                    loose.nodes.push(node);
                    return;
                }
                loose = null;
                var name = nameOf(node), isPlain = (name === 'p' || name === 'div') && ! attributesOf(node);
                if ((name === 'p' || name === 'div') && Array.from(node.childNodes).some(isBlock)) { collect(node, parts); return; }
                parts.push(isPlain ? {isPlain: true, nodes: Array.from(node.childNodes)} : {isPlain: false, html: htmlOf(node, true)});
            });
            parts.forEach(function (part) {
                if (! part.nodes) { return; }
                part.html = part.nodes.map(function (node) { return htmlOf(node, isHtml); }).join('').replace(/^[ \n]+|[ \n]+$/g, '').replace(/ *\n */g, '\n').replace(/(?:<br>)+$/, '');
                part.nodes = null;
            });
        }
    }

    /** Returns the HTML of a node. Line breaks become <br> within blocks, and line breaks in paragraphs of plain text. */
    function htmlOf(node, isInBlock, isPreformatted) {
        if (node.nodeType === 3) {
            var text = node.data.replace(/[\u200b\ufeff]/g, '');
            return isInBlock ? escape(text).replace(/\n/g, isPreformatted ? '\n' : '<br>') : escape(text);
        }
        if (node.nodeType !== 1) { return ''; }
        if (node.classList.contains('xg_editor_island')) { return node.getAttribute('data-html').replace(/\s*\n\s*/g, ' '); }
        var name = node.localName === 'strike' ? 's' : node.localName;
        if (name === 'br') { return isInBlock ? '<br>' : '\n'; }
        var attributes = attributesOf(node);
        if (EMPTY[name]) { return '<' + name + attributes + '>'; }
        var children = Array.from(node.childNodes), isLast = isBlock(node);
        // Browsers end blocks with a line break that is not visible
        if (isLast && children.length > 1 && nameOf(children[children.length - 1]) === 'br') { children.pop(); }
        var html = children.map(function (child) { return htmlOf(child, isInBlock || isLast, isPreformatted || name === 'pre'); }).join('');
        if ((name === 'span' || name === 'font') && ! attributes || ! html && ! isLast && ! node.id) { return html; }
        return '<' + name + attributes + '>' + html + '</' + name + '>';
    }

    function attributesOf(node) {
        return Array.from(node.attributes).map(function (attribute) {
            if (attribute.name === 'style' && ! knownStyles[attribute.value]) {
                var style = (attribute.value.match(/(?:^|;)\s*(?:text-align|float)\s*:[^;]+/gi) || []).map(function (part) { return part.replace(/^[;\s]+/, ''); }).join('; ');
                return style && ' style="' + escapeAttribute(style) + '"';
            }
            if (attribute.name === 'contenteditable' || attribute.name === 'data-html' || attribute.name === 'class' && ! attribute.value || attribute.name === 'style' && ! attribute.value.trim()) { return ''; }
            return ' ' + attribute.name + '="' + escapeAttribute(attribute.value) + '"';
        }).join('');
    }

    // Pasting --------------------------------------------------------------------------------------

    /** Keeps the structure of a copied text, but not its look: word processors add a lot of formatting. */
    function cleanCopy(html) {
        var body = new DOMParser().parseFromString(html, 'text/html').body;
        var kept = words('a b blockquote br code del em h2 h3 h4 hr i img li ol p pre s strong sub sup table tbody td th thead tr u ul');
        var renamed = {h1: 'h2', h5: 'h4', h6: 'h4', div: 'p', strike: 's', section: 'p', article: 'p'};
        var dropped = words('script style meta link title head noscript template button input select textarea svg iframe object embed video audio form');
        function clean(node) {
            if (node.nodeType === 3) { return escape(node.data.replace(/[ \t\r\n\f]+/g, ' ')); }
            if (node.nodeType !== 1 || dropped[node.localName]) { return ''; }
            var inner = Array.from(node.childNodes).map(clean).join(''), name = renamed[node.localName] || node.localName, attributes = '';
            if (name === 'span' || name === 'font' || name === 'b' && /font-weight:\s*normal/i.test(node.getAttribute('style') || '')) {
                var style = node.getAttribute('style') || '';
                if (/font-weight:\s*(bold|[6-9]00)/i.test(style) && inner.trim()) { inner = '<b>' + inner + '</b>'; }
                if (/font-style:\s*italic/i.test(style) && inner.trim()) { inner = '<i>' + inner + '</i>'; }
                return inner;
            }
            if (! kept[name]) { return inner; }
            if (name === 'p' && /<(p|ul|ol|table|blockquote|h[2-4]|pre)\b/.test(inner)) { return inner; }
            if (name === 'a') { var href = completeAddress(node.getAttribute('href') || ''); if (! href || ! inner.trim()) { return inner; } attributes = ' href="' + escapeAttribute(href) + '"'; }
            if (name === 'img') { var src = node.getAttribute('src') || ''; if (! /^https?:/i.test(src)) { return ''; } attributes = ' src="' + escapeAttribute(src) + '" alt="' + escapeAttribute(node.getAttribute('alt') || '') + '"'; }
            if (EMPTY[name]) { return '<' + name + attributes + '>'; }
            return inner.trim() || name === 'td' || name === 'th' ? '<' + name + attributes + '>' + inner + '</' + name + '>' : '';
        }
        return Array.from(body.childNodes).map(clean).join('').trim();
    }

    // The editor -----------------------------------------------------------------------------------

    var ICONS = {
        link: 'M10 14a4 4 0 0 0 6 .4l3-3a4 4 0 0 0-5.700-5.700l-1.500 1.500M14 10a4 4 0 0 0-6-.4l-3 3a4 4 0 0 0 5.700 5.700l1.500-1.500',
        image: 'M4 5h16v14H4zM4 16l5-5 4 4 3-3 4 4M15.500 9.500h.01',
        embed: 'M4 5h16v14H4zM10 9l5 3-5 3z',
        file: 'M20 11l-8.500 8.500a5 5 0 0 1-7-7L13 4a3.300 3.300 0 0 1 4.700 4.700l-8.500 8.500a1.600 1.600 0 0 1-2.300-2.300L14 8',
        bullets: 'M9 6h11M9 12h11M9 18h11M4.500 6h.01M4.500 12h.01M4.500 18h.01',
        numbers: 'M10 6h10M10 12h10M10 18h10M4 4l1.500-.7V8M4 14.500c0-2 3-2 3-.3 0 1.300-3 2.300-3 3.800h3',
        quote: 'M10 7H5v5h4c0 3-1.500 4-3.500 4.500M19 7h-5v5h4c0 3-1.500 4-3.500 4.500',
        left: 'M4 6h16M4 10h10M4 14h16M4 18h10', center: 'M4 6h16M7 10h10M4 14h16M7 18h10', right: 'M4 6h16M10 10h10M4 14h16M10 18h10',
        line: 'M4 12h16', clear: 'M6 5h12M12 5l-2 14M5 20l14-14', source: 'M8 7l-5 5 5 5M16 7l5 5-5 5'
    };
    var LETTERS = {bold: ['b', 'B'], italic: ['i', 'I'], strike: ['s', 'S'], heading: ['span', 'H2'], subheading: ['span', 'H3']};

    function icon(name) {
        if (LETTERS[name]) { return make(LETTERS[name][0], {'aria-hidden': 'true'}, LETTERS[name][1]); }
        var holder = document.createElement('span');
        holder.innerHTML = '<svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="' + ICONS[name] + '"/></svg>';
        return holder.firstChild;
    }

    function Editor(field) {
        var self = this, settings = JSON.parse(field.getAttribute('data-editor') || '{}');
        this.field = field;
        this.settings = settings;
        this.isRequired = field.required;
        this.panel = null;
        this.range = null;
        field.required = false;
        field.editor = this;

        var label = field.labels && field.labels[0];
        this.text = make('div', {'class': 'xg_editor_text', contenteditable: 'true', role: 'textbox', 'aria-multiline': 'true', 'aria-label': label ? label.textContent.trim() : field.getAttribute('aria-label') || field.getAttribute('placeholder') || texts.tools, 'aria-required': this.isRequired && 'true', 'data-placeholder': field.getAttribute('placeholder') || '', lang: field.lang || null});
        this.text.style.minHeight = Math.max(3, field.rows || 4) * 1.500 + 'em';
        if (label) { label.addEventListener('click', function (event) { event.preventDefault(); self.focus(); }); }

        var names = ['bold', 'italic', 'strike'];
        if (settings.isPage) { names.push('heading', 'subheading'); }
        names.push('link', 'image', 'embed');
        if (settings.withFiles) { names.push('file'); }
        names.push('bullets', 'numbers', 'quote');
        if (settings.isPage) { names.push('left', 'center', 'right', 'line', 'clear'); }
        names.push('source');
        this.buttons = {};
        this.tools = make('div', {'class': 'xg_editor_tools', role: 'toolbar', 'aria-label': texts.tools}, names.map(function (name, i) {
            var button = make('button', {type: 'button', title: texts[name], 'aria-label': texts[name], tabindex: i ? '-1' : '0', 'data-tool': name}, icon(name));
            self.buttons[name] = button;
            return button;
        }));
        this.element = make('div', {'class': 'xg_editor' + (settings.isPage ? ' is-page' : '')}, [this.tools, this.text]);
        field.before(this.element);
        this.element.append(field);
        this.load();

        // The selection has to stay where it is
        this.tools.addEventListener('mousedown', function (event) { event.preventDefault(); });
        this.tools.addEventListener('click', function (event) { var button = event.target.closest('button'); if (button) { self.use(button.getAttribute('data-tool')); } });
        this.tools.addEventListener('keydown', function (event) { self.moveInTools(event); });
        this.text.addEventListener('input', function () { self.store(); });
        this.text.addEventListener('paste', function (event) { self.paste(event); });
        this.text.addEventListener('drop', function (event) { self.drop(event); });
        this.text.addEventListener('dragover', function (event) { if (event.dataTransfer && Array.from(event.dataTransfer.types).indexOf('Files') >= 0) { event.preventDefault(); } });
        this.text.addEventListener('keydown', function (event) { self.keys(event); });
        this.text.addEventListener('click', function (event) { if (nameOf(event.target) === 'img') { self.askAboutPicture(event.target); } });
        this.text.addEventListener('focus', function () { document.execCommand('defaultParagraphSeparator', false, 'p'); document.execCommand('styleWithCSS', false, false); });
        this.field.addEventListener('input', function () { self.isChanged = true; });
        if (field.form) { field.form.addEventListener('reset', function () { setTimeout(function () { self.load(); }); }); }
    }

    Editor.prototype = {

        /** Shows the text of the field. */
        load: function () {
            this.text.textContent = '';
            this.text.append(read(this.field.value, this.settings.isHtml));
            if (! this.text.firstChild) { this.text.append(make('p', {}, make('br'))); }
            this.isChanged = false;
            this.showSource(false);
            this.mark();
        },

        /** Puts the text into the field. */
        store: function () {
            if (this.isSource) { return; }
            this.field.value = write(this.text, this.settings.isHtml);
            this.isChanged = true;
            this.element.classList.remove('is-wrong');
            this.mark();
        },

        mark: function () { this.text.classList.toggle('is-empty', isEmpty(this.text) && this.text.children.length < 2); },

        focus: function () {
            if (this.isSource) { this.field.focus(); return; }
            this.text.focus();
        },

        showSource: function (isSource) {
            this.isSource = isSource;
            this.text.hidden = isSource;
            this.field.hidden = ! isSource;
            Object.keys(this.buttons).forEach(function (name) { this.buttons[name].disabled = isSource && name !== 'source'; }, this);
            this.buttons.source.setAttribute('aria-pressed', String(isSource));
        },

        // Tools

        use: function (name) {
            if (name === 'source') {
                this.closePanel();
                if (this.isSource) { var isChanged = this.isChanged; this.load(); this.isChanged = isChanged; } else { this.showSource(true); }
                this.focus();
                return;
            }
            this.text.focus();
            var commands = {bold: 'bold', italic: 'italic', strike: 'strikeThrough', bullets: 'insertUnorderedList', numbers: 'insertOrderedList', left: 'justifyLeft', center: 'justifyCenter', right: 'justifyRight', line: 'insertHorizontalRule'};
            if (commands[name]) { this.run(commands[name]); }
            else if (name === 'heading' || name === 'subheading') { var tag = name === 'heading' ? 'h2' : 'h3'; this.run('formatBlock', this.around(tag) ? '<p>' : '<' + tag + '>'); }
            else if (name === 'quote') { if (this.around('blockquote')) { this.run('outdent'); } else { this.run('formatBlock', '<blockquote>'); } }
            else if (name === 'clear') { this.run('removeFormat'); this.run('unlink'); this.run('formatBlock', '<p>'); }
            else if (name === 'link') { this.askForLink(); }
            else if (name === 'image') { this.askForPicture(); }
            else if (name === 'embed') { this.askForEmbed(); }
            else if (name === 'file') { this.askForFile(); }
        },

        run: function (command, value) {
            document.execCommand(command, false, value || null);
            this.store();
            this.showState();
        },

        /** Returns the element with the given name around the selection, if any. */
        around: function (name) {
            var selection = window.getSelection(), node = selection.rangeCount ? selection.getRangeAt(0).startContainer : null;
            for (; node && node !== this.text; node = node.parentNode) { if (nameOf(node) === name) { return this.text.contains(node) ? node : null; } }
            return null;
        },

        showState: function () {
            var self = this, states = {bold: 'bold', italic: 'italic', strike: 'strikeThrough', bullets: 'insertUnorderedList', numbers: 'insertOrderedList', center: 'justifyCenter', right: 'justifyRight'};
            Object.keys(states).forEach(function (name) { if (self.buttons[name]) { self.buttons[name].setAttribute('aria-pressed', String(document.queryCommandState(states[name]))); } });
            [['heading', 'h2'], ['subheading', 'h3'], ['quote', 'blockquote'], ['link', 'a']].forEach(function (pair) { if (self.buttons[pair[0]]) { self.buttons[pair[0]].setAttribute('aria-pressed', String(!! self.around(pair[1]))); } });
        },

        moveInTools: function (event) {
            var buttons = Array.from(this.tools.children), i = buttons.indexOf(document.activeElement), next = {ArrowRight: i + 1, ArrowLeft: i - 1, Home: 0, End: buttons.length - 1}[event.key];
            if (next === undefined || i < 0) { return; }
            event.preventDefault();
            next = (next + buttons.length) % buttons.length;
            buttons.forEach(function (button, n) { button.tabIndex = n === next ? 0 : -1; });
            buttons[next].focus();
        },

        keys: function (event) {
            if ((event.ctrlKey || event.metaKey) && ! event.altKey && event.key.toLowerCase() === 'k') { event.preventDefault(); this.askForLink(); }
            // A line break in a heading or a quotation: Enter on an empty line leaves the quotation
            if (event.key === 'Enter' && ! event.shiftKey) {
                var quote = this.around('blockquote'), selection = window.getSelection();
                if (quote && selection.isCollapsed) {
                    var block = selection.anchorNode;
                    while (block !== quote && ! isBlock(block)) { block = block.parentNode; }
                    if (block !== quote && isEmpty(block)) { event.preventDefault(); this.run('outdent'); }
                }
            }
        },

        // Panels for links, pictures and files

        rememberSelection: function () {
            var selection = window.getSelection();
            if (selection.rangeCount && this.text.contains(selection.getRangeAt(0).commonAncestorContainer)) { this.range = selection.getRangeAt(0).cloneRange(); }
        },

        restoreSelection: function () {
            this.text.focus();
            var selection = window.getSelection();
            selection.removeAllRanges();
            if (! this.range || ! this.text.contains(this.range.commonAncestorContainer)) {
                this.range = document.createRange();
                this.range.selectNodeContents(this.text);
                this.range.collapse(false);
            }
            selection.addRange(this.range);
        },

        /** Shows fields below the tools. onOk gets the panel and returns false to keep it open. */
        openPanel: function (fields, onOk, onRemove) {
            var self = this;
            this.closePanel();
            this.rememberSelection();
            var ok = make('button', {type: 'button', 'class': 'button button-primary'}, texts.ok), cancel = make('button', {type: 'button', 'class': 'button'}, texts.cancel);
            var remove = onRemove ? make('button', {type: 'button', 'class': 'button'}, texts.remove) : '';
            this.message = make('span', {'class': 'xg_editor_message', role: 'status'});
            this.panel = make('div', {'class': 'xg_editor_panel', role: 'group'}, fields.concat([make('p', {'class': 'buttongroup'}, [this.message, ok, remove, cancel])]));
            this.tools.after(this.panel);
            function finish() { if (onOk.call(self, self.panel) !== false) { self.closePanel(true); } }
            ok.addEventListener('click', finish);
            cancel.addEventListener('click', function () { self.closePanel(true); });
            if (remove) { remove.addEventListener('click', function () { onRemove.call(self); self.closePanel(true); }); }
            this.panel.addEventListener('keydown', function (event) {
                if (event.key === 'Escape') { event.preventDefault(); event.stopPropagation(); self.closePanel(true); }
                if (event.key === 'Enter' && nameOf(event.target) === 'input') { event.preventDefault(); finish(); }
            });
            // These fields belong to the editor, not to the form
            this.panel.addEventListener('input', function (event) { event.stopPropagation(); });
            var first = this.panel.querySelector('input, select, textarea');
            if (first) { first.focus(); }
        },

        closePanel: function (isFinished) {
            if (! this.panel) { return; }
            this.panel.remove();
            this.panel = null;
            if (isFinished) { this.restoreSelection(); }
        },

        input: function (label, attributes) { return make('label', {}, [label, make(attributes.rows ? 'textarea' : 'input', Object.assign({'class': attributes.type === 'file' ? 'file' : 'textfield'}, attributes))]); },

        insert: function (html) {
            this.restoreSelection();
            this.run('insertHTML', html);
            this.rememberSelection();
        },

        askForLink: function () {
            var link = this.around('a');
            this.openPanel([this.input(texts.address, {type: 'text', inputmode: 'url', autocapitalize: 'none', spellcheck: 'false', placeholder: 'https://', value: link ? link.getAttribute('href') : ''})], function (panel) {
                var address = completeAddress(panel.querySelector('input').value);
                if (link) { if (address) { link.setAttribute('href', address); this.store(); } else { this.removeLink(link); } return; }
                if (! address) { return; }
                this.restoreSelection();
                if (window.getSelection().isCollapsed) { this.insert('<a href="' + escapeAttribute(address) + '">' + escape(address.replace(/^mailto:/, '')) + '</a> '); }
                else { this.run('createLink', address); this.rememberSelection(); }
            }, link && function () { this.removeLink(link); });
        },

        removeLink: function (link) {
            while (link.firstChild) { link.before(link.firstChild); }
            link.remove();
            this.store();
        },

        askForPicture: function () {
            this.openPanel([
                this.input(texts.pictureFile, {type: 'file', accept: 'image/jpeg,image/png,image/gif,image/webp,image/avif'}),
                this.input(texts.pictureAddress, {type: 'text', inputmode: 'url', placeholder: 'https://', autocapitalize: 'none', spellcheck: 'false', 'data-name': 'address'}),
                this.input(texts.description, {type: 'text', maxlength: '200', 'data-name': 'alt'})
            ], function (panel) {
                var file = panel.querySelector('input[type=file]').files[0], alt = panel.querySelector('[data-name=alt]').value.trim(), address = completeAddress(panel.querySelector('[data-name=address]').value);
                if (file) { this.addFile(file, alt); return false; }
                if (address) { this.insert('<img src="' + escapeAttribute(address) + '" alt="' + escapeAttribute(alt) + '">'); }
            });
        },

        askForFile: function () {
            this.openPanel([this.input(texts.file, {type: 'file'})], function (panel) {
                var file = panel.querySelector('input').files[0];
                if (file) { this.addFile(file, ''); return false; }
            });
        },

        askForEmbed: function () {
            this.openPanel([this.input(texts.embedCode, {rows: '3', autocapitalize: 'none', spellcheck: 'false'})], function (panel) {
                var code = panel.querySelector('textarea').value.trim();
                if (code) { this.insertCode(isAddress(code) ? '<iframe src="' + escapeAttribute(completeAddress(code)) + '"></iframe>' : code); }
            });
        },

        insertCode: function (code) { this.insert('<p>' + island(code).outerHTML + '</p><p><br></p>'); },

        /** Asks for the description, the size and the position of a picture in the text. */
        askAboutPicture: function (picture) {
            var float = picture.style.cssFloat || '', sizes = {small: 240, medium: 480, large: 1024}, width = picture.width || picture.naturalWidth;
            var size = width <= 300 ? 'small' : width <= 640 ? 'medium' : 'large';
            function choice(names, chosen) { return names.map(function (name) { return make('option', {value: name, selected: name === chosen}, texts[name]); }); }
            this.openPanel([
                this.input(texts.description, {type: 'text', maxlength: '200', value: picture.getAttribute('alt') || ''}),
                make('label', {}, [texts.size, make('select', {'data-name': 'size'}, choice(['small', 'medium', 'large'], size))]),
                make('label', {}, [texts.position, make('select', {'data-name': 'position'}, choice(['inText', 'left', 'right'], float || 'inText'))])
            ], function (panel) {
                picture.setAttribute('alt', panel.querySelector('input').value.trim());
                var position = panel.querySelector('[data-name=position]').value, chosen = panel.querySelector('[data-name=size]').value;
                picture.style.cssFloat = position === 'inText' ? '' : position;
                if (! picture.getAttribute('style')) { picture.removeAttribute('style'); }
                if (chosen !== size) { this.resize(picture, sizes[chosen]); }
                this.store();
            }, function () { picture.remove(); this.store(); });
        },

        resize: function (picture, width) {
            var ratio = picture.naturalHeight / picture.naturalWidth, address = new URL(picture.src, location.href);
            if (address.searchParams.has('width')) { address.searchParams.set('width', width); picture.src = address.href; }
            else { width = Math.min(width, picture.naturalWidth || width); }
            picture.setAttribute('width', width);
            if (ratio) { picture.setAttribute('height', Math.round(width * ratio)); } else { picture.removeAttribute('height'); }
        },

        // Files

        paste: function (event) {
            var clipboard = event.clipboardData;
            if (! clipboard) { return; }
            var files = Array.from(clipboard.files || []).filter(function (file) { return /^image\//.test(file.type); }), html = clipboard.getData('text/html'), text = clipboard.getData('text/plain');
            if (files.length && ! text) { event.preventDefault(); this.rememberSelection(); this.addFiles(files); return; }
            if (EMBED_CODE.test(text)) { event.preventDefault(); this.rememberSelection(); this.insertCode(text.trim()); return; }
            if (isAddress(text) && ! window.getSelection().isCollapsed) { event.preventDefault(); this.run('createLink', completeAddress(text)); return; }
            if (! html) { return; }
            event.preventDefault();
            this.run('insertHTML', cleanCopy(html));
        },

        drop: function (event) {
            var files = Array.from(event.dataTransfer && event.dataTransfer.files || []).filter(function (file) { return /^image\//.test(file.type); });
            if (! files.length) { return; }
            event.preventDefault();
            if (document.caretRangeFromPoint) { this.range = document.caretRangeFromPoint(event.clientX, event.clientY); }
            this.addFiles(files);
        },

        addFiles: async function (files) { for (var file of files) { await this.addFile(file, ''); } },

        /** Sends a file to the network and puts it into the text. */
        addFile: async function (file, alt) {
            if (! this.panel) { this.openPanel([], function () { }); }
            var self = this, panel = this.panel, message = this.message;
            panel.querySelectorAll('input, button').forEach(function (element) { element.disabled = true; });
            message.textContent = texts.uploading;
            try {
                await loadSender();
                var key = await window.xgUploads.send(file, data.parts, function (progress) { message.textContent = texts.uploading + ' ' + Math.round(progress * 100) + ' %'; });
                var form = new URLSearchParams({'uploaded[file]': key, 'uploadedName[file]': file.name});
                var answer = await (await fetch(data.upload, {method: 'POST', body: form, credentials: 'same-origin'})).json();
                if (answer.error || ! answer.url) { throw new Error(answer.error || texts.failed); }
                if (this.panel === panel) { this.closePanel(); }
                if (answer.width) {
                    var width = Math.min(answer.width, 1024);
                    self.insert('<img src="' + escapeAttribute(answer.url + (answer.width > 1024 ? (answer.url.indexOf('?') < 0 ? '?' : '&') + 'width=1024' : '')) + '" alt="' + escapeAttribute(alt) + '" width="' + width + '" height="' + Math.round(answer.height * width / answer.width) + '">');
                } else { self.insert('<a href="' + escapeAttribute(answer.url) + '">' + escape(answer.name) + '</a> '); }
            } catch (error) {
                message.textContent = error.code === 'tooLarge' ? texts.tooLarge : error.code || ! error.message ? texts.failed : error.message;
                panel.querySelectorAll('input, button').forEach(function (element) { element.disabled = false; });
            }
        },

        // Sending the form

        /** Returns what is wrong with the text, if anything. */
        problem: function () {
            if (! this.isSource) { this.field.value = write(this.text, this.settings.isHtml); }
            var length = this.field.value.length, largest = this.settings.maxLength || 0;
            if (this.isRequired && ! length) {
                // The browser knows how to say this in the language of the person
                this.field.required = true;
                var message = this.field.validationMessage;
                this.field.required = false;
                return message;
            }
            return largest && length > largest ? texts.tooLong.replace('{length}', length).replace('{maximum}', largest) : '';
        },

        showProblem: function (problem) {
            this.element.classList.add('is-wrong');
            this.closePanel();
            this.openPanel([], function () { });
            this.message.textContent = problem;
            this.focus();
        }
    };

    var sender = null;

    function loadSender() {
        if (window.xgUploads) { return Promise.resolve(); }
        return sender = sender || new Promise(function (resolve, reject) {
            var script = make('script', {src: data.sender});
            script.onload = resolve;
            script.onerror = function () { sender = null; reject(new Error('')); };
            document.head.append(script);
        });
    }

    // For the whole page ---------------------------------------------------------------------------

    var isLeaving = false;

    function editors(root) { return Array.from(root.querySelectorAll('textarea[data-editor]')).map(function (field) { return field.editor; }).filter(Boolean); }

    /** Makes the editors that can be seen. Those in closed parts of the page follow when the part is opened. */
    function prepare(root) {
        root.querySelectorAll('textarea[data-editor]').forEach(function (field) { if (! field.editor && field.offsetParent) { new Editor(field); } });
    }

    document.addEventListener('toggle', function (event) { if (event.target.open) { prepare(event.target); } }, true);
    document.addEventListener('xg-part', function (event) { prepare(event.target); });
    document.addEventListener('selectionchange', function () {
        var node = window.getSelection().anchorNode, element = node && (node.nodeType === 1 ? node : node.parentNode), text = element && element.closest && element.closest('.xg_editor_text');
        if (text) { text.parentNode.querySelector('textarea[data-editor]').editor.showState(); }
    });
    // Before everything else that looks at the form
    window.addEventListener('submit', function (event) {
        if (event.submitter && event.submitter.formNoValidate) { editors(event.target).forEach(function (editor) { editor.problem(); }); isLeaving = true; return; }
        for (var editor of editors(event.target)) {
            var problem = editor.problem();
            if (problem) { event.preventDefault(); event.stopImmediatePropagation(); editor.showProblem(problem); return; }
        }
        isLeaving = true;
        setTimeout(function () { isLeaving = ! event.defaultPrevented; });
    }, true);
    window.addEventListener('pageshow', function () { isLeaving = false; });
    window.addEventListener('beforeunload', function (event) {
        if (! isLeaving && editors(document).some(function (editor) { return editor.isChanged && editor.field.value !== editor.field.defaultValue; })) { event.preventDefault(); event.returnValue = ''; }
    });

    // "Reply with a quotation": <a href="…" data-quote="ID of the element with the text" data-quote-heading="HTML">
    document.addEventListener('click', function (event) {
        var link = event.target.closest && event.target.closest('a[data-quote]'), field = document.querySelector('textarea[data-editor][data-quote-target]');
        if (! link || ! field || event.ctrlKey || event.metaKey || event.shiftKey) { return; }
        var source = document.getElementById(link.getAttribute('data-quote')), details = field.closest('details');
        if (! source) { return; }
        event.preventDefault();
        if (details) { details.open = true; }
        if (! field.editor) { new Editor(field); }
        var copy = cleanCopy(source.innerHTML), editor = field.editor;
        editor.showSource(false);
        editor.element.scrollIntoView({block: 'center'});
        editor.range = null;
        if (isEmpty(editor.text)) { editor.text.textContent = ''; }
        editor.text.append(read('<p>' + link.getAttribute('data-quote-heading') + '</p><blockquote>' + copy + '</blockquote><p><br></p>', true));
        editor.store();
        editor.restoreSelection();
    });

    window.xgEditor = {read: read, write: write, cleanCopy: cleanCopy};
    if (document.readyState === 'loading') { document.addEventListener('DOMContentLoaded', function () { prepare(document); }); } else { prepare(document); }
})();
