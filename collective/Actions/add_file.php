<?php
namespace Collective;

/** Takes a file that has arrived in parts (see Scripts/upload.js), checks it and keeps it for the person. */
return ['title' => 'Keep a file', 'inner' => true, 'silent' => true, 'on' => 'nothing', 'group' => 'account', 'who' => ['member'], 'takes' => ['upload', 'name'], 'limit' => [300, 3600],
    'do' => static function (mixed $nothing, array $values, Person $person, Outcome $outcome): void {
        $entry = Uploads::take((string) ($values['upload'] ?? ''), (string) ($values['name'] ?? ''));
        if (! $entry || ! str_starts_with((string) $values['upload'], substr(hash_hmac('sha256', $person->name, Config::key('uploads')), 0, 8))) { throw new Problem(t('This file is not there any more. Please choose it again.')); }
        $file = File::add($entry['tmp_name'], $entry['name'] === '' ? 'file' : $entry['name'], $person);
        $outcome->result = $file + ['small' => str_starts_with($file['type'], 'image/') ? File::resized($file['url'], 240) : null, 'shows' => (string) File::gallery([$file])];
        $outcome->message = t('The file has arrived.');
    }];
