/**
 * What the page frame does without any library: the menu on phones, the account menu and the share buttons.
 * Loaded on every page, also on those without the other scripts.
 */
(function() {
    'use strict';

    // Buttons that ask first. This comes before everything else that listens to clicks.
    // The address of a button can contain the question; the network would ask it if scripts did not run.
    document.addEventListener('click', function(event) {
        var element = event.target.closest ? event.target.closest('[data-confirm], button[formaction*="xg_ask="]') : null;
        var button = event.target.closest ? event.target.closest('button[data-needs-choice]') : null;
        if (button && button.form && ! button.form.querySelector('tbody input[type=checkbox]:checked')) {
            window.alert(button.getAttribute('data-needs-choice'));
            event.preventDefault();
            event.stopImmediatePropagation();
            return;
        }
        if (! element) { return; }
        var question = element.getAttribute('data-confirm') || new URL(element.formAction).searchParams.get('xg_ask');
        if (! window.confirm(question)) { event.preventDefault(); event.stopImmediatePropagation(); return; }
        if (element.form && ! element.form.elements.xg_sure) { addField(element.form, 'xg_sure', '1'); }
    }, true);

    function addField(form, name, value) {
        var field = document.createElement('input');
        field.type = 'hidden';
        field.name = name;
        field.value = value;
        form.appendChild(field);
        return field;
    }

    // Forms and buttons that change only a part of the page, such as "Follow" or the tags. The browser goes through the same
    // steps as without scripts, but in the background; then the part is taken from the new page.
    document.addEventListener('submit', function(event) {
        var form = event.target, button = event.submitter, source = button && button.hasAttribute('data-update') ? button : form;
        var name = source.getAttribute('data-update');
        if (event.defaultPrevented || ! name || ! window.fetch || ! window.DOMParser || ! find(document, name).length) { return; }
        event.preventDefault();
        var data = new URLSearchParams(new FormData(form));
        if (button) { button.disabled = true; if (button.name) { data.append(button.name, button.value); } }
        exchange(name, button, fetch(button && button.hasAttribute('formaction') ? button.formAction : form.action, {method: 'POST', body: data, credentials: 'same-origin'})).then(function() {
            if (button) { button.disabled = false; }
        }).catch(function() {
            // The page that the browser would show without scripts explains what is wrong
            if (button) { button.disabled = false; }
            source.removeAttribute('data-update');
            if (button && button.click) { addField(form, 'xg_sure', '1'); button.removeAttribute('data-confirm'); submitWith(form, button); } else { form.submit(); }
        });
    });

    // Links that change only a part of the page, such as those to another month of a calendar
    document.addEventListener('click', function(event) {
        var link = event.target.closest ? event.target.closest('a[data-update]') : null;
        if (! link || event.defaultPrevented || event.button || event.ctrlKey || event.metaKey || event.shiftKey || event.altKey || ! window.fetch) { return; }
        event.preventDefault();
        exchange(link.getAttribute('data-update'), link, fetch(link.href, {credentials: 'same-origin'})).catch(function() { location.href = link.href; });
    });

    /**
     * Replaces the parts of this page that have the given name by those of a page that is being loaded.
     *
     * @param element  the button or link that was used
     */
    function exchange(name, element, request) {
        return request.then(function(response) {
            if (! response.ok) { throw new Error('status ' + response.status); }
            return response.text().then(function(html) {
                var page = new DOMParser().parseFromString(html, 'text/html'), parts = find(page, name), old = find(document, name);
                if (parts.length !== old.length) { location.href = response.url; return; }
                var hadFocus = old.some(function(part) { return part.contains(element); });
                old.forEach(function(part, i) { parts[i] = document.importNode(parts[i], true); part.replaceWith(parts[i]); prepare(parts[i]); });
                var target = hadFocus && parts[0].querySelector('button, summary, a[href]');
                if (target) { target.focus(); }
                showNotice(page.querySelector('.xg_notice'));
            });
        });
    }

    /** Shows a message that came with a page loaded in the background. */
    function showNotice(notice) {
        var old = document.querySelector('.xg_notice');
        if (old) { old.remove(); }
        if (! notice) { return; }
        notice = document.importNode(notice, true);
        notice.classList.add('xg_notice_floating');
        document.body.appendChild(notice);
        setTimeout(function() { notice.remove(); }, 6000);
    }

    function find(root, name) {
        return Array.prototype.filter.call(root.querySelectorAll('[data-part]'), function(element) { return element.getAttribute('data-part') === name; });
    }

    function submitWith(form, button) {
        if (button.hasAttribute('formaction')) { form.action = button.formAction; }
        if (button.name) { addField(form, button.name, button.value); }
        form.submit();
    }

    // A box that checks all others of its table, or of the list with the given ID. Entries that are hidden by a search stay as they are
    document.addEventListener('change', function(event) {
        var box = event.target;
        if (! box.matches || box.type !== 'checkbox') { return; }
        if (box.hasAttribute('data-check-all')) {
            var list = document.getElementById(box.getAttribute('data-check-all'));
            (list || box.closest('table')).querySelectorAll((list ? '' : 'tbody ') + 'input[type=checkbox]:not(:disabled)').forEach(function(other) {
                if (! other.closest('li[hidden]')) { other.checked = box.checked; }
            });
        } else if (! box.checked && box.closest('ul[id]')) {
            var all = document.querySelector('input[data-check-all="' + box.closest('ul[id]').id + '"]');
            if (all) { all.checked = false; }
        }
    });

    // Fields that belong together: a date chooses the option that it is for, and some options need more fields.
    // data-shows is the ID of these fields. It stands at a list, at a box, or at the element around radio buttons. The fields are
    // shown for the values in data-shows-for (nothing chosen or checked = an empty text), or if something is chosen or checked.
    function showFields(source) {
        var fields = document.getElementById(source.getAttribute('data-shows')), values = source.getAttribute('data-shows-for');
        var field = source.matches('select, input') ? source : source.querySelector('input:checked');
        var value = field && (field.type !== 'checkbox' || field.checked) ? field.value : '';
        if (! fields) { return; }
        fields.hidden = values === null ? value === '' : values.split(' ').indexOf(value) < 0;
        if (fields.tagName === 'FIELDSET') { fields.disabled = fields.hidden; } // then its fields are neither required nor sent
        if (! fields.hidden) { fields.querySelectorAll('[data-follows]').forEach(follow); }
    }
    /** Fills the last day of something with the first one, because it cannot be earlier. */
    function follow(field) {
        var first = document.getElementById(field.getAttribute('data-follows'));
        if (! first || ! first.value || field.closest('[hidden]')) { return; }
        if (! field.value || field.value < first.value) { field.value = first.value; }
        field.min = first.value;
    }
    document.addEventListener('change', function(event) {
        var target = event.target;
        if (! target.closest) { return; }
        var box = target.hasAttribute('data-checks') && document.getElementById(target.getAttribute('data-checks')), source = target.closest('[data-shows]');
        if (box) { box.checked = true; }
        if (source) { showFields(source); }
        if (target.id) { document.querySelectorAll('[data-follows="' + target.id + '"]').forEach(follow); }
        // "None of these" and the boxes that it is about exclude each other
        var none = target.type === 'checkbox' && target.form && target.form.querySelector('input[data-none]');
        if (none && target.checked) {
            var others = document.getElementById(none.getAttribute('data-none')).querySelectorAll('input[type=checkbox]');
            if (target === none) { others.forEach(function(other) { other.checked = false; }); } else if (Array.prototype.indexOf.call(others, target) >= 0) { none.checked = false; }
        }
    });

    // The address of something new is suggested from its name, until another one is entered
    document.addEventListener('input', function(event) {
        var target = event.target, field = target.hasAttribute && target.hasAttribute('data-suggests') && document.getElementById(target.getAttribute('data-suggests'));
        if (! field || field.value !== (field.getAttribute('data-suggested') || '')) { return; }
        field.value = target.value.toLowerCase().replace(/\u00df/g, 'ss').normalize('NFKD').replace(/[\u0300-\u036f'\u2019]/g, '').replace(/[^a-z0-9_]+/g, '-').slice(0, field.maxLength > 0 ? field.maxLength : 100).replace(/^-+|-+$/g, '');
        field.setAttribute('data-suggested', field.value);
    });

    // A button in the first of several groups of fields: copies what was entered to all others
    document.addEventListener('click', function(event) {
        var button = event.target.closest ? event.target.closest('button[data-copy-item]') : null;
        if (! button) { return; }
        var fields = function(item) { return item.querySelectorAll('input:not([type=hidden]):not([type=file]), textarea, select'); };
        var item = button.closest('.xg_item'), first = fields(item);
        item.parentNode.querySelectorAll('.xg_item').forEach(function(other) {
            fields(other).forEach(function(field, i) {
                if (other === item || ! first[i]) { return; }
                if (field.type === 'checkbox' || field.type === 'radio') { field.checked = first[i].checked; } else { field.value = first[i].value; }
            });
        });
    });

    // A field that shows only those entries of a list that contain what was typed
    document.addEventListener('input', function(event) {
        var list = event.target.hasAttribute && event.target.hasAttribute('data-filter') && document.getElementById(event.target.getAttribute('data-filter'));
        if (! list) { return; }
        var words = event.target.value.toLowerCase().split(/\s+/);
        list.querySelectorAll('li').forEach(function(entry) {
            var text = entry.textContent.toLowerCase();
            entry.hidden = ! words.every(function(word) { return text.indexOf(word) >= 0; });
        });
    });

    // Lists that can be put in another order: by dragging, or with buttons, which also work on phones and with the keyboard.
    // The order is that of the fields in the entries; it is saved with the form.
    // Entries can also be moved between lists with the same data-sortable, if the entry has a <select> with the data-place of the other list.
    document.addEventListener('click', function(event) {
        var button = event.target.closest ? event.target.closest('[data-sortable] button[data-move]') : null;
        if (! button) { return; }
        event.preventDefault();
        var entry = button.closest('li'), other = button.getAttribute('data-move') < 0 ? entry.previousElementSibling : entry.nextElementSibling;
        if (! other) { return; }
        other.parentNode.insertBefore(entry, button.getAttribute('data-move') < 0 ? other : other.nextElementSibling);
        renumber(entry.parentNode);
        button.focus();
    });
    document.addEventListener('change', function(event) {
        var select = event.target, entry = select.tagName === 'SELECT' && select.closest('[data-place] > li');
        if (! entry) { return; }
        var list = document.querySelector('[data-sortable="' + entry.parentNode.getAttribute('data-sortable') + '"][data-place="' + select.value + '"]');
        if (! list || list === entry.parentNode) { return; }
        moveTo(entry, list, null);
        entry.querySelector('details') && entry.querySelector('details').removeAttribute('open');
        entry.classList.add('is-new');
        setTimeout(function() { entry.classList.remove('is-new'); }, 1500);
        entry.scrollIntoView({block: 'nearest', behavior: 'smooth'});
    });
    document.addEventListener('dragstart', function(event) {
        var entry = event.target.closest ? event.target.closest('[data-sortable] > li[draggable]') : null;
        if (! entry || event.target !== entry) { return; }
        entry.classList.add('is-moving');
        document.body.classList.add('is-dragging');
        event.dataTransfer.effectAllowed = 'move';
        event.dataTransfer.setData('text/plain', '');
    });
    document.addEventListener('dragover', function(event) {
        var entry = document.querySelector('[data-sortable] > li.is-moving'), list = entry && event.target.closest ? event.target.closest('[data-sortable]') : null;
        if (! list || ! fits(entry, list)) { return; }
        event.preventDefault();
        var other = event.target.closest('li');
        if (other === entry) { return; }
        if (! other) {
            if (list !== entry.parentNode) { moveTo(entry, list, null); }
            return;
        }
        var box = other.getBoundingClientRect(), neighbour = other.nextElementSibling || other.previousElementSibling;
        var isGrid = neighbour && neighbour.offsetTop === other.offsetTop; // entries next to each other, e.g., photos
        var isBefore = isGrid ? event.clientX < box.left + box.width / 2 : event.clientY < box.top + box.height / 2;
        var next = isBefore ? other : other.nextElementSibling;
        if (next !== entry) { moveTo(entry, list, next); }
    });
    document.addEventListener('drop', function(event) {
        if (document.querySelector('[data-sortable] > li.is-moving')) { event.preventDefault(); }
    });
    document.addEventListener('dragend', function() {
        var entry = document.querySelector('[data-sortable] > li.is-moving');
        document.body.classList.remove('is-dragging');
        if (entry) { entry.classList.remove('is-moving'); renumber(entry.parentNode); }
    });
    /** Returns whether an entry may be put into a list. */
    function fits(entry, list) {
        if (list === entry.parentNode) { return true; }
        return list.getAttribute('data-sortable') === entry.parentNode.getAttribute('data-sortable') && !! placeOption(entry, list.getAttribute('data-place'));
    }
    function placeOption(entry, place) {
        return place ? entry.querySelector('select > option[value="' + place + '"]') : null;
    }
    /** Puts an entry before another one, or at the end of the list. */
    function moveTo(entry, list, next) {
        var origin = entry.parentNode;
        // Some entries can be used several times: another one is ready where this one was
        if (entry.hasAttribute('data-repeatable') && list !== origin && origin.getAttribute('data-place') === 'none') {
            var copy = entry.cloneNode(true), copiedOption = placeOption(copy, 'none');
            copy.classList.remove('is-moving');
            if (copiedOption) { copiedOption.parentNode.value = 'none'; }
            origin.insertBefore(copy, entry);
        } else if (entry.hasAttribute('data-repeatable') && list !== origin && list.getAttribute('data-place') === 'none') {
            // … and this one is not needed there a second time
            var double = Array.prototype.find.call(list.children, function(other) { return other !== entry && other.getAttribute('data-feature') === entry.getAttribute('data-feature'); });
            if (double) { double.remove(); next = next === double ? null : next; }
        }
        list.insertBefore(entry, next);
        var option = placeOption(entry, list.getAttribute('data-place'));
        if (option) { option.parentNode.value = option.value; }
    }
    function renumber(list) {
        var numbers = Array.prototype.map.call(list.children, function(entry) { return entry.value; }).sort(function(a, b) { return a - b; });
        if (list.tagName === 'OL' && numbers[0]) { Array.prototype.forEach.call(list.children, function(entry, i) { entry.value = numbers[i]; }); }
        list.dispatchEvent(new Event('change', {bubbles: true}));
    }
    // Switches show at once what depends on them: elements with the same name in data-feature
    function showSwitch(box) {
        document.querySelectorAll('[data-feature="' + box.getAttribute('data-switches') + '"]').forEach(function(element) { element.classList.toggle('is-off', ! box.checked); });
    }
    document.addEventListener('change', function(event) {
        if (event.target.hasAttribute && event.target.hasAttribute('data-switches')) { showSwitch(event.target); }
    });

    // Work that takes longer than one request may last
    var next = document.querySelector('form[data-continue]');
    if (next) { setTimeout(function() { next.submit(); }, 300); }

    /** Prepares a part of the page that was just added. */
    function prepare(root) {
        // Long lists show their first entries, and the others on demand
        root.querySelectorAll('[data-more]').forEach(function(rest) {
            var button = document.createElement('button');
            button.type = 'button';
            button.className = 'xg_action';
            button.textContent = rest.getAttribute('data-more');
            button.addEventListener('click', function() { rest.hidden = false; button.remove(); });
            rest.removeAttribute('data-more');
            rest.hidden = true;
            rest.parentNode.insertBefore(button, rest);
        });
        // Fields that are needed only for some choices
        root.querySelectorAll('[data-shows]').forEach(showFields);
        root.querySelectorAll('[data-sortable] > li').forEach(function(entry) { entry.draggable = true; });
        root.querySelectorAll('[data-switches]').forEach(showSwitch);
        // Fields and buttons that need this script
        root.querySelectorAll('[data-copy-item], [data-needs-script]').forEach(function(element) { element.hidden = false; });
        if (root !== document) { root.dispatchEvent(new CustomEvent('xg-part', {bubbles: true})); }
    }
    prepare(document);

    // Pages are counted by the browser, because many of them are kept ready for visitors and do not run the program
    document.querySelectorAll('[data-count-view]').forEach(function(element) {
        setTimeout(function() { if (navigator.sendBeacon) { navigator.sendBeacon(element.getAttribute('data-count-view'), new URLSearchParams()); } }, 3000);
    });

    // The menu on phones
    var button = document.querySelector('.xg_bar_menu');
    if (button) {
        button.addEventListener('click', function() {
            var isOpen = document.body.classList.toggle('xg_menu_open');
            button.setAttribute('aria-expanded', isOpen ? 'true' : 'false');
            if (isOpen) { window.scrollTo(0, 0); }
        });
    }

    // Menus made of <details> close when something else is clicked, or with the Escape key
    document.addEventListener('click', function(event) {
        document.querySelectorAll('details.xg_menu[open], details.xg_popup[open]').forEach(function(menu) {
            if (! menu.contains(event.target)) { menu.open = false; }
        });
    });
    document.addEventListener('keydown', function(event) {
        if (event.key !== 'Escape') { return; }
        document.querySelectorAll('details.xg_menu[open], details.xg_popup[open]').forEach(function(menu) {
            menu.open = false;
            menu.querySelector('summary').focus();
        });
        if (button && document.body.classList.contains('xg_menu_open')) { button.click(); button.focus(); }
    });

    // A chosen picture is shown at once, before it is uploaded
    document.addEventListener('change', function(event) {
        var field = event.target.type === 'file' && event.target.closest ? event.target.closest('.xg_picture_field') : null;
        if (! field || ! window.URL) { return; }
        var image = field.querySelector('img'), file = event.target.files[0];
        if (! image.hasAttribute('data-original')) { image.setAttribute('data-original', image.getAttribute('src') || ''); }
        if (image.src.indexOf('blob:') === 0) { URL.revokeObjectURL(image.src); }
        image.src = file ? URL.createObjectURL(file) : image.getAttribute('data-original');
        image.hidden = ! image.getAttribute('src');
        image.onerror = function() { image.hidden = true; };
        var remove = field.querySelector('input[type=checkbox]');
        if (remove && file) { remove.checked = false; }
    });

    // Phones, and some browsers on computers, have a dialog of their own for sharing; elsewhere the button copies the address
    document.addEventListener('click', function(event) {
        var element = event.target.closest ? event.target.closest('[data-share]') : null;
        if (! element) { return; }
        event.preventDefault();
        var url = element.getAttribute('data-share') || location.href, title = element.getAttribute('data-title') || document.title;
        if (navigator.share) { navigator.share({title: title, url: url}).catch(function() {}); return; }
        copy(url, element);
    });

    /** Copies a text, and says so on the button for a moment. */
    function copy(text, element) {
        function done() {
            var label = element.querySelector('[data-copied]') || element, original = label.textContent, message = label.getAttribute('data-copied') || element.getAttribute('data-copied');
            if (! message) { return; }
            label.textContent = message;
            setTimeout(function() { label.textContent = original; }, 2000);
        }
        if (navigator.clipboard && window.isSecureContext) { navigator.clipboard.writeText(text).then(done, function() {}); return; }
        var field = document.createElement('textarea');
        field.value = text;
        field.style.position = 'fixed';
        field.style.opacity = '0';
        document.body.appendChild(field);
        field.select();
        try { if (document.execCommand('copy')) { done(); } } finally { field.remove(); }
    }

    // Buttons that copy the text of a field, such as the code of a badge, or a text of their own
    document.addEventListener('click', function(event) {
        var element = event.target.closest ? event.target.closest('[data-copy], [data-copy-text]') : null;
        if (! element) { return; }
        event.preventDefault();
        if (element.hasAttribute('data-copy-text')) { copy(element.getAttribute('data-copy-text'), element); return; }
        var field = document.getElementById(element.getAttribute('data-copy'));
        if (field) { field.select && field.select(); copy(field.value || field.textContent, element); }
    });

    if (navigator.share) {
        document.querySelectorAll('[data-share][hidden]').forEach(function(element) { element.hidden = false; });
    }
})();
