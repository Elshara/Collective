/**
 * What the page frame does without any library: the menu on phones, the account menu and the share buttons.
 * Loaded on every page, also on those without the other scripts.
 */
(function() {
    'use strict';

    // Buttons that ask first. This comes before everything else that listens to clicks.
    document.addEventListener('click', function(event) {
        var element = event.target.closest ? event.target.closest('[data-confirm]') : null;
        if (element && ! window.confirm(element.getAttribute('data-confirm'))) { event.preventDefault(); event.stopImmediatePropagation(); }
    }, true);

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
        document.querySelectorAll('details.xg_menu[open]').forEach(function(menu) {
            if (! menu.contains(event.target)) { menu.open = false; }
        });
    });
    document.addEventListener('keydown', function(event) {
        if (event.key !== 'Escape') { return; }
        document.querySelectorAll('details.xg_menu[open]').forEach(function(menu) {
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
