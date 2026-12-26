<?php
namespace Collective;

/**
 * Remembers more about a file than can be seen from outside: how long a video or a sound is, how large, and a picture of
 * it ("poster"). Returns what a field remembers about the file, with that.
 *
 *     $video = File::add(file_called('a video', 'Sowing.mp4')->path, 'Sowing.mp4', ada());
 *     $still = File::add(picture(), 'still.png', ada());
 *     $video = File::note($video, ['duration' => 75.4, 'width' => 1920, 'height' => 1080, 'poster' => $still['url']]);
 *     [$video['duration'], $video['width'], $video['poster'] === $still['url']]  →  [75.4, 1920, true]
 *     Person::current(ada());
 *     File::own($video['id']) == $video  →  true
 *     File::note($video, ['duration' => -5, 'poster' => 'https://other.example/a.png'])['duration']  →  75.4
 */
return function (array $file, array $more): array {
    $facts = array_filter(['duration' => min(8640000, round((float) ($more['duration'] ?? 0), 2)), 'width' => min(100000, (int) ($more['width'] ?? 0)), 'height' => min(100000, (int) ($more['height'] ?? 0))], static fn ($number) => $number > 0);
    $poster = (string) ($more['poster'] ?? '');
    if (empty($file['id']) || ! str_starts_with($poster, '/files/')) { $poster = ''; }
    if ($poster !== '') {
        $data = json_decode((string) Db::value('SELECT data FROM {file} WHERE id = ?', [$file['id']]), true) ?: [];
        $facts['data'] = json_encode(['poster' => $poster] + $data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }
    if ($facts && ! empty($file['id'])) { Db::update('file', $facts, ['id' => $file['id']]); }
    unset($facts['data']);
    return $facts + ($poster === '' ? [] : ['poster' => $poster]) + $file;
};
