<?php
namespace Collective;

/**
 * Reads an export of a network like this one, without losing anything.
 *
 *     $post = make('product', ['title' => 'Spade', 'text' => '<p>Good</p>', 'tags' => ['tools'], 'deal' => 'sell', 'price' => ['amount' => '5.00', 'currency' => 'EUR']], ada());
 *     $reply = make('comment', ['parent' => $post->id, 'text' => '<p>Mine!</p>'], ben());
 *     $file = file_called(Format::write(Formats::get('json'), [$post, $reply], ['title' => 'x']), 'things.json');
 *     [$one, $two] = iterator_to_array(Formats::get('json')->read($file), false);
 *     [$one['kind'], $one['title'], $one['tags'], $one['values']['price']['amount'], $one['person']['name'], $one['published'] === $post->published]  →  ['product', 'Spade', ['tools'], '5.00', 'ada', true]
 *     [$two['kind'], $two['about'] === (string) $post->id, $two['person']['name']]  →  ['comment', true, 'ben']
 */
return function (Archive $files): \Generator {
    $name = $files->names('/(^|\/)collective\.json$/')[0] ?? $files->names()[0];
    foreach (Json::items($files->take($name), 'things') as $one) {
        if (! is_array($one) || ! is_string($one['kind'] ?? null)) { continue; }
        $times = [];
        foreach (['created', 'published', 'changed', 'ends'] as $which) { $times[$which] = isset($one[$which]) ? (strtotime((string) $one[$which]) ?: null) : null; }
        yield ['id' => (string) ($one['id'] ?? ''), 'about' => isset($one['about']['id']) ? (string) $one['about']['id'] : null, 'shared' => isset($one['shared']['id']) ? (string) $one['shared']['id'] : null, 'place' => $one['place'] ?? null, 'person' => $one['kind'] === 'person' ? null : ($one['person'] ?? null)] + $times
            + array_intersect_key($one, array_flip(['kind', 'name', 'url', 'title', 'summary', 'text', 'tags', 'language', 'state', 'audience', 'values', 'email']));
    }
};
