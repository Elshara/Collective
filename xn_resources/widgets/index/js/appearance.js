/**
 * The page "Appearance": shows every change at once in the preview.
 *
 * The style sheets of the network take all colors, fonts and pictures from CSS variables, so that this script only has to
 * set these variables in the page of the preview.
 */
(function() {
    'use strict';
    var form = document.getElementById('xg_appearance'), element = document.getElementById('xg_appearance_data');
    if (! form || ! element) { return; }
    var data = JSON.parse(element.textContent), frame = form.querySelector('.xg_preview iframe'), pictures = data.pictures;

    /** Returns the current values of the settings, as they are in the fields. */
    function values() {
        var result = {};
        Object.keys(data.settings).forEach(function(name) {
            var kind = data.settings[name][0], field = form.elements[name];
            if (kind === 'image') { result[name] = pictures[name] || ''; }
            else if (kind === 'color') { result[name] = field ? field.value : null; }
            else if (kind !== 'flag') { result[name] = field ? field.value : null; }
        });
        result.buttonTextColor = textColorOn(result.siteLinkColor);
        result.ningbarTextColor = textColorOn(result.ningbarColor);
        return result;
    }

    // The same calculations as in Index_AppearanceHelper
    function luminance(color) {
        var parts = [1, 3, 5].map(function(i) {
            var value = parseInt(color.substr(i, 2), 16) / 255;
            return value <= 0.04045 ? value / 12.92 : Math.pow((value + 0.055) / 1.055, 2.4);
        });
        return 0.2126 * parts[0] + 0.7152 * parts[1] + 0.0722 * parts[2];
    }
    function contrast(color, background) {
        var a = luminance(color), b = luminance(background);
        return (Math.max(a, b) + 0.05) / (Math.min(a, b) + 0.05);
    }
    function textColorOn(color) { return contrast('#ffffff', color) >= 3.6 ? '#ffffff' : '#222222'; }

    function show() {
        var current = values(), page = frame && frame.contentDocument && frame.contentDocument.documentElement;
        Object.keys(data.settings).forEach(function(name) {
            var kind = data.settings[name][0], value = current[name];
            if (! page || value === null || value === undefined || kind === 'flag') { return; }
            if (kind === 'image') { value = value ? 'url("' + value.replace(/["\\\n]/g, encodeURIComponent) + '")' : 'none'; }
            else if (kind !== 'color') { value = data[kind][value]; }
            page.style.setProperty(data.settings[name][1], value);
        });
        if (page) { page.style.colorScheme = luminance(current.pageBgColor) < 0.18 ? 'dark' : 'light'; }
        Object.keys(data.readable).forEach(function(name) {
            var hint = form.querySelector('[data-hint="' + name + '"]');
            if (hint) { hint.textContent = contrast(current[name], current[data.readable[name]]) < 4.5 ? data.hint : ''; }
        });
        form.querySelectorAll('.xg_theme').forEach(function(button) {
            button.setAttribute('aria-pressed', matches(data.themes[button.value], current) ? 'true' : 'false');
        });
    }
    function matches(theme, current) {
        return Object.keys(data.settings).every(function(name) {
            var kind = data.settings[name][0];
            return kind === 'flag' || kind === 'fit' || (current[name] || '') === (kind === 'color' ? '#' + theme[name] : theme[name]);
        });
    }

    form.addEventListener('click', function(event) {
        var button = event.target.closest('.xg_theme');
        if (! button) { return; }
        event.preventDefault();
        var theme = data.themes[button.value];
        Object.keys(data.settings).forEach(function(name) {
            var kind = data.settings[name][0], field = form.elements[name];
            if (kind === 'image') { setPicture(name, theme[name]); }
            else if (field && kind !== 'flag') { field.value = kind === 'color' ? '#' + theme[name] : theme[name]; }
        });
        form.elements.base.value = button.value;
        show();
    });
    function setPicture(name, url) {
        var field = form.elements[name], image = field.closest('.xg_picture_field').querySelector('img');
        field.value = '';
        pictures[name] = url;
        image.setAttribute('data-original', url);
        image.hidden = ! url;
        if (url) { image.src = url; } else { image.removeAttribute('src'); }
        if (form.elements[name + '_action']) { form.elements[name + '_action'].checked = false; }
    }

    form.addEventListener('input', show);
    form.addEventListener('change', function(event) {
        var name = event.target.name || '', kind = (data.settings[name.replace(/_action$/, '')] || [])[0];
        if (kind !== 'image') { show(); return; }
        name = name.replace(/_action$/, '');
        // page.js shows the chosen file in the field first
        setTimeout(function() {
            var image = form.elements[name].closest('.xg_picture_field').querySelector('img'), remove = form.elements[name + '_action'];
            pictures[name] = image.hidden || (remove && remove.checked) ? '' : image.src;
            show();
        }, 0);
    });

    if (frame) {
        // The preview is a whole page of the usual width, shown smaller
        var box = frame.parentNode, fit = function() { frame.style.transform = 'scale(' + box.clientWidth / frame.offsetWidth + ')'; };
        frame.addEventListener('load', show);
        window.addEventListener('resize', fit);
        fit();
    }
    show();
})();
