<?php
namespace Collective;

/**
 * Returns what a button is about: what has been chosen for it, otherwise what it stands on.
 *
 *     $page = make('page', [], olivia()); $space = make('space', ['title' => 'Gardeners']);
 *     $button = Idea::make('action', ['title' => 'Join us', 'does' => 'act', 'place' => $page->id], olivia());
 *     Button::target($button, $page)->title  →  'Page'
 *     $button->with = $space->id;
 *     Button::target($button, $page)->title  →  'Gardeners'
 */
return function (Idea $button, ?Idea $on = null): ?Idea {
    return (int) $button->with && ($button->does === 'act' || $button->does === 'open' && $button->opens === 'one') ? Idea::get((int) $button->with) : $on;
};
