<?php
namespace Collective;

/**
 * Counts anew how many ideas have each of these tags. The number is kept in "members", so that lists can be sorted by it.
 *
 *     make('post', ['tags' => ['roses']]); make('post', ['tags' => ['Roses']]); make('post', ['tags' => ['roses'], 'state' => 'draft']);
 *     Idea::called('tag', 'roses')->members  →  2
 */
return function (array $names): void {
    foreach (array_unique(array_filter(array_map(static fn ($name) => mb_strtolower(trim((string) $name)), $names))) as $name) {
        $count = (int) Db::value('SELECT COUNT(DISTINCT v.idea) FROM {idea_value} v JOIN {idea} t ON t.id = v.idea WHERE v.field = \'tags\' AND v.text = ? AND t.state = \'public\' AND t.kind <> \'person\'', [mb_substr($name, 0, 190)]);
        $tag = Idea::called('tag', $name);
        if (! $tag) { if ($count) { $tag = Tag::of($name); } else { continue; } }
        if ($tag->members !== $count) { $tag->members = $count; Db::update('idea', ['members' => $count, 'active' => time()], ['id' => $tag->id]); }
    }
};
