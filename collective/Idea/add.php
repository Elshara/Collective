<?php
namespace Collective;

/**
 * Lets an idea point to another one, which stays where it is: a post is added to a collection, an album is attached to a
 * photo. Returns whether it is new there.
 *
 *     $list = make('collection', [], ada()); $post = make('post', [], ben());
 *     [$list->add($post), $list->add($post), $list->held() === [$post->id]]  →  [true, false, true]
 *     $list->add($list)  →  throws
 *     make('album')->add($post)  →  throws
 *     make('space')->add($post)  →  throws
 *
 * What is in it already stays as it is.
 *
 *     $album = make('album', [], ada());
 *     $album->add(make('photo', ['place' => $album->id], ada()))  →  false
 */
return function (Idea $idea, Idea $other): bool {
    if ($other->place === $idea->id && ! $other->parent || Link::exists($idea->id, 'holds', $other->id)) { return false; }
    if ($other->id === $idea->id || $idea instanceof Space || $idea instanceof Person || ! in_array($other->kind, $idea->holds(true), true)) { throw new Problem(t('“{place}” does not take this.', ['place' => $idea->headline(60)])); }
    return Link::add($idea->id, 'holds', $other->id);
};
