<?php
namespace Collective;

/**
 * Reads messages. Those of a channel or a group become posts and their answers comments; what two people have written to each
 * other is a private letter.
 *
 *     $messages = [['id' => 1, 'type' => 'service', 'action' => 'create_channel'], ['id' => 2, 'type' => 'message', 'date_unixtime' => '1556704800', 'from' => 'Ada', 'from_id' => 'user7', 'photo' => 'photos/a.jpg', 'text' => ['Red ', ['type' => 'hashtag', 'text' => '#roses']]], ['id' => 3, 'type' => 'message', 'date_unixtime' => '1556704900', 'from' => 'Ben', 'from_id' => 'user8', 'reply_to_message_id' => 2, 'text' => 'Nice']];
 *     $files = archive(['x/result.json' => json_encode(['name' => 'Garden', 'type' => 'public_supergroup', 'messages' => $messages]), 'x/photos/a.jpg' => 'x']);
 *     [$one, $two] = iterator_to_array(Formats::get('telegram')->read($files), false);
 *     [$one['kind'], $one['text'], $one['tags'], $one['files'][0]['source'], $one['person'], $one['published'], $one['place']]  →  ['post', '<p>Red #roses</p>', ['roses'], 'x/photos/a.jpg', ['title' => 'Ada', 'id' => 'user7'], 1556704800, ['title' => 'Garden']]
 *     [$two['kind'], $two['about']]  →  ['comment', $one['id']]
 */
return function (Archive $files): \Generator {
    $word = Formats::get('telegram');
    $name = $files->names('~(^|/)result\.json$~')[0];
    $folder = ltrim(dirname($name) . '/', './');
    $chat = ['type' => '', 'name' => ''];
    foreach ($files->parts($name) as $part) { foreach (array_keys($chat) as $key) { if (preg_match('/"' . $key . '"\s*:\s*("(?:[^"\\\\]|\\\\.)*")/', substr($part, 0, 4000), $match)) { $chat[$key] = (string) json_decode($match[1]); } } break; }
    $read = static function (iterable $messages, string $type, string $title) use ($word, $folder): \Generator {
        $isOpen = (bool) preg_match('/channel|group/', $type);
        $known = [];
        foreach ($messages as $one) {
            if (! is_array($one) || ($one['type'] ?? '') !== 'message') { continue; }
            $id = "$title/" . ($one['id'] ?? 0);
            $list = [];
            foreach (['photo', 'file'] as $key) { if (is_string($one[$key] ?? null) && ! str_starts_with($one[$key], '(')) { $list[] = ['source' => $folder . $one[$key], 'name' => (string) ($one['file_name'] ?? '')]; } }
            $text = $one['text'] ?? '';
            $plain = is_array($text) ? implode('', array_map(static fn ($part) => is_array($part) ? (string) ($part['text'] ?? '') : $part, $text)) : (string) $text;
            $poll = $one['poll'] ?? null;
            if ($plain === '' && ! $list && ! $poll) { continue; }
            $about = "$title/" . ($one['reply_to_message_id'] ?? '');
            $known[$id] = true;
            yield ['id' => $id, 'kind' => ! $isOpen ? 'letter' : ($poll ? 'poll' : (isset($known[$about]) ? 'comment' : 'post')), 'about' => $isOpen && isset($known[$about]) ? $about : null, 'title' => $poll ? (string) ($poll['question'] ?? '') : '', 'text' => $plain === '' ? '' : $word->text($text), 'tags' => Text::tags($plain), 'published' => (int) ($one['date_unixtime'] ?? 0) ?: (strtotime((string) ($one['date'] ?? '')) ?: null),
                'place' => $isOpen ? ['title' => $title] : null, 'person' => array_filter(['title' => (string) ($one['from'] ?? ''), 'id' => (string) ($one['from_id'] ?? '')]), 'files' => $list, 'values' => $poll ? ['options' => array_map(static fn ($option) => (string) ($option['text'] ?? ''), (array) ($poll['answers'] ?? []))] : []];
        }
    };
    // Either one chat, or all of an account
    if ($chat['type'] !== '' && $chat['name'] !== '') { yield from $read(Json::items($files->take($name), 'messages'), $chat['type'], $chat['name']); return; }
    foreach (Json::items($files->take($name), 'list') as $one) { if (is_array($one['messages'] ?? null)) { yield from $read($one['messages'], (string) ($one['type'] ?? ''), (string) ($one['name'] ?? '')); } }
};
