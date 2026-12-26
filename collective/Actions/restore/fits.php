<?php
namespace Collective;

/**
 * What a moderator has hidden or deleted can be shown again only by moderators.
 *
 *     $post = make('post', ['state' => 'hidden'], ada());
 *     [Action::fits(Actions::get('restore'), $post, ada()), Action::fits(Actions::get('restore'), $post, cora())]  →  [false, true]
 */
return function (Idea $idea, Person $person): bool {
    return $idea->state !== 'hidden' && (! $idea->by || $idea->by === $person->id) || (bool) array_intersect(['moderator', 'guide'], $person->roles($idea));
};
