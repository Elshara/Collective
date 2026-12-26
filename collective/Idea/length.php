<?php
namespace Collective;

/**
 * Returns how long the video or the sound of an idea is, in seconds, or 0.
 *
 *     Idea::length(make('song', ['title' => 'Rain', 'sound' => ['url' => '/files/a/rain.mp3', 'type' => 'audio/mpeg', 'duration' => 75.4]]))  →  75
 *     Idea::length(make('photo', ['title' => 'Rain']))  →  0
 */
return function (Idea $idea): int {
    foreach (Field::all($idea->kind) as $name => $field) {
        if (! $field->type()->is('files') || empty($idea->data[$name])) { continue; }
        foreach (File::list($idea->data[$name]) as $file) { if (preg_match('~^(audio|video)/~', (string) ($file['type'] ?? '')) && ! empty($file['duration'])) { return max(1, (int) round((float) $file['duration'])); } }
    }
    return 0;
};
