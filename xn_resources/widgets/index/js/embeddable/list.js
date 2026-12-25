/**
 * The page with badges and players: changes the preview and the code when an option changes.
 */
(function() {
    'use strict';

    function escape(text) {
        return text.replace(/&/g, '&amp;').replace(/"/g, '&quot;');
    }

    document.querySelectorAll('.xg_embed_card').forEach(function(card) {
        var frame = card.querySelector('iframe'), code = card.querySelector('textarea');

        function update() {
            var url = new URL(frame.src), size = card.querySelector('[data-size]'), text = card.querySelector('[data-parameter]'), source = card.querySelector('[data-parameters]');
            if (text) {
                if (text.value.trim() === text.defaultValue) { url.searchParams.delete(text.dataset.parameter); } else { url.searchParams.set(text.dataset.parameter, text.value.trim()); }
            }
            if (source) {
                Array.from(source.options).forEach(function(option) { new URLSearchParams(option.value).forEach(function(value, name) { url.searchParams.delete(name); }); });
                new URLSearchParams(source.value).forEach(function(value, name) { url.searchParams.set(name, value); });
            }
            if (size) {
                var parts = size.value.split('x');
                frame.width = parts[0];
                frame.height = parts[1];
            }
            if (frame.src !== url.href) { frame.src = url.href; }
            code.value = code.value.replace(/ src="[^"]*"/, function() { return ' src="' + escape(url.href) + '"'; })
                    .replace(/ width="[^"]*"/, ' width="' + frame.width + '"').replace(/ height="[^"]*"/, ' height="' + frame.height + '"');
        }
        card.addEventListener('change', update);
    });
})();
