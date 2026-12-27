<?php
namespace Collective;

/**
 * Notes how an idea is before it changes. $row is what the data base says about it; without it, it counts as it is now.
 *
 *     $post = make('post', ['title' => 'A'], ada());
 *     $step = Step::take(static function () use ($post) { Step::changes($post); $post->title = 'B'; Step::changes($post); });
 *     $step->ideas[$post->id]['title']  →  'A'
 */
return function (Idea $idea, ?array $row = null): void {
    $before = null;
    foreach (Step::$open as $step) {
        if ($step->isTooLong || isset($step->made[$idea->id]) || isset($step->ideas[$idea->id])) { continue; }
        $step->ideas[$idea->id] = $before ??= Idea::copyOf($row ? new Idea($row) : $idea);
        $step->isTooLong = count($step->ideas) + count($step->links) > Step::MOST;
    }
};
