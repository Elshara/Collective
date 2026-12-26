<?php
namespace Collective;

/**
 * Reads photos from Flickr.
 *
 *     $photo = '{"id":"123","name":"Red","description":"A &amp; B","date_taken":"2019-05-01 12:00:00","date_imported":"2019-05-02 10:00:00","photopage":"https://www.flickr.com/photos/ada/123/","original":"https://live.staticflickr.com/1/123_o.jpg","license":"Attribution License","geo":[{"latitude":"41.9","longitude":"12.5"}],"tags":[{"tag":"roses"}],"privacy":"public"}';
 *     $files = archive(['photo_123.json' => $photo, 'photo_124.json' => str_replace(['123', 'public"'], ['124', 'private"'], $photo), 'red_124_o.jpg' => 'x', 'albums.json' => '{"albums":[{"id":"9","title":"Garden","photos":["123","124"]}]}']);
 *     [$one, $two, $album] = iterator_to_array(Formats::get('flickr')->read($files), false);
 *     [$one['title'], $one['text'], $one['tags'], $one['files'][0]['source'], $one['values'], $two['files'][0]['source'], $two['audience']]  →  ['Red', 'A & B', ['roses'], 'https://live.staticflickr.com/1/123_o.jpg', ['taken' => '2019-05-01', 'spot' => ['latitude' => 41.9, 'longitude' => 12.5]], 'red_124_o.jpg', 'me']
 *     [$album['kind'], $album['title'], $album['holds']]  →  ['album', 'Garden', ['123', '124']]
 */
return function (Archive $files): \Generator {
    $plain = static fn (mixed $text): string => html_entity_decode((string) $text, ENT_QUOTES | ENT_HTML5, 'UTF-8');
    $places = [];
    foreach ($files->names('~_\d+_o\.\w+$|(^|/)\d+_o\.\w+$|_\d{6,}\.(jpe?g|png|gif|mp4|mov)$~i') as $name) { if (preg_match('/(\d+)(?:_o)?\.\w+$/', $name, $match)) { $places[$match[1]] = $name; } }
    foreach ($files->names('~(^|/)photo_\d+\.json$~') as $name) {
        $one = json_decode($files->text($name), true);
        if (! isset($one['id'])) { continue; }
        $spot = $one['geo'][0] ?? $one['geo'] ?? null;
        $taken = substr((string) ($one['date_taken'] ?? ''), 0, 10);
        yield ['id' => (string) $one['id'], 'url' => (string) ($one['photopage'] ?? ''), 'kind' => 'photo', 'title' => $plain($one['name'] ?? ''), 'text' => $plain($one['description'] ?? ''), 'format' => 'plain', 'tags' => array_column((array) ($one['tags'] ?? []), 'tag'), 'published' => strtotime(($one['date_imported'] ?? $one['date_taken'] ?? '') . ' UTC') ?: null, 'audience' => ($one['privacy'] ?? 'public') === 'public' ? null : 'me', 'person' => ['isMe' => true],
            'files' => [['source' => $places[(string) $one['id']] ?? (string) ($one['original'] ?? '')]], 'values' => array_filter(['taken' => str_starts_with($taken, '0') ? '' : $taken, 'spot' => isset($spot['latitude'], $spot['longitude']) ? ['latitude' => (float) $spot['latitude'], 'longitude' => (float) $spot['longitude']] : null])];
    }
    foreach ($files->names('~(^|/)albums\.json$~') as $name) {
        foreach (Json::items($files->take($name), 'albums') as $one) { yield ['id' => 'album-' . ($one['id'] ?? ''), 'url' => (string) ($one['url'] ?? ''), 'kind' => 'album', 'title' => $plain($one['title'] ?? ''), 'text' => $plain($one['description'] ?? ''), 'format' => 'plain', 'published' => (int) ($one['created'] ?? 0) ?: null, 'person' => ['isMe' => true], 'holds' => array_values(array_filter(array_map('strval', (array) ($one['photos'] ?? []))))]; }
    }
};
