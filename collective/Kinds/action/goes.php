<?php
namespace Collective;

/**
 * Where a button is found: on its page, otherwise among the ideas of the first format on which it stands. What stands on every profile is
 * on one's own as well, and what stands on every space is on the newest one.
 *
 *     $page = make('page', ['title' => 'Our rules'], olivia());
 *     $button = make('action', ['title' => 'Read', 'does' => 'keep', 'place' => $page->id], olivia());
 *     Idea::landing($button) === $page->url() . "#idea-$button->id"  →  true
 *     Idea::landing(make('action', ['title' => 'Tried', 'does' => 'keep', 'kinds' => ['event', 'post']], olivia()))  →  '/events'
 *     Person::current(olivia());
 *     Idea::landing(make('action', ['title' => 'Met', 'does' => 'keep', 'kinds' => ['person']], olivia()))  →  '/@olivia'
 *     $met = make('action', ['title' => 'Met there', 'does' => 'keep', 'kinds' => ['space']], olivia());
 *     [Idea::landing($met), ($space = make('space', ['title' => 'Gardeners'])) && Idea::landing($met) === $space->url()]  →  ['/spaces', true]
 */
return static function (Idea $button): ?string {
    $kind = $button->place ? null : Kinds::find((string) (((array) $button->kinds)[0] ?? ''));
    if (! $kind) { return $button->place ? null : ''; } // it is in the menu, on every page
    $person = Person::current();
    $one = match ($kind->name) { 'person' => $person->id ? $person : null, 'space' => Idea::get((int) (Find::kind('space', [], $person)->ids(1)[0] ?? 0)), default => null };
    return $one ? $one->url() : "/$kind->address";
};
