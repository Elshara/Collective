<?php
namespace Collective;

/**
 * Returns all files that belong to an idea and that the person may see, with complete addresses.
 *
 *     $song = make('song', ['title' => 'Rain', 'sound' => ['url' => '/files/a/rain.mp3', 'type' => 'audio/mpeg', 'name' => 'rain.mp3', 'size' => 5]]);
 *     Idea::files($song)  →  [['url' => 'https://network.example/files/a/rain.mp3', 'type' => 'audio/mpeg', 'name' => 'rain.mp3', 'alt' => '', 'size' => 5, 'width' => 0, 'height' => 0, 'duration' => 0]]
 *     Idea::files(make('post'))  →  []
 */
return function (Idea $idea): array {
    $files = [];
    foreach (Field::all($idea->kind) as $name => $field) {
        if (! $field->type()->is('files') || ! $field->applies($idea->data + $idea->row()) || ! Field::visible($field, $idea)) { continue; }
        foreach (File::list($idea->$name) as $file) {
            $url = (string) $file['url'];
            $files[] = ['url' => str_starts_with($url, '/') ? Request::origin() . $url : $url, 'type' => (string) ($file['type'] ?? 'application/octet-stream'), 'name' => (string) ($file['name'] ?? ''), 'alt' => (string) ($file['alt'] ?? ''), 'size' => (int) ($file['size'] ?? 0), 'width' => (int) ($file['width'] ?? 0), 'height' => (int) ($file['height'] ?? 0), 'duration' => (int) round((float) ($file['duration'] ?? 0))];
        }
    }
    return $files;
};
