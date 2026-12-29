<?php
namespace Collective;

/**
 * Says whether a toolbar is for what is open, or for the idea in a list that is meant. One that is for nothing in particular is for everything. A list in which there
 * are only events counts as a list, and as events.
 *
 *     Person::current(ada());
 *     $event = make('event', ['title' => 'Picnic'], ben()); $photo = make('photo', [], ben());
 *     $fits = static fn (array $kinds, Menu $menu) => Toolbar::fits(Idea::make('toolbar', ['stands' => 'top', 'kinds' => $kinds], ada()), $menu);
 *     [$fits(['event'], Menu::at($event->url())), $fits(['event'], Menu::at('/events')), $fits(['event'], Menu::at('/photos')), $fits(['event'], Menu::at('/settings'))]  →  [true, true, false, false]
 *     [$fits(['event'], Menu::at('/photos')->with($event)), $fits(['event'], Menu::at('/events')->with($photo)), $fits(['view'], Menu::at('/photos')), $fits([], Menu::at('/settings'))]  →  [true, false, true, true]
 */
return function (Idea $toolbar, Menu $menu): bool {
    $kinds = array_filter((array) $toolbar->kinds, 'is_string');
    if (! $kinds) { return true; }
    $idea = $menu->part ?? $menu->idea;
    if ($idea && in_array($idea->kind, $kinds, true)) { return true; }
    if ($menu->part || ! $menu->list) { return false; }
    $listed = (array) ($menu->list->facts['kinds'] ?? []);
    return ! $idea && in_array('view', $kinds, true) || $listed && ! array_diff($listed, $kinds);
};
