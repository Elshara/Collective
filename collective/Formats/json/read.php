<?php
namespace Collective;

/**
 * Reads what another network of this kind has written. Whoever has written the file is "me": their ideas stay theirs, and
 * their profile can fill the one here.
 *
 *     $file = file_called('{"format":"collective","by":{"id":7},"ideas":[{"id":7,"kind":"person","title":"Ada"},{"id":8,"kind":"photo","title":"Red","person":{"id":7,"title":"Ada"},"place":{"id":5,"kind":"album","title":"Roses"}},{"kind":"link","source":7,"relation":"likes","target":8}]}', 'x.json');
 *     $records = iterator_to_array(Formats::get('json')->read($file), false);
 *     array_column($records, 'kind')  →  ['profile', 'photo', 'link']
 *     [$records[1]['person']['isMe'], $records[1]['inside'], $records[1]['place']]  →  [true, '5', null]
 */
return function (Archive $files): \Generator {
    $name = $files->names('/(^|\/)collective\.json$/')[0] ?? $files->names()[0];
    $path = $files->take($name);
    $head = Json::head($path, 'ideas');
    $me = is_scalar($head['by']['id'] ?? null) ? (string) $head['by']['id'] : '';
    if (! empty($head['settings']) && is_array($head['settings'])) { yield ['id' => 'settings', 'kind' => 'settings', 'title' => (string) ($head['network']['name'] ?? ''), 'url' => (string) ($head['network']['url'] ?? ''), 'values' => $head['settings']]; }
    foreach (Json::items($path, 'ideas') as $one) {
        if (! is_array($one) || ! is_string($one['kind'] ?? null)) { continue; }
        $times = [];
        foreach (['created', 'published', 'changed', 'ends'] as $which) { $times[$which] = isset($one[$which]) && is_string($one[$which]) ? (strtotime($one[$which]) ?: null) : null; }
        if ($one['kind'] === 'link') { yield array_intersect_key($one, array_flip(['kind', 'source', 'relation', 'target', 'value', 'number', 'data'])) + ['created' => $times['created']]; continue; }
        $id = static fn (string $which): ?string => is_scalar($one[$which]['id'] ?? null) ? (string) $one[$which]['id'] : null;
        $isPerson = $one['kind'] === 'person';
        $isMine = $me !== '' && ($isPerson ? (string) ($one['id'] ?? '') : $id('person')) === $me;
        $isInSpace = ($one['place']['kind'] ?? 'space') === 'space';
        yield ['id' => (string) ($one['id'] ?? ''), 'kind' => $isPerson && $isMine ? 'profile' : $one['kind'], 'about' => $id('about'), 'shared' => $id('shared'), 'place' => $isInSpace ? ($one['place'] ?? null) : null, 'inside' => $isInSpace ? null : $id('place'),
            'person' => $isPerson ? null : ($isMine ? ['isMe' => true] : []) + (array) ($one['person'] ?? [])] + $times
            + array_intersect_key($one, array_flip(['name', 'url', 'title', 'summary', 'text', 'tags', 'language', 'state', 'audience', 'values', 'email', 'origin', 'holds', 'refers', 'more']));
    }
};
