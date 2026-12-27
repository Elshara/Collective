<?php
namespace Collective;

/**
 * Notes how two ideas are connected before that changes. What follows from the text or from a field of an idea is left out:
 * it comes back together with it.
 *
 *     $post = make('post', [], ada()); Link::add(ben()->id, 'likes', $post->id, '👍');
 *     $step = Step::take(static function () use ($post) { Link::add(ben()->id, 'likes', $post->id, '🎉'); Link::remove(ben()->id, 'likes', $post->id); Link::add($post->id, 'mentions', cora()->id); });
 *     array_values($step->links)  →  [[ben()->id, 'likes', $post->id, ['value' => '👍', 'number' => null, 'data' => null]]]
 */
return function (int $source, string $relation, int $target): void {
    if (in_array($relation, ['helps', 'mentions', 'reads'], true)) { return; }
    $key = "$source $relation $target";
    $row = false;
    foreach (Step::$open as $step) {
        if ($step->isTooLong || isset($step->links[$key])) { continue; }
        if ($row === false) { $row = Link::row($source, $relation, $target); }
        $step->links[$key] = [$source, $relation, $target, $row];
        $step->isTooLong = count($step->ideas) + count($step->links) > Step::MOST;
    }
};
