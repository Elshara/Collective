<?php
namespace Collective;

/**
 * Returns the tags that are used most often together with a tag.
 *
 *     make('post', ['tags' => ['roses', 'garden']]); make('post', ['tags' => ['roses', 'garden', 'red']]); make('post', ['tags' => ['slugs']]);
 *     Suggest::tagsLike('roses')  →  ['garden', 'red']
 */
return function (string $tag, int $most = 15): array {
    $rows = Db::all('SELECT b.text AS tag, COUNT(*) AS n FROM {idea_value} a JOIN {idea_value} b ON b.idea = a.idea AND b.field = \'tags\' AND b.text <> a.text JOIN {idea} t ON t.id = a.idea AND t.state = \'public\' AND t.audience = \'everyone\' WHERE a.field = \'tags\' AND a.text = ? GROUP BY b.text ORDER BY n DESC, b.text LIMIT ' . $most, [mb_strtolower($tag)]);
    return array_map(static fn ($row) => Idea::called('tag', $row['tag'])->title ?? $row['tag'], $rows);
};
