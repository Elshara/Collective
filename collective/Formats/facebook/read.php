<?php
namespace Collective;

/**
 * Reads the posts, albums and events in an archive from Facebook. See the longer example in test/words/Formats/facebook/read.php
 */
return function (Archive $files): \Generator {
    $fixed = Formats::get('facebook')->part('fixed');
    $person = ['isMe' => true];
    $spot = static fn (mixed $place): ?array => is_array($place) && ! empty($place['name']) ? array_filter(['address' => trim(($place['name'] ?? '') . (empty($place['address']) ? '' : ', ' . $place['address'])), 'latitude' => $place['coordinate']['latitude'] ?? null, 'longitude' => $place['coordinate']['longitude'] ?? null]) : null;
    foreach ($files->names('~(^|/)posts/(your_posts|your_uncategorized_photos|your_videos)[^/]*\.json$~') as $name) {
        foreach (Json::items($files->take($name)) as $n => $one) {
            if (! is_array($one)) { continue; }
            $one = $fixed($one);
            $text = '';
            foreach ((array) ($one['data'] ?? []) as $part) { if (is_string($part['post'] ?? null)) { $text = $part['post']; } }
            $list = $values = [];
            $title = '';
            foreach ((array) ($one['attachments'] ?? []) as $attachment) {
                foreach ((array) ($attachment['data'] ?? []) as $part) {
                    if (isset($part['media']['uri'])) { $alt = (string) ($part['media']['description'] ?? ''); $list[] = ['source' => (string) $part['media']['uri'], 'alt' => $alt === $text ? '' : $alt]; }
                    if (! empty($part['external_context']['url'])) { $values['web'] = (string) $part['external_context']['url']; $title = (string) ($part['external_context']['name'] ?? ''); }
                    if (isset($part['place'])) { $values['spot'] = $spot($part['place']); }
                }
            }
            if (isset($one['media']['uri'])) { $list[] = ['source' => (string) $one['media']['uri'], 'alt' => (string) ($one['media']['description'] ?? '')]; }
            if ($text === '' && ! $list && empty($values['web'])) { continue; }
            $time = (int) ($one['timestamp'] ?? $one['creation_timestamp'] ?? 0);
            yield ['id' => "post:$time:" . md5($text . json_encode($list)), 'kind' => isset($values['web']) && ! $list ? 'bookmark' : 'post', 'title' => $title, 'text' => $text, 'format' => 'plain', 'published' => $time ?: null, 'person' => $person, 'files' => $list, 'values' => array_filter($values)];
        }
    }
    foreach ($files->names('~(^|/)posts/album/\d+\.json$~') as $name) {
        $album = $fixed((array) json_decode($files->text($name), true));
        $holds = [];
        foreach ((array) ($album['photos'] ?? []) as $n => $photo) {
            $holds[] = $id = "$name:$n";
            yield ['id' => $id, 'kind' => 'photo', 'title' => '', 'text' => (string) ($photo['description'] ?? ''), 'format' => 'plain', 'published' => (int) ($photo['creation_timestamp'] ?? 0) ?: null, 'person' => $person, 'files' => [['source' => (string) ($photo['uri'] ?? ''), 'alt' => '']]];
        }
        if ($holds) { yield ['id' => $name, 'kind' => 'album', 'title' => (string) ($album['name'] ?? ''), 'text' => (string) ($album['description'] ?? ''), 'format' => 'plain', 'published' => (int) ($album['last_modified_timestamp'] ?? 0) ?: null, 'person' => $person, 'holds' => $holds]; }
    }
    foreach ($files->names('~(^|/)events/your_events\.json$~') as $name) {
        foreach (Json::items($files->take($name), 'your_events_v2') as $one) {
            $one = $fixed((array) $one);
            yield ['id' => 'event:' . ($one['start_timestamp'] ?? '') . ':' . ($one['name'] ?? ''), 'kind' => 'event', 'title' => (string) ($one['name'] ?? ''), 'text' => (string) ($one['description'] ?? ''), 'format' => 'plain', 'published' => (int) ($one['create_timestamp'] ?? $one['start_timestamp'] ?? 0) ?: null, 'person' => $person,
                'values' => array_filter(['time' => array_filter(['from' => (int) ($one['start_timestamp'] ?? 0), 'to' => (int) ($one['end_timestamp'] ?? 0)]), 'where' => 'spot', 'spot' => $spot($one['place'] ?? null)])];
        }
    }
};
