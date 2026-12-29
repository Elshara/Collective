<?php
namespace Collective;

/**
 * What stands on a page, or in an album: each part with a menu of its own, also those that cannot be seen at the moment.
 *
 *     Person::current(olivia());
 *     $page = make('page', ['title' => 'Rules', 'state' => 'public'], olivia());
 *     $text = make('text', ['title' => 'Be kind', 'place' => $page->id, 'state' => 'public'], olivia());
 *     $menu = Menu::at($page->url());
 *     array_column($menu->holds('local/parts'), 'title')  →  ['Be kind']
 *     $menu->called('local/part/' . $text->id)  →  'Be kind'
 *     in_array('Edit', array_column($menu->holds('local/part/' . $text->id), 'title'), true)  →  true
 */
return function (Menu $menu): array {
    $idea = $menu->idea;
    if (! $idea || $menu->part || ! $menu->person->may('edit', $idea) || ! $idea->word()->holds && $idea->kind !== 'page') { return []; }
    $parts = array_filter(Idea::many(array_slice($idea->held(), 0, 40)), $menu->person->sees(...));
    return array_map(static fn ($part) => ['title' => $part->headline(50), 'icon' => (string) $part->word()->icon, 'branch' => "local/part/$part->id", 'isLater' => true], array_values($parts));
};
