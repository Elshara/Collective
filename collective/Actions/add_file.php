<?php
namespace Collective;

/** Takes a file that has arrived in parts (see Scripts/upload.js), checks it and keeps it for the person. */
return ['title' => 'Keep a file', 'inner' => true, 'silent' => true, 'on' => 'nothing', 'group' => 'account', 'who' => ['member'], 'takes' => ['upload', 'name', 'picture', 'seconds', 'width', 'height'], 'limit' => [300, 3600],
    'do' => static function (mixed $nothing, array $values, Person $person, Outcome $outcome): void {
        // The key begins with a mark of the person who has sent the file
        $take = static fn (string $key, string $name): ?array => str_starts_with($key, substr(hash_hmac('sha256', $person->name, Config::key('uploads')), 0, 8)) ? Uploads::take($key, $name) : null;
        $entry = $take((string) ($values['upload'] ?? ''), (string) ($values['name'] ?? '')) ?? throw new Problem(t('This file is not there any more. Please choose it again.'));
        $file = File::add($entry['tmp_name'], $entry['name'] === '' ? 'file' : $entry['name'], $person);
        // The browser has looked into a video or a sound, see Scripts/glance.js
        if (preg_match('~^(audio|video)/~', $file['type'])) {
            $seen = ['duration' => (float) ($values['seconds'] ?? 0), 'width' => (int) ($values['width'] ?? 0), 'height' => (int) ($values['height'] ?? 0)];
            $still = $take((string) ($values['picture'] ?? ''), pathinfo($file['name'], PATHINFO_FILENAME) . '.jpg');
            try { if ($still) { $still = File::add($still['tmp_name'], $still['name'], $person); $seen['poster'] = str_starts_with($still['type'], 'image/') ? $still['url'] : ''; } } catch (Problem) { } // the video is fine without it
            $file = File::note($file, $seen);
        }
        $shown = $file['poster'] ?? (str_starts_with($file['type'], 'image/') ? $file['url'] : null);
        $outcome->result = $file + ['small' => $shown ? File::resized($shown, 240) : null, 'shows' => (string) File::gallery([$file])];
        $outcome->message = t('The file has arrived.');
    }];
