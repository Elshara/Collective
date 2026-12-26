<?php
namespace Collective;

/**
 * Everything can hold an album, a folder or a project of its own: a post, an answer, a space and the page of a person.
 * Whoever may add something to it can attach one.
 *
 *     $attach = Actions::get('attach'); $post = make('post', [], ada());
 *     [Action::fits($attach, $post, ada()), Action::fits($attach, $post, ben()), Action::fits($attach, ada(), ada()), Action::fits($attach, ada(), ben())]  →  [true, false, true, false]
 *     Action::fits($attach, make('comment', ['parent' => $post->id], ben()), ben())  →  true
 *     Setting::set('kinds', ['album' => false, 'folder' => false, 'collection' => false, 'project' => false]);
 *     Action::fits($attach, $post, ada())  →  false
 */
return function (Idea $idea, Person $person): bool {
    return $person->id && array_intersect_key(Kind::shelves(), array_flip($idea->holds())) && $person->may('fill', $idea);
};
