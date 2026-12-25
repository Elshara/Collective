/**
 * The form for the colors and logos of badges and players: shows in the previews what has been chosen.
 */
(function() {
    'use strict';
    var form = document.getElementById('xg_embed_settings');

    function color(name) { return form.elements[name].value.replace('#', ''); }

    // Address of the present picture, or nothing if it is to be removed or replaced
    function picture(name) {
        var field = form.querySelector('[data-image=' + name + ']'), remove = form.elements[name + '_remove'], file = form.elements[name];
        return (remove && remove.checked) || file.files.length ? '' : field.querySelector('img').getAttribute('src');
    }

    function show(id, options) {
        var preview = document.getElementById(id), frame = preview.querySelector('iframe');
        var url = new URL(preview.querySelector('select').value, location.href), code = new URL(frame.src).searchParams.get('x');
        if (code) { url.searchParams.set('x', code); }
        Object.keys(options).forEach(function(name) { url.searchParams.set(name, options[name]); });
        if (frame.src !== url.href) { frame.src = url.href; }
    }

    function update() {
        show('xg_badge_preview', {bgColor: color('bgColor'), bgImage: picture('bgImage'), fgColor: color('badgeFgColor'), brand: form.elements.badgeBranding.value, logo: picture('badgeFgImage')});
        show('xg_player_preview', {bgColor: color('bgColor'), bgImage: picture('bgImage'), brand: form.elements.playerBranding.value, logo: picture('playerLogoImage')});
    }

    form.addEventListener('change', function(event) {
        var input = event.target;
        if (input.type === 'file' && input.files.length) {
            var image = input.parentNode.querySelector('img');
            image.src = URL.createObjectURL(input.files[0]);
            image.hidden = false;
            // Whoever chooses a logo wants to see it
            var branding = {badgeFgImage: 'badgeBranding', playerLogoImage: 'playerBranding'}[input.name];
            if (branding) { form.elements[branding].value = 'logo'; }
        }
        update();
    });
    update();
})();
