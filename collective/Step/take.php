<?php
namespace Collective;

/**
 * Does something, and returns the step: everything that has changed meanwhile. With $isNoted = false, it is only done.
 *
 *     $post = make('post', ['title' => 'Old'], ada()); $list = make('collection', [], ada());
 *     $step = Step::take(static function () use ($post, $list) { $post->title = 'New'; $post->save(); $list->add($post); make('post', [], ada()); });
 *     array_map('count', [$step->made, $step->ideas, $step->links])  →  [1, 1, 1]
 *     [$step->ideas[$post->id]['title'], count(Step::$open)]  →  ['Old', 0]
 */
return function (\Closure $do, array $ideas = [], bool $isNoted = true): Step {
    $step = new Step;
    foreach ($ideas as $idea) { $step->ideas[$idea->id] = Idea::copyOf($idea); }
    if (! $isNoted) { $do($step); return $step; }
    Step::$open[] = $step;
    try { $do($step); } finally { array_pop(Step::$open); }
    return $step;
};
