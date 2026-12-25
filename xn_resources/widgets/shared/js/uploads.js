/**
 * Sends files in parts, so that neither the small limits of a web host nor a short break of the connection stop them.
 *
 * <form data-upload>              a form with file fields: shows how far the upload is, then submits the form
 * <xg-uploader data-upload>       adds many photos, videos or songs at once (see templates/mediauploader/container.php)
 *
 * The settings are in #xg_upload_data and made by XG_MediaUploaderHelper::settings(): address, part (bytes per request), largest (bytes per file), texts.
 */
(function () {
    'use strict';

    function wait(seconds) { return new Promise(function (resolve) { setTimeout(resolve, seconds * 1000); }); }

    function problem(code) { var error = new Error(code); error.code = code; return error; }

    // Sending --------------------------------------------------------------------------------------

    /** Sends one part. Resolves to {status, data}; status 0 means that the connection broke. */
    function sendPart(url, blob, onProgress, item) {
        return new Promise(function (resolve) {
            var request = new XMLHttpRequest();
            if (item) { item.request = request; }
            request.open('POST', url);
            request.setRequestHeader('Content-Type', 'application/octet-stream');
            request.timeout = 300000;
            request.upload.onprogress = function (event) { onProgress(event.loaded); };
            request.onloadend = function () {
                var data = {};
                try { data = JSON.parse(request.responseText) || {}; } catch (error) { /* a page of the web server */ }
                resolve({ status: request.status, data: data });
            };
            request.send(blob);
        });
    }

    /** Sends a file. Returns a promise of the key that stands for the file in a form. */
    async function send(file, settings, onProgress, item) {
        if (! file.size) { throw problem('failed'); }
        if (file.size > settings.largest) { throw problem('tooLarge'); }
        var key = '', offset = 0, part = settings.part, failures = 0;
        while (offset < file.size) {
            if (item && item.isCancelled) { throw problem('cancelled'); }
            var url = settings.address + '?upload=' + encodeURIComponent(key) + '&offset=' + offset + '&total=' + file.size;
            var answer = await sendPart(url, file.slice(offset, offset + part), function (sent) { onProgress(Math.min(1, (offset + sent) / file.size)); }, item);
            if ((answer.status === 200 || answer.status === 409) && answer.data.upload) {
                // 409 tells where the file really ends, e.g., because an answer got lost
                if (answer.status === 200) { failures = 0; } else if (++failures > 8) { throw problem('failed'); }
                key = answer.data.upload;
                offset = answer.data.size;
                continue;
            }
            if (answer.data.error === 'signed-out') { throw problem('signedOut'); }
            if (answer.data.error === 'too-large') { throw problem('tooLarge'); }
            if (answer.data.error === 'disk-full' || answer.status === 507) { throw problem('diskFull'); }
            if (answer.data.error === 'unknown') { key = ''; offset = 0; }
            // The web server in front of the program accepts even less per request
            if (answer.status === 413 && part > 65536) { part = Math.max(65536, Math.floor(part / 4)); continue; }
            if (++failures > 8) { throw problem('failed'); }
            await wait(Math.min(30, Math.pow(2, failures - 1)));
        }
        onProgress(1);
        return key;
    }

    // Videos ---------------------------------------------------------------------------------------

    /** Takes a picture out of a video. Resolves to {poster: Blob|null, duration, isPlayable: true|false|null (unknown)}. */
    function inspectVideo(file) {
        return new Promise(function (resolve) {
            var video = document.createElement('video'), url = URL.createObjectURL(file), result = { poster: null, duration: 0, isPlayable: null };
            var moments = [0.1, 0.3, 0.5, 0.02], timer = setTimeout(finish, 20000), isDone = false;
            function finish() {
                if (isDone) { return; }
                isDone = true;
                clearTimeout(timer);
                video.removeAttribute('src');
                video.load();
                URL.revokeObjectURL(url);
                resolve(result);
            }
            function next() {
                if (! moments.length) { finish(); return; }
                var time = (isFinite(video.duration) ? video.duration : 1) * moments.shift();
                video.currentTime = Math.max(0.05, Math.min(time, 60));
            }
            video.muted = true;
            video.playsInline = true;
            video.preload = 'auto';
            video.onerror = function () { result.isPlayable = false; finish(); };
            video.onloadeddata = function () {
                // A browser that knows only the sound of a file reports no size
                result.isPlayable = video.videoWidth > 0;
                if (isFinite(video.duration)) { result.duration = Math.round(video.duration * 1000); }
                if (! result.isPlayable) { finish(); return; }
                next();
            };
            video.onseeked = function () {
                var scale = Math.min(1, 1280 / video.videoWidth), canvas = document.createElement('canvas');
                canvas.width = Math.round(video.videoWidth * scale);
                canvas.height = Math.round(video.videoHeight * scale);
                try {
                    canvas.getContext('2d').drawImage(video, 0, 0, canvas.width, canvas.height);
                    var isDark = isBlack(canvas);
                    canvas.toBlob(function (blob) {
                        if (blob && (! result.poster || ! isDark)) { result.poster = blob; }
                        if (isDark) { next(); } else { finish(); }
                    }, 'image/jpeg', 0.85);
                } catch (error) { finish(); }
            };
            video.src = url;
            video.load();
        });
    }

    /** Whether a picture shows nothing, as at the start of many videos. */
    function isBlack(canvas) {
        var small = document.createElement('canvas');
        small.width = small.height = 16;
        var context = small.getContext('2d');
        context.drawImage(canvas, 0, 0, 16, 16);
        var data = context.getImageData(0, 0, 16, 16).data, sum = 0;
        for (var i = 0; i < data.length; i += 4) { sum += data[i] + data[i + 1] + data[i + 2]; }
        return sum / (256 * 3) < 14;
    }

    // Songs ----------------------------------------------------------------------------------------

    /** Reads title, artist and album from the start of an MP3 file (ID3v2). */
    async function inspectSong(file) {
        var result = {}, bytes = new Uint8Array(await file.slice(0, 262144).arrayBuffer());
        if (String.fromCharCode(bytes[0], bytes[1], bytes[2]) !== 'ID3') { return result; }
        var version = bytes[3], end = Math.min(bytes.length, 10 + safeSize(6)), position = 10, names = { TIT2: 'title', TT2: 'title', TPE1: 'artist', TP1: 'artist', TALB: 'album', TAL: 'album' };
        function safeSize(at) { return (bytes[at] & 127) * 2097152 + (bytes[at + 1] & 127) * 16384 + (bytes[at + 2] & 127) * 128 + (bytes[at + 3] & 127); }
        var isOld = version === 2, header = isOld ? 6 : 10;
        if (! isOld && (bytes[5] & 64)) { position += version === 4 ? safeSize(10) : 4 + bytes[10] * 16777216 + bytes[11] * 65536 + bytes[12] * 256 + bytes[13]; }
        while (position + header < end && bytes[position]) {
            var id = String.fromCharCode.apply(null, bytes.subarray(position, position + (isOld ? 3 : 4)));
            var size = isOld ? bytes[position + 3] * 65536 + bytes[position + 4] * 256 + bytes[position + 5]
                    : (version === 4 ? safeSize(position + 4) : bytes[position + 4] * 16777216 + bytes[position + 5] * 65536 + bytes[position + 6] * 256 + bytes[position + 7]);
            var start = position + header;
            position = start + size;
            if (! names[id] || size < 2 || position > bytes.length) { continue; }
            var encoding = ['windows-1252', 'utf-16', 'utf-16be', 'utf-8'][bytes[start]] || 'windows-1252';
            result[names[id]] = new TextDecoder(encoding).decode(bytes.subarray(start + 1, position)).replace(/\0[\s\S]*$/, '').trim();
        }
        return result;
    }

    // Forms ----------------------------------------------------------------------------------------

    function settingsOf() { return JSON.parse(document.getElementById('xg_upload_data').textContent); }

    /** Adds a hidden field to a form. */
    function addHidden(form, name, value) {
        var field = document.createElement('input');
        field.type = 'hidden';
        field.name = name;
        field.value = value;
        field.className = 'xg_upload_hidden';
        form.appendChild(field);
    }

    /**
     * Sends the files that are chosen in a form, and names them in hidden fields instead.
     *
     * @param onProgress function  receives a number from 0 to 1
     * @param item object  (optional) set item.isCancelled to stop
     * @return promise  is rejected with an error whose property "code" names a text of the settings
     */
    async function prepare(form, settings, onProgress, item) {
        form.querySelectorAll('.xg_upload_hidden').forEach(function (field) { field.remove(); });
        var fields = Array.prototype.filter.call(form.querySelectorAll('input[type=file]'), function (field) { return field.name && ! field.disabled && field.files.length === 1; });
        var all = fields.reduce(function (sum, field) { return sum + field.files[0].size; }, 0), before = 0;
        for (var field of fields) {
            var file = field.files[0], isVideo = field.hasAttribute('data-video');
            var facts = isVideo ? await inspectVideo(file) : null;
            var key = await send(file, settings, function (part) { onProgress(Math.min(1, (before + part * file.size) / all)); }, item);
            before += file.size;
            addHidden(form, 'uploaded[' + field.name + ']', key);
            addHidden(form, 'uploadedName[' + field.name + ']', file.name);
            if (! facts) { continue; }
            addHidden(form, 'duration', facts.duration);
            if (facts.poster) {
                addHidden(form, 'uploaded[poster]', await send(facts.poster, settings, function () { }, item));
                addHidden(form, 'uploadedName[poster]', 'poster.jpg');
            }
        }
        // The files themselves are not sent again
        fields.forEach(function (field) { field.disabled = true; });
        return fields;
    }

    function showProgress(form, settings) {
        var box = form.querySelector('.xg_upload_progress');
        if (! box) {
            box = document.createElement('div');
            box.className = 'xg_upload_progress';
            box.setAttribute('role', 'status');
            form.appendChild(box);
        }
        box.innerHTML = '<progress max="1" value="0"></progress> <span></span>';
        box.lastChild.textContent = settings.texts.uploading;
        return box;
    }

    /** Submits a form after sending its files. The returned promise is resolved with true if the form was submitted. */
    async function submit(form, settings) {
        var box = showProgress(form, settings), buttons = form.querySelectorAll('[type=submit]');
        buttons.forEach(function (button) { button.disabled = true; });
        try {
            var fields = await prepare(form, settings, function (part) { box.firstChild.value = part; });
            box.firstChild.removeAttribute('value');
            HTMLFormElement.prototype.submit.call(form);
            // Someone who comes back to the page can use the form again
            window.addEventListener('pageshow', function () { restore(fields); }, { once: true });
            return true;
        } catch (error) {
            restore([]);
            box.innerHTML = '<p class="errordesc"></p>';
            box.firstChild.textContent = settings.texts[error.code] || settings.texts.failed;
            return false;
        }
        function restore(fields) {
            fields.forEach(function (field) { field.disabled = false; });
            buttons.forEach(function (button) { button.disabled = false; });
        }
    }

    document.addEventListener('submit', function (event) {
        var form = event.target;
        if (event.defaultPrevented || ! form.matches('form[data-upload]')) { return; }
        var hasFiles = Array.prototype.some.call(form.querySelectorAll('input[type=file]'), function (field) { return field.name && ! field.disabled && field.files.length === 1; });
        if (! hasFiles) { return; }
        event.preventDefault();
        submit(form, settingsOf(form));
    });

    // Other scripts, such as the quick-add dialogs, send their files the same way
    window.xgUploads = { send: send, prepare: prepare, submit: submit, inspectVideo: inspectVideo, inspectSong: inspectSong };

    // Many files at once ---------------------------------------------------------------------------

    function titleOf(name) { return name.replace(/\.\w{1,5}$/, '').replace(/[_]+/g, ' ').trim(); }

    class Uploader extends HTMLElement {
        connectedCallback() {
            if (this.items) { return; }
            var that = this;
            this.items = [];
            this.settings = settingsOf(this);
            this.input = this.querySelector('input[type=file]');
            this.list = this.querySelector('.xg_uploads');
            this.button = this.querySelector('.xg_uploads_add');
            this.template = this.querySelector('template');
            this.message = this.querySelector('.xg_uploads_message');
            this.input.addEventListener('change', function () { that.add(that.input.files); that.input.value = ''; });
            this.button.addEventListener('click', function () { that.finish(); });
            ['dragenter', 'dragover'].forEach(function (name) {
                that.addEventListener(name, function (event) {
                    if (! event.dataTransfer || Array.prototype.indexOf.call(event.dataTransfer.types, 'Files') < 0) { return; }
                    event.preventDefault();
                    that.classList.add('is-over');
                });
            });
            ['dragleave', 'drop'].forEach(function (name) { that.addEventListener(name, function (event) { if (name === 'drop' || ! that.contains(event.relatedTarget)) { that.classList.remove('is-over'); } }); });
            this.addEventListener('drop', function (event) {
                if (! event.dataTransfer || ! event.dataTransfer.files.length) { return; }
                event.preventDefault();
                that.add(event.dataTransfer.files);
            });
            this.warn = function (event) { if (that.items.length && ! that.isFinished) { event.preventDefault(); event.returnValue = ''; } };
            window.addEventListener('beforeunload', this.warn);
            this.removeAttribute('hidden');
        }

        disconnectedCallback() { window.removeEventListener('beforeunload', this.warn); }

        /** Adds files to the list and starts to send them; the member fills in their titles in the meantime. */
        add(files) {
            var limit = parseInt(this.getAttribute('data-max-items'), 10) || Infinity, that = this;
            this.message.textContent = '';
            Array.prototype.forEach.call(files, function (file) {
                if (that.items.length >= limit) { that.message.textContent = that.settings.texts.tooMany; return; }
                that.items.push(that.makeItem(file));
            });
            this.update();
            this.sendNext();
        }

        makeItem(file) {
            var that = this, row = this.template.content.firstElementChild.cloneNode(true), kind = this.getAttribute('data-type');
            var item = { file: file, row: row, state: 'waiting', key: null, facts: null, isCancelled: false };
            row.querySelector('[name=title]').value = titleOf(file.name);
            row.querySelector('.xg_upload_remove').addEventListener('click', function () { that.remove(item); });
            row.querySelector('.xg_upload_retry').addEventListener('click', function () { that.setState(item, item.key ? 'sent' : 'waiting'); that.update(); that.sendNext(); });
            this.list.appendChild(row);
            this.setState(item, 'waiting');
            var picture = row.querySelector('.xg_upload_picture');
            if (! this.isAccepted(file)) { this.setState(item, 'refused', 'wrongType'); return item; }
            if (file.size > this.settings.largest) { this.setState(item, 'refused', 'tooLarge'); return item; }
            if (kind === 'photos') {
                this.showPicture(picture, file);
            } else if (kind === 'videos') {
                item.inspection = inspectVideo(file).then(function (facts) {
                    item.facts = facts;
                    if (facts.poster) { that.showPicture(picture, facts.poster); }
                    if (facts.isPlayable === false) { row.querySelector('.xg_upload_note').textContent = that.settings.texts.cannotPlay; }
                });
            } else {
                inspectSong(file).then(function (facts) {
                    ['title', 'artist', 'album'].forEach(function (name) {
                        var field = row.querySelector('[name=' + name + ']');
                        if (field && facts[name] && (name !== 'title' || field.value === titleOf(file.name))) { field.value = facts[name]; }
                    });
                }).catch(function () { });
            }
            return item;
        }

        isAccepted(file) {
            var patterns = this.input.accept.split(',').map(function (pattern) { return pattern.trim().toLowerCase(); }), name = file.name.toLowerCase(), type = file.type.toLowerCase();
            return patterns.some(function (pattern) {
                if (pattern[0] === '.') { return name.slice(-pattern.length) === pattern; }
                return pattern.slice(-2) === '/*' ? type.indexOf(pattern.slice(0, -1)) === 0 : type === pattern;
            });
        }

        showPicture(place, blob) {
            var image = new Image();
            image.alt = '';
            image.onload = function () { URL.revokeObjectURL(image.src); };
            image.src = URL.createObjectURL(blob);
            place.textContent = '';
            place.appendChild(image);
        }

        setState(item, state, code) {
            var texts = this.settings.texts, row = item.row;
            item.state = state;
            row.setAttribute('data-state', state);
            row.querySelector('.xg_upload_state').textContent = code ? texts[code] || texts.failed : { waiting: texts.waiting, sending: texts.uploading, sent: texts.sent, adding: texts.adding, added: texts.added }[state] || '';
            row.querySelector('progress').hidden = state !== 'sending';
            row.querySelector('.xg_upload_retry').hidden = state !== 'failed';
        }

        remove(item) {
            item.isCancelled = true;
            if (item.request) { item.request.abort(); }
            this.items.splice(this.items.indexOf(item), 1);
            item.row.remove();
            this.update();
            this.sendNext();
        }

        /** Sends the files one after the other. */
        async sendNext() {
            if (this.isSending) { return; }
            var that = this, item = this.items.find(function (item) { return item.state === 'waiting'; });
            if (! item) { return; }
            this.isSending = true;
            this.setState(item, 'sending');
            var progress = item.row.querySelector('progress');
            try {
                item.key = await send(item.file, this.settings, function (part) { progress.value = part; }, item);
                this.setState(item, 'sent');
            } catch (error) {
                if (! item.isCancelled) { this.setState(item, error.code === 'tooLarge' ? 'refused' : 'failed', error.code); }
            }
            this.isSending = false;
            this.update();
            if (this.isWanted) { this.finish(); }
            this.sendNext();
        }

        update() {
            this.button.disabled = this.isAdding || ! this.items.some(function (item) { return item.state !== 'refused'; });
            this.classList.toggle('has-items', this.items.length > 0);
        }

        /** Adds the files to the network as soon as all of them have been sent. */
        async finish() {
            this.isWanted = true;
            this.message.textContent = '';
            if (this.isAdding) { return; }
            if (this.items.some(function (item) { return item.state === 'waiting' || item.state === 'sending'; })) { this.message.textContent = this.settings.texts.finishing; return; }
            this.isWanted = false;
            this.isAdding = true;
            this.update();
            for (var item of this.items.slice()) {
                if (item.state === 'sent') { await this.addToNetwork(item); }
            }
            this.isAdding = false;
            this.update();
            if (this.items.length && this.items.every(function (item) { return item.state === 'added'; })) {
                this.isFinished = true;
                window.location = this.getAttribute('data-success-url');
            }
        }

        async addToNetwork(item) {
            this.setState(item, 'adding');
            var data = new FormData();
            this.querySelectorAll('.xg_uploads_shared [name]').forEach(function (field) { if (field.type !== 'checkbox' && field.type !== 'radio' || field.checked) { data.append(field.name, field.value); } });
            item.row.querySelectorAll('[name]').forEach(function (field) { data.append(field.name, field.value); });
            data.append('uploaded[content]', item.key);
            data.append('uploadedName[content]', item.file.name);
            try {
                await item.inspection;
                if (item.facts) {
                    data.append('duration', item.facts.duration);
                    if (item.facts.poster) {
                        data.append('uploaded[poster]', await send(item.facts.poster, this.settings, function () { }));
                        data.append('uploadedName[poster]', 'poster.jpg');
                    }
                }
                var answer = await fetch(this.getAttribute('data-url'), { method: 'POST', body: data, credentials: 'same-origin' });
                if (answer.status === 201 || answer.status === 202) { this.setState(item, 'added'); return; }
                // The file is used up; it has to be sent again
                item.key = null;
                var text = await answer.text();
                if (text.indexOf('media-uploader:5') >= 0) { this.setState(item, 'refused', 'wrongType'); }
                else { this.setState(item, 'failed', text.indexOf('media-uploader:3') >= 0 ? 'signedOut' : 'failed'); }
            } catch (error) {
                this.setState(item, 'failed', 'failed');
            }
        }
    }

    if (window.customElements) { customElements.define('xg-uploader', Uploader); }
})();
