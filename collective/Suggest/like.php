<?php
namespace Collective;

/**
 * Returns boxes with more of the kind that one is looking at: ideas with the same tags, and others by the same author.
 *
 *     $one = make('photo', ['title' => 'Red roses', 'tags' => ['roses']], ada()); make('photo', ['title' => 'White roses', 'tags' => ['roses']], ben());
 *     str_contains((string) Html::join(Suggest::like($one)), 'White roses')  →  true
 */
return function (Idea $idea): array {
    $boxes = [];
    $seen = [$idea->id];
    // What people have made of a sentence is shown with it, and beside an answer the others are one step away
    $of = (int) (((array) $idea->fills)[0] ?? $idea->id);
    $others = [['fills', 'isnt', $of]];
    $tags = $idea->tags();
    $lists = [];
    if ($tags) { $lists[t('More like this')] = Find::kind(array_unique([$idea->kind, 'article', 'post', 'topic']), ['where' => [['tags', 'in', $tags], ...$others], 'sort' => 'trending'])->ideas(6); }
    // What is made for something else, such as a step of a project, stands among its own already
    if ($idea->person && ! $idea->word()->places) { $lists[t('More by {name}', ['name' => $idea->author()->title])] = Find::kind($idea->kind, ['person' => $idea->person, 'where' => $others])->ideas(6); }
    foreach ($lists as $title => $ideas) {
        $ideas = array_slice(array_diff_key($ideas, array_flip($seen)), 0, 4, true);
        if (! $ideas) { continue; }
        array_push($seen, ...array_keys($ideas));
        $boxes[] = Html::section(['class' => 'card'], Html::h2($title), $idea->word()->display === 'gallery' ? Displays::get('gallery')->show($ideas, new View(['menus' => false])) : Html::ul(['class' => 'lines'], array_map(static fn ($one) => Idea::line($one), $ideas)));
    }
    return $boxes;
};
