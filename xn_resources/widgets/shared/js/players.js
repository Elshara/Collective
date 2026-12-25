/**
 * The controls of the slideshow (xg-slideshow) and of the music player (xg-player).
 *
 * They are custom elements, so they also work when a module is loaded again after its settings have changed.
 */
(function() {
    'use strict';
    if (! window.customElements) { return; }

    var icons = {
        previous: 'M18 5v14L8 12zM6 5v14', next: 'M6 5v14l10-7zM18 5v14', play: 'M7 4.5v15l12-7.5z', pause: 'M8 5v14M16 5v14',
        full: 'M4 9V4h5M15 4h5v5M20 15v5h-5M9 20H4v-5', shuffle: 'M3 7h4l9 10h5M3 17h4l2.5-2.8M13.500 9.800 16 7h5M18.500 4.500 21 7l-2.500 2.500M18.500 14.500 21 17l-2.500 2.500',
        repeat: 'M17 3l3 3-3 3M4 11V9a3 3 0 0 1 3-3h13M7 21l-3-3 3-3M20 13v2a3 3 0 0 1-3 3H4'
    };

    function button(name, texts, action) {
        var element = document.createElement('button');
        element.type = 'button';
        element.className = 'xg_control';
        element.addEventListener('click', action);
        setIcon(element, name, texts);
        return element;
    }

    function setIcon(element, name, texts) {
        element.innerHTML = '<svg class="xg_icon" viewBox="0 0 24 24" aria-hidden="true"><path d="' + icons[name] + '"/></svg>';
        element.title = texts[name] || '';
        element.setAttribute('aria-label', element.title);
    }

    function textsOf(element) {
        try { return JSON.parse(element.getAttribute('data-texts')) || {}; } catch (e) { return {}; }
    }

    // Photos ----------------------------------------------------------------------------------------

    class Slideshow extends HTMLElement {
        connectedCallback() {
            // The slides are not there yet if the browser is still reading the page
            if (! this.querySelector('li')) { if (! this.hasWaited) { this.hasWaited = true; setTimeout(() => this.connectedCallback(), 0); } return; }
            if (this.isReady) { return; }
            this.isReady = true;
            this.list = this.querySelector('ol');
            this.slides = Array.from(this.list.children);
            this.texts = textsOf(this);
            this.index = 0;
            this.list.tabIndex = 0;
            var bar = document.createElement('p');
            bar.className = 'xg_controls';
            this.toggle = button('play', this.texts, () => this.timer ? this.stop() : this.start());
            this.counter = document.createElement('span');
            bar.append(button('previous', this.texts, () => { this.stop(); this.go(this.index - 1); }), this.toggle,
                    button('next', this.texts, () => { this.stop(); this.go(this.index + 1); }), this.counter);
            var full = this.getAttribute('data-full');
            if (document.fullscreenEnabled || full) {
                bar.append(button('full', this.texts, () => {
                    if (document.fullscreenElement) { document.exitFullscreen(); }
                    else if (document.fullscreenEnabled) { this.requestFullscreen(); }
                    else { window.open(full, '_blank'); }
                }));
            }
            this.append(bar);
            this.list.addEventListener('scroll', () => {
                clearTimeout(this.scrollTimer);
                this.scrollTimer = setTimeout(() => { this.index = Math.round(this.list.scrollLeft / Math.max(1, this.list.clientWidth)); this.show(); }, 80);
            });
            this.list.addEventListener('pointerdown', () => this.stop());
            this.addEventListener('keydown', (event) => {
                if (event.key === 'ArrowLeft' || event.key === 'ArrowRight') { event.preventDefault(); this.stop(); this.go(this.index + (event.key === 'ArrowLeft' ? -1 : 1)); }
            });
            document.addEventListener('fullscreenchange', this.keepPlace = () => this.go(this.index, true));
            this.show();
            var start = parseInt(this.getAttribute('data-start'), 10);
            if (start) { this.go(start, true); }
            var isCalm = window.matchMedia && matchMedia('(prefers-reduced-motion: reduce)').matches;
            if (this.hasAttribute('data-autoplay') && ! isCalm) { this.start(); }
        }
        disconnectedCallback() { this.stop(); document.removeEventListener('fullscreenchange', this.keepPlace); }
        show() {
            this.counter.textContent = (Math.min(this.index, this.slides.length - 1) + 1) + ' / ' + this.slides.length;
            // Load the next picture before it is needed
            var next = this.slides[this.index + 1], image = next && next.querySelector('img[loading=lazy]');
            if (image) { image.loading = 'eager'; }
        }
        go(index, isImmediate) {
            this.index = (index + this.slides.length) % this.slides.length;
            this.list.scrollTo({left: this.index * this.list.clientWidth, behavior: isImmediate ? 'instant' : 'smooth'});
            this.show();
        }
        start() {
            if (this.slides.length < 2 || this.timer) { return; }
            this.timer = setInterval(() => { if (! document.hidden) { this.go(this.index + 1); } }, 1000 * (parseFloat(this.getAttribute('data-seconds')) || 5));
            setIcon(this.toggle, 'pause', this.texts);
        }
        stop() {
            if (! this.timer) { return; }
            clearInterval(this.timer);
            this.timer = null;
            setIcon(this.toggle, 'play', this.texts);
        }
    }
    customElements.define('xg-slideshow', Slideshow);

    // Music -----------------------------------------------------------------------------------------

    var playing = null;

    class Player extends HTMLElement {
        connectedCallback() {
            if (! this.querySelector('li')) { if (! this.hasWaited) { this.hasWaited = true; setTimeout(() => this.connectedCallback(), 0); } return; }
            if (this.isReady) { return; }
            this.isReady = true;
            this.audio = this.querySelector('audio');
            this.items = Array.from(this.querySelectorAll('ol > li'));
            this.texts = textsOf(this);
            this.isShuffled = this.hasAttribute('data-shuffle');
            this.current = this.isShuffled ? Math.floor(Math.random() * this.items.length) : 0;
            this.played = [];
            var bar = document.createElement('div');
            bar.className = 'xg_controls';
            this.name = document.createElement('span');
            this.name.className = 'xg_player_song';
            this.toggle = button('play', this.texts, () => this.audio.paused ? this.play(this.current) : this.audio.pause());
            this.shuffle = button('shuffle', this.texts, () => { this.isShuffled = ! this.isShuffled; this.mark(); });
            this.repeat = button('repeat', this.texts, () => { this.isRepeated = ! this.isRepeated; this.mark(); });
            bar.append(button('previous', this.texts, () => this.play(this.played.length > 1 ? (this.played.pop(), this.played.pop()) : this.current - 1)), this.toggle,
                    button('next', this.texts, () => this.next(true)), this.name);
            if (this.items.length > 1) { bar.append(this.shuffle, this.repeat); }
            this.insertBefore(bar, this.audio.nextSibling);
            this.items.forEach((item, index) => item.querySelector('.xg_song').addEventListener('click', (event) => {
                if (event.ctrlKey || event.metaKey || event.shiftKey) { return; }
                event.preventDefault();
                if (index === this.current && ! this.audio.paused) { this.audio.pause(); } else { this.play(index); }
            }));
            this.audio.addEventListener('ended', () => this.next(false));
            this.audio.addEventListener('play', () => { if (playing && playing !== this) { playing.audio.pause(); } playing = this; this.mark(); });
            this.audio.addEventListener('pause', () => this.mark());
            this.audio.addEventListener('error', () => { if (this.wantsToPlay) { this.name.textContent = this.texts.error; } });
            this.select(this.current);
            if (this.hasAttribute('data-autoplay')) { this.play(this.current); }
        }
        disconnectedCallback() { if (this.audio) { this.audio.pause(); } }
        select(index) {
            this.current = (index + this.items.length) % this.items.length;
            var link = this.items[this.current].querySelector('.xg_song');
            if (this.audio.src !== link.href) { this.audio.src = link.href; }
            var title = link.querySelector('.xg_song_title').textContent, artist = link.querySelector('.xg_song_artist').textContent, image = link.querySelector('img');
            this.name.textContent = artist ? title + ' – ' + artist : title;
            this.metadata = {title: title, artist: artist, artwork: image ? [{src: image.src}] : []};
            this.mark();
        }
        play(index) {
            this.wantsToPlay = true;
            this.select(index);
            this.played.push(this.current);
            // Browsers may refuse to start without a click: then the button stays as it is
            var promise = this.audio.play();
            if (promise) { promise.catch(() => this.mark()); }
            if ('mediaSession' in navigator) {
                try {
                    navigator.mediaSession.metadata = new MediaMetadata(this.metadata);
                    navigator.mediaSession.setActionHandler('nexttrack', () => this.next(true));
                    navigator.mediaSession.setActionHandler('previoustrack', () => this.play(this.current - 1));
                } catch (e) { /* not supported here */ }
            }
        }
        next(isWanted) {
            if (this.isShuffled && this.items.length > 1) {
                var index;
                do { index = Math.floor(Math.random() * this.items.length); } while (index === this.current);
                this.play(index);
            } else if (this.current < this.items.length - 1 || this.isRepeated || isWanted) {
                this.play(this.current + 1);
            }
        }
        mark() {
            setIcon(this.toggle, this.audio.paused ? 'play' : 'pause', this.texts);
            this.shuffle.setAttribute('aria-pressed', this.isShuffled ? 'true' : 'false');
            this.repeat.setAttribute('aria-pressed', this.isRepeated ? 'true' : 'false');
            this.items.forEach((item, index) => { item.classList.toggle('current', index === this.current); item.classList.toggle('playing', index === this.current && ! this.audio.paused); });
        }
    }
    customElements.define('xg-player', Player);

    // A single song behind a small button, such as in the activity feed
    var single = new Audio(), singleButton = null;
    function resetSingle() { if (singleButton) { singleButton.classList.remove('playing'); singleButton = null; } }
    ['ended', 'pause', 'error'].forEach((name) => single.addEventListener(name, resetSingle));
    document.addEventListener('click', (event) => {
        var element = event.target.closest && event.target.closest('.play-button');
        if (! element || event.ctrlKey || event.metaKey) { return; }
        event.preventDefault();
        if (singleButton === element) { single.pause(); return; }
        resetSingle();
        if (playing) { playing.audio.pause(); }
        single.src = element.getAttribute('data-src') || element.href;
        single.play().then(() => { singleButton = element; element.classList.add('playing'); }, () => {});
    });

    // Controls that save something without leaving the page ------------------------------------------

    function post(url, data) {
        return fetch(url, {method: 'POST', credentials: 'same-origin', headers: {'Accept': 'application/json'}, body: new URLSearchParams(data || {})})
                .then((response) => { if (! response.ok) { throw new Error(response.statusText); } return response.json(); });
    }
    document.addEventListener('click', (event) => {
        var element = event.target.closest && event.target.closest('.xg_stars button, button[data-post]');
        if (! element) { return; }
        if (element.hasAttribute('data-post')) {
            element.disabled = true;
            post(element.getAttribute('data-post')).then(() => { element.textContent = element.getAttribute('data-done'); }, () => { element.disabled = false; });
            return;
        }
        var stars = element.parentNode, rating = parseInt(element.value, 10);
        post(stars.getAttribute('data-url'), {rating: rating}).then((data) => {
            Array.from(stars.children).forEach((star) => star.classList.toggle('on', (data.rating || rating) >= star.value - .5));
        }, () => {});
    });

    // Players in a window of their own
    document.addEventListener('click', (event) => {
        var element = event.target.closest && event.target.closest('a[data-popup]');
        if (! element) { return; }
        var size = element.getAttribute('data-popup').split('x');
        if (window.open(element.href, element.target, 'popup,width=' + size[0] + ',height=' + size[1])) {
            event.preventDefault();
            if (playing) { playing.audio.pause(); }
        }
    });
})();
