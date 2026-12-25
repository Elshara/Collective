/**
 * What the page frame does without any library: the menu on phones, the account menu and the share buttons.
 * Loaded on every page, also on those without the other scripts.
 */
(function() {
    'use strict';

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
