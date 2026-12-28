<?php
namespace Collective;

/**
 * Returns whether a button that somebody has made works with an idea for somebody: it stands there, and this person can see it. A button
 * of an administrator reaches everything of its formats; that of somebody else only their own ideas, or those in the same space.
 *
 *     $button = make('action', ['title' => 'Tried', 'does' => 'keep', 'kinds' => ['post'], 'audience' => 'members'], olivia());
 *     $post = make('post', [], ada());
 *     $reaches = static fn (Idea $idea, Person $person) => Button::reaches(Actions::get("n$button->id"), $idea, $person);
 *     [$reaches($post, ben()), $reaches($post, Person::guest())]  →  [true, false]
 *
 * On a page, it is about this page and no other.
 *
 *     $page = make('page', [], olivia()); $other = make('page', [], olivia());
 *     $read = make('action', ['title' => 'Read', 'does' => 'keep', 'place' => $page->id], olivia());
 *     [Button::reaches(Actions::get("n$read->id"), $page, ben()), Button::reaches(Actions::get("n$read->id"), $other, ben())]  →  [true, false]
 */
return function (Word $action, Idea $idea, Person $person): bool {
    $button = Idea::get((int) $action->idea);
    if (! $button || ! $person->sees($button)) { return false; }
    $holder = $button->place ? Idea::get($button->place) : null;
    if ($holder?->kind === 'page') { return $holder->id === $idea->id; }
    $maker = $button->author();
    return in_array('administrator', $maker->rank(), true) || $maker->id === $idea->person || $button->place && in_array($button->place, [$idea->place, $idea->around], true);
};
