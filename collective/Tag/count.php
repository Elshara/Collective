<?php
namespace Collective;

/**
 * Counts anew how many things have each of these tags. The number is kept in "members", so that lists can be sorted by it.
 *
 *     make('post', ['tags' => ['roses']]); make('post', ['tags' => ['Roses']]); make('post', ['tags' => ['roses'], 'state' => 'draft']);
 *     Thing::called('tag', 'roses')->members  →  2
 */
return function (array $names): void {
    foreach (array_unique(array_filter(array_map(static fn ($name) => mb_strtolower(trim((string) $name)), $names))) as $name) {
        $count = (int) Db::value('SELECT COUNT(DISTINCT v.thing) FROM {thing_value} v JOIN {thing} t ON t.id = v.thing WHERE v.field = \'tags\' AND v.text = ? AND t.state = \'public\' AND t.kind <> \'person\'', [mb_substr($name, 0, 190)]);
        $tag = Thing::called('tag', $name);
        if (! $tag) { if ($count) { $tag = Tag::of($name); } else { continue; } }
        if ($tag->members !== $count) { $tag->members = $count; Db::update('thing', ['members' => $count, 'active' => time()], ['id' => $tag->id]); }
    }
};
