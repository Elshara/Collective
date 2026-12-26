<?php
namespace Collective;

/**
 * Returns all files that belong to a thing and that the person may see, with complete addresses.
 *
 *     $song = make('song', ['title' => 'Rain', 'sound' => ['url' => '/files/a/rain.mp3', 'type' => 'audio/mpeg', 'name' => 'rain.mp3', 'size' => 5]]);
 *     Thing::files($song)  →  [['url' => 'https://network.example/files/a/rain.mp3', 'type' => 'audio/mpeg', 'name' => 'rain.mp3', 'alt' => '', 'size' => 5, 'width' => 0, 'height' => 0, 'duration' => 0]]
 *     Thing::files(make('post'))  →  []
 */
return function (Thing $thing): array {
    $files = [];
    foreach (Field::all($thing->kind) as $name => $field) {
        if (! $field->type()->is('files') || ! $field->applies($thing->data + $thing->row()) || ! Field::visible($field, $thing)) { continue; }
        foreach (File::list($thing->$name) as $file) {
            $url = (string) $file['url'];
            $files[] = ['url' => str_starts_with($url, '/') ? Request::origin() . $url : $url, 'type' => (string) ($file['type'] ?? 'application/octet-stream'), 'name' => (string) ($file['name'] ?? ''), 'alt' => (string) ($file['alt'] ?? ''), 'size' => (int) ($file['size'] ?? 0), 'width' => (int) ($file['width'] ?? 0), 'height' => (int) ($file['height'] ?? 0), 'duration' => (int) round((float) ($file['duration'] ?? 0))];
        }
    }
    return $files;
};
