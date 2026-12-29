<?php
namespace Collective;

/**
 * Everything that can be done with one part of what is open.
 *
 *     $page = make('page', ['title' => 'Tea room'], olivia());
 *     $part = make('text', ['text' => 'Nine to five', 'place' => $page->id], olivia());
 *     Person::current(olivia());
 *     $titles = array_column(array_filter(Menu::at($page->url())->holds("edit/part/$part->id"), 'is_array'), 'title');
 *     [in_array('Delete', $titles), Menu::at($page->url())->holds('edit/part/999999')]  →  [true, []]
 */
return function (Menu $menu, string $id): array {
    $part = $menu->idea && isset($menu->idea->ranks()[(int) $id]) ? Idea::get((int) $id) : null;
    return $part && $menu->person->sees($part) ? $menu->with($part)->holds('one') : [];
};
