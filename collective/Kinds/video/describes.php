<?php
namespace Collective;

/**
 * Adds what search engines need to list a video: preview, date, length and where it is.
 *
 *     $facts = Idea::described(make('video', ['title' => 'Sowing', 'from' => 'file', 'video' => ['url' => '/files/a.mp4', 'type' => 'video/mp4', 'duration' => 75, 'poster' => '/files/a.jpg']]));
 *     [str_ends_with($facts['contentUrl'], '/files/a.mp4'), $facts['duration'], isset($facts['uploadDate'])]  →  [true, 'PT1M15S', true]
 */
return function (Idea $video, \Closure $full): array {
    $file = $video->from === 'web' ? null : (File::list($video->video)[0] ?? null);
    return ['uploadDate' => Time::iso($video->published), 'thumbnailUrl' => $video->picture !== '' ? [$full($video->picture)] : null, 'contentUrl' => $file ? $full((string) $file['url']) : null, 'embedUrl' => $video->player()?->source, 'duration' => Time::period($video->length())];
};
