<?php
namespace Collective;

/**
 * Adds the recording and the artist.
 *
 *     str_ends_with(Thing::described(make('song', ['sound' => ['url' => '/files/a.mp3', 'type' => 'audio/mpeg']]))['contentUrl'], '/files/a.mp3')  →  true
 */
return function (Thing $song, \Closure $full): array {
    $file = File::list($song->sound)[0] ?? [];
    $length = (int) ($file['duration'] ?? 0);
    return ['contentUrl' => isset($file['url']) ? $full((string) $file['url']) : null, 'encodingFormat' => $file['type'] ?? null, 'duration' => $length ? 'PT' . intdiv($length, 60) . 'M' . ($length % 60) . 'S' : null, 'genre' => $song->genre ?: null, 'creator' => $song->artist ? ['@type' => 'MusicGroup', 'name' => $song->artist] : null];
};
