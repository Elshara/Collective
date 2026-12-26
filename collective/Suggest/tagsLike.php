<?php
namespace Collective;

/**
 * Returns the tags that are used most often together with a tag.
 *
 *     make('post', ['tags' => ['roses', 'garden']]); make('post', ['tags' => ['roses', 'garden', 'red']]); make('post', ['tags' => ['slugs']]);
 *     Suggest::tagsLike('roses')  →  ['garden', 'red']
 */
return function (string $tag, int $most = 15): array {
    $rows = Db::all('SELECT b.text AS tag, COUNT(*) AS n FROM {thing_value} a JOIN {thing_value} b ON b.thing = a.thing AND b.field = \'tags\' AND b.text <> a.text JOIN {thing} t ON t.id = a.thing AND t.state = \'public\' AND t.audience = \'everyone\' WHERE a.field = \'tags\' AND a.text = ? GROUP BY b.text ORDER BY n DESC, b.text LIMIT ' . $most, [mb_strtolower($tag)]);
    return array_map(static fn ($row) => Thing::called('tag', $row['tag'])->title ?? $row['tag'], $rows);
};
