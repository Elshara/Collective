<?php
namespace Collective;

/**
 * Returns boxes with more of the kind that one is looking at: things with the same tags, and others by the same author.
 *
 *     $one = make('photo', ['title' => 'Red roses', 'tags' => ['roses']], ada()); make('photo', ['title' => 'White roses', 'tags' => ['roses']], ben());
 *     str_contains((string) Html::join(Suggest::like($one)), 'White roses')  →  true
 */
return function (Thing $thing): array {
    $boxes = [];
    $seen = [$thing->id];
    $tags = $thing->tags();
    $lists = [];
    if ($tags) { $lists[t('More like this')] = Find::kind(array_unique([$thing->kind, 'article', 'post', 'topic']), ['where' => [['tags', 'in', $tags]], 'sort' => 'trending'])->things(6); }
    if ($thing->person) { $lists[t('More by {name}', ['name' => $thing->author()->title])] = Find::kind($thing->kind, ['person' => $thing->person])->things(6); }
    foreach ($lists as $title => $things) {
        $things = array_slice(array_diff_key($things, array_flip($seen)), 0, 4, true);
        if (! $things) { continue; }
        array_push($seen, ...array_keys($things));
        $boxes[] = Html::section(['class' => 'card'], Html::h2($title), $thing->word()->display === 'gallery' ? Displays::get('gallery')->show($things, new View([])) : Html::ul(['class' => 'lines'], array_map(static fn ($one) => Thing::line($one), $things)));
    }
    return $boxes;
};
