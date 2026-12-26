<?php
namespace Collective;

/**
 * Adds what search engines need to list a video: preview, date, length and where it is.
 *
 *     $facts = Thing::described(make('video', ['title' => 'Sowing', 'from' => 'file', 'video' => ['url' => '/files/a.mp4', 'type' => 'video/mp4', 'duration' => 75, 'poster' => '/files/a.jpg']]));
 *     [str_ends_with($facts['contentUrl'], '/files/a.mp4'), $facts['duration'], isset($facts['uploadDate'])]  →  [true, 'PT1M15S', true]
 */
return function (Thing $video, \Closure $full): array {
    $file = $video->from === 'web' ? null : (File::list($video->video)[0] ?? null);
    $length = (int) ($file['duration'] ?? 0);
    $picture = $video->picture ?: ($file['poster'] ?? '');
    $embed = is_array($video->embed) ? $video->embed : null;
    return ['uploadDate' => Time::iso($video->published), 'thumbnailUrl' => $picture !== '' ? [$full($picture)] : null, 'contentUrl' => $file ? $full((string) $file['url']) : null, 'embedUrl' => $embed['source'] ?? null, 'duration' => $length ? 'PT' . ($length >= 60 ? intdiv($length, 60) . 'M' : '') . ($length % 60) . 'S' : null];
};
