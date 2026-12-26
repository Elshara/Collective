<?php
namespace Collective;

/**
 * Reads notes.
 *
 *     $notes = '[{"id":"a","text":"Roses #garden\nhttps://x.example","createdAt":"2023-05-01T10:00:00.000Z","files":[{"url":"https://m.example/a.png","name":"a.png","comment":"A rose","type":"image/png"}],"replyId":null,"renoteId":null,"visibility":"public","cw":null},{"id":"b","text":null,"createdAt":"2023-05-01T10:00:00.000Z","renoteId":"z","visibility":"public"},{"id":"c","text":"More","createdAt":"2023-05-01T10:00:00.000Z","replyId":"a","visibility":"home"}]';
 *     [$one, $two, $three] = iterator_to_array(Formats::get('misskey')->read(file_called($notes, 'notes.json')), false);
 *     [$one['kind'], $one['text'], $one['tags'], $one['files'][0]['alt'], $one['published']]  →  ['post', "Roses #garden\nhttps://x.example", ['garden'], 'A rose', 1682935200]
 *     [$two['kind'], $three['kind'], $three['about']]  →  ['repeat', 'comment', 'a']
 */
return function (Archive $files): \Generator {
    $own = [];
    foreach (Json::items($files->take($files->names()[0])) as $one) {
        if (! is_array($one) || ! isset($one['id'])) { continue; }
        $own[$one['id']] = true;
        $text = (string) ($one['text'] ?? '');
        $reply = (string) ($one['replyId'] ?? '');
        preg_match_all('/(?<![\w&\/])#([\p{L}\p{N}_]+)/u', $text, $tags);
        $isRepeat = $text === '' && ! empty($one['renoteId']) && empty($one['files']);
        yield ['id' => (string) $one['id'], 'kind' => ($one['visibility'] ?? '') === 'specified' ? 'letter' : ($isRepeat ? 'repeat' : ($reply === '' ? (empty($one['poll']['choices']) ? 'post' : 'poll') : (isset($own[$reply]) ? 'comment' : 'answer'))), 'text' => $text, 'format' => 'plain', 'title' => empty($one['poll']['choices']) ? '' : Text::excerpt($text, 200),
            'published' => strtotime((string) ($one['createdAt'] ?? '')) ?: null, 'about' => isset($own[$reply]) ? $reply : null, 'audience' => ($one['visibility'] ?? '') === 'followers' ? 'followers' : null, 'tags' => $tags[1], 'person' => ['isMe' => true],
            'files' => array_map(static fn ($file) => ['source' => (string) ($file['url'] ?? ''), 'alt' => (string) ($file['comment'] ?? ''), 'type' => (string) ($file['type'] ?? '')], (array) ($one['files'] ?? [])),
            'values' => array_filter(['warning' => (string) ($one['cw'] ?? ''), 'options' => array_map(static fn ($choice) => (string) ($choice['text'] ?? ''), (array) ($one['poll']['choices'] ?? []))])];
    }
};
