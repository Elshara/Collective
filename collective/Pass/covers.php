<?php
namespace Collective;

/**
 * Returns whether an idea is among the kinds and in the spaces for which a key was made. An answer counts as what it answers.
 * Find/visible.php asks the data base the same question for lists.
 *
 *     $space = make('space', ['title' => 'Roses'], ada()); $photo = make('photo', ['place' => $space->id], ada()); $post = make('post', [], ada());
 *     $covers = fn ($limits, $idea) => Pass::opened(Pass::make(ada(), 'x', $limits))->covers($idea);
 *     [$covers([], $post), $covers(['kinds' => ['photo']], $photo), $covers(['kinds' => ['photo']], $post)]  →  [true, true, false]
 *     [$covers(['places' => [$space->id]], $photo), $covers(['places' => [$space->id]], $space), $covers(['places' => [$space->id]], $post)]  →  [true, true, false]
 *     $covers(['kinds' => ['photo']], make('comment', ['parent' => $photo->id], ben()))  →  true
 *     $covers(['kinds' => ['photo']], ada())  →  true
 */
return function (Pass $pass, Idea $idea): bool {
    if ($idea->id && ($idea->id === $pass->person || in_array($idea->id, $pass->places, true))) { return true; }
    $top = $idea->parent ? Idea::get($idea->root ?: $idea->parent) ?? $idea : $idea;
    if ($top->parent && $top !== $idea) { $top = Idea::get($top->root) ?? $top; }
    if ($pass->kinds && ! in_array($idea->kind, $pass->kinds, true) && ! in_array($top->kind, $pass->kinds, true)) { return false; }
    return ! $pass->places || in_array(Space::around($top)?->id, $pass->places, true);
};
