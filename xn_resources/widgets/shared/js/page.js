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
        fetch(button && button.hasAttribute('formaction') ? button.formAction : form.action, {method: 'POST', body: data, credentials: 'same-origin'}).then(function(response) {
            if (! response.ok) { throw new Error('status ' + response.status); }
            return response.text().then(function(html) {
                var page = new DOMParser().parseFromString(html, 'text/html'), parts = find(page, name), old = find(document, name);
                if (parts.length !== old.length) { location.href = response.url; return; }
                var hadFocus = old.some(function(part) { return part.contains(button); });
                old.forEach(function(part, i) { parts[i] = document.importNode(parts[i], true); part.replaceWith(parts[i]); prepare(parts[i]); });
                var target = hadFocus && parts[0].querySelector('button, summary, a[href]');
                if (target) { target.focus(); }
                if (button) { button.disabled = false; }
                showNotice(page.querySelector('.xg_notice'));
            });
        }).catch(function() {
            // The page that the browser would show without scripts explains what is wrong
            if (button) { button.disabled = false; }
            source.removeAttribute('data-update');
            if (button && button.click) { addField(form, 'xg_sure', '1'); button.removeAttribute('data-confirm'); submitWith(form, button); } else { form.submit(); }
        });
    });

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

    // A box that checks all others of its table
    document.addEventListener('change', function(event) {
        if (! event.target.matches || ! event.target.matches('input[data-check-all]')) { return; }
        event.target.closest('table').querySelectorAll('tbody input[type=checkbox]').forEach(function(box) { box.checked = event.target.checked; });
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
