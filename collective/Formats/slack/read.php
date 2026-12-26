<?php
namespace Collective;

/**
 * Reads the conversations of a team from Slack. The first message of a thread becomes a post, its answers comments.
 *
 *     $parts['users.json'] = '[{"id":"U1","name":"ada","profile":{"real_name":"Ada L.","email":"ada@x.example"}}]';
 *     $parts['channels.json'] = '[{"name":"garden","purpose":{"value":"All that grows"}}]';
 *     $parts['garden/2019-05-01.json'] = '[{"type":"message","user":"U1","text":"Roses *red*","ts":"1556704800.000100","thread_ts":"1556704800.000100"},{"type":"message","user":"U1","text":"More","ts":"1556704900.000200","thread_ts":"1556704800.000100"},{"type":"message","subtype":"channel_join","user":"U1","text":"x","ts":"1.1"}]';
 *     [$space, $one, $two] = iterator_to_array(Formats::get('slack')->read(archive($parts)), false);
 *     [$space['kind'], $space['title'], $space['summary']]  →  ['space', 'garden', 'All that grows']
 *     [$one['kind'], $one['text'], $one['person'], $one['published'], $one['place']]  →  ['post', '<p>Roses <strong>red</strong></p>', ['name' => 'ada', 'title' => 'Ada L.', 'email' => 'ada@x.example', 'id' => 'U1'], 1556704800, ['id' => 'channel-garden', 'title' => 'garden']]
 *     [$two['kind'], $two['about'] === $one['id']]  →  ['comment', true]
 */
return function (Archive $files): \Generator {
    $word = Formats::get('slack');
    $people = [];
    foreach (Json::items($files->take($files->names('~(^|/)users\.json$~')[0])) as $one) { $people[$one['id'] ?? ''] = array_filter(['name' => (string) ($one['name'] ?? ''), 'title' => (string) ($one['profile']['real_name'] ?? $one['real_name'] ?? ''), 'email' => (string) ($one['profile']['email'] ?? ''), 'id' => (string) ($one['id'] ?? '')]); }
    $names = array_map(static fn ($one) => $one['title'] ?? $one['name'] ?? '', $people);
    $channels = $files->names('~(^|/)channels\.json$~')[0];
    foreach (Json::items($files->take($channels)) as $channel) {
        $name = (string) ($channel['name'] ?? '');
        if ($name === '') { continue; }
        yield ['id' => "channel-$name", 'kind' => 'space', 'title' => $name, 'summary' => (string) ($channel['purpose']['value'] ?? '') ?: (string) ($channel['topic']['value'] ?? ''), 'published' => (int) ($channel['created'] ?? 0) ?: null];
        $folder = preg_replace('~channels\.json$~', '', $channels) . $name;
        foreach ($files->names('~^' . preg_quote($folder, '~') . '/\d{4}-\d\d-\d\d\.json$~') as $day) {
            foreach (Json::items($files->take($day)) as $one) {
                if (($one['type'] ?? '') !== 'message' || in_array($one['subtype'] ?? '', ['channel_join', 'channel_leave', 'channel_topic', 'channel_purpose', 'channel_name', 'channel_archive', 'pinned_item', 'tombstone'], true) || (string) ($one['text'] ?? '') === '' && empty($one['files'])) { continue; }
                $time = (string) ($one['ts'] ?? '');
                $thread = (string) ($one['thread_ts'] ?? $time);
                yield ['id' => "$name/$time", 'kind' => $thread === $time ? 'post' : 'comment', 'about' => $thread === $time ? null : "$name/$thread", 'text' => $word->text((string) ($one['text'] ?? ''), $names), 'published' => (int) $time ?: null, 'place' => ['id' => "channel-$name", 'title' => $name], 'person' => $people[$one['user'] ?? ''] ?? ['title' => (string) ($one['username'] ?? $one['user_profile']['real_name'] ?? '')],
                    'files' => array_values(array_filter(array_map(static fn ($file) => isset($file['url_private_download']) || isset($file['url_private']) ? ['source' => (string) ($file['url_private_download'] ?? $file['url_private']), 'name' => (string) ($file['name'] ?? '')] : null, (array) ($one['files'] ?? []))))];
            }
        }
    }
};
