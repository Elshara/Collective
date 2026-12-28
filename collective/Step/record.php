<?php
namespace Collective;

/**
 * Returns what has changed in a step, for the history, apart from the values of the ideas in $without, which have entries of
 * their own: "_links" are connections, each with what was there before and what is there now; "_ideas" are values of other
 * ideas, before and now; "_made" is what is new. "_long" says that it was too much to note it.
 *
 *     $post = make('post', ['title' => 'Old'], ada()); $list = make('collection', [], ada());
 *     $step = Step::take(static function () use ($post, $list, &$new) { $post->title = 'New'; $post->save(); $list->add($post); $new = make('post', [], ada()); $list->add($new); });
 *     $step->record()  →  ['_links' => [[$list->id, 'holds', $post->id, null, ['value' => '', 'number' => null, 'data' => null]]], '_ideas' => [$post->id => ['title' => ['Old', 'New']]], '_made' => [$new->id]]
 *     $step->record([$post->id])['_ideas'] ?? null  →  null
 *     Step::take(static function () use ($post) { $post->save(); Link::add(ben()->id, 'likes', $post->id); Link::remove(ben()->id, 'likes', $post->id); })->record()  →  []
 */
return function (Step $step, array $without = []): array {
    if ($step->isTooLong) { return ['_long' => true]; }
    $record = [];
    foreach ($step->links as [$source, $relation, $target, $was]) {
        if (isset($step->made[$source]) || isset($step->made[$target])) { continue; } // it goes and comes with what is new
        $is = Link::row($source, $relation, $target);
        if ($is !== $was) { $record['_links'][] = [$source, $relation, $target, $was, $is]; }
    }
    $others = array_diff_key($step->ideas, array_flip($without));
    Idea::many(array_keys($others)); // all at once
    foreach ($others as $id => $before) {
        $idea = Idea::get($id);
        if (! $idea) { continue; }
        [$was, $is] = Idea::diff($before, Idea::copyOf($idea));
        foreach ($is as $name => $value) { $record['_ideas'][$id][$name] = [$was[$name], $value]; }
    }
    if ($step->made) { $record['_made'] = array_keys($step->made); }
    return $record;
};
