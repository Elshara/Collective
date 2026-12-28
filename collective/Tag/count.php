<?php
namespace Collective;

/**
 * Counts anew how many ideas have each of these tags. The number is kept in "members", so that lists can be sorted by it. Visitors can
 * open a tag as long as there is something with it that everyone can see: before that, they do not hear that the word is used.
 *
 *     make('post', ['tags' => ['roses']]); make('post', ['tags' => ['Roses']]); make('post', ['tags' => ['roses'], 'state' => 'draft']);
 *     Idea::called('tag', 'roses')->members  →  2
 *     Setting::set('privacy', 'chosen');
 *     make('post', ['tags' => ['bees'], 'audience' => 'members']); $open = make('post', ['tags' => ['bees', 'honey'], 'audience' => 'everyone']);
 *     [Idea::called('tag', 'bees')->audience, $open->set(['audience' => 'friends'])->save()->audience, Idea::called('tag', 'bees')->audience]  →  ['everyone', 'friends', 'members']
 */
return function (array $names): void {
    foreach (array_unique(array_filter(array_map(static fn ($name) => mb_strtolower(trim((string) $name)), $names))) as $name) {
        $row = Db::row('SELECT COUNT(DISTINCT v.idea) AS uses, MAX(CASE WHEN t.audience = \'everyone\' THEN 1 ELSE 0 END) AS opened FROM {idea_value} v JOIN {idea} t ON t.id = v.idea WHERE v.field = \'tags\' AND v.text = ? AND t.state = \'public\' AND t.kind <> \'person\'', [mb_substr($name, 0, 190)]);
        [$count, $audience] = [(int) $row['uses'], (int) $row['opened'] ? 'everyone' : Network::audience()];
        $tag = Idea::called('tag', $name);
        if (! $tag) { if ($count) { $tag = Tag::of($name); } else { continue; } }
        if ($tag->members !== $count || $tag->audience !== $audience) { [$tag->members, $tag->audience] = [$count, $audience]; Db::update('idea', ['members' => $count, 'audience' => $audience, 'active' => time()], ['id' => $tag->id]); }
    }
};
