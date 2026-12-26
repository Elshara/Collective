<?php
namespace Collective;

/**
 * Reads the posts in an archive. See the longer example in test/words/Formats/mastodon/read.php
 */
return function (Archive $files): \Generator {
    $find = static fn (string $name): string => $files->names('~(^|/)' . preg_quote($name, '~') . '$~')[0] ?? '';
    $actor = $find('actor.json') === '' ? [] : (array) json_decode($files->text($find('actor.json')), true);
    $me = (string) ($actor['id'] ?? '');
    $person = array_filter(['name' => (string) ($actor['preferredUsername'] ?? ''), 'title' => (string) ($actor['name'] ?? ''), 'url' => (string) ($actor['url'] ?? $me), 'isMe' => true]);
    $time = static fn (mixed $text): ?int => is_string($text) ? (strtotime($text) ?: null) : null;
    foreach (Json::items($files->take($find('outbox.json')), 'orderedItems') as $one) {
        $note = $one['object'] ?? null;
        if (($one['type'] ?? '') === 'Announce') {
            $url = (string) (is_array($note) ? $note['url'] ?? $note['id'] ?? '' : $note);
            yield ['id' => (string) ($one['id'] ?? $url), 'kind' => 'repeat', 'published' => $time($one['published'] ?? null), 'person' => $person, 'values' => ['web' => $url]];
            continue;
        }
        if (($one['type'] ?? '') !== 'Create' || ! is_array($note)) { continue; }
        $to = array_map('strval', array_merge((array) ($note['to'] ?? $one['to'] ?? []), (array) ($note['cc'] ?? $one['cc'] ?? [])));
        $isPublic = (bool) preg_grep('~(#|^as:|^)Public$~', $to);
        $reply = (string) (is_string($note['inReplyTo'] ?? null) ? $note['inReplyTo'] : '');
        $isOwn = $reply !== '' && $me !== '' && str_starts_with($reply, $me);
        $options = (array) ($note['oneOf'] ?? $note['anyOf'] ?? []);
        $kind = ! $isPublic && ! preg_grep('~/followers$~', $to) ? 'letter' : ($isOwn ? 'comment' : ($reply !== '' ? 'answer' : ($options ? 'poll' : (($note['type'] ?? '') === 'Article' ? 'article' : 'post'))));
        $text = (string) ($note['content'] ?? '');
        yield ['id' => (string) ($note['id'] ?? $one['id'] ?? ''), 'url' => (string) (is_string($note['url'] ?? null) ? $note['url'] : $note['id'] ?? ''), 'kind' => $kind, 'title' => $options ? Text::excerpt($text, 200) : (string) ($note['name'] ?? ''), 'text' => $options ? '' : $text, 'published' => $time($note['published'] ?? $one['published'] ?? null),
            'about' => $isOwn ? $reply : null, 'audience' => $isPublic ? null : 'followers', 'person' => $person, 'language' => (string) (array_key_first((array) ($note['contentMap'] ?? [])) ?? ''),
            'tags' => array_values(array_map(static fn ($tag) => ltrim((string) $tag['name'], '#'), array_filter((array) ($note['tag'] ?? []), static fn ($tag) => is_array($tag) && ($tag['type'] ?? '') === 'Hashtag' && isset($tag['name'])))),
            'files' => array_values(array_map(static fn ($file) => ['source' => ltrim((string) (is_array($file['url'] ?? null) ? $file['url'][0]['href'] ?? '' : $file['url'] ?? ''), '/'), 'alt' => (string) ($file['name'] ?? ''), 'type' => (string) ($file['mediaType'] ?? '')], array_filter((array) ($note['attachment'] ?? []), 'is_array'))),
            'values' => array_filter(['warning' => (string) ($note['summary'] ?? ''), 'web' => $kind === 'answer' ? $reply : '', 'options' => array_map(static fn ($option) => (string) ($option['name'] ?? ''), $options), 'many' => isset($note['anyOf']), 'ends' => $options ? $time($note['endTime'] ?? $note['closed'] ?? null) : null])];
    }
};
