<?php
namespace Collective;

/**
 * Puts pages at the end of every page, as links for everybody: into the toolbar that stands there, or into a new one.
 *
 *     [$rules, $about] = [make('page', ['title' => 'Rules'], olivia()), make('page', ['title' => 'About us'], olivia())];
 *     $toolbar = Toolbar::putAtFoot([$rules], olivia());
 *     Toolbar::putAtFoot([$rules, $about], olivia())->id === $toolbar->id  →  true
 *     Person::current(Person::guest());
 *     substr_count(Toolbar::foot(Menu::at('/')), '<a ')  →  2
 */
return function (array $pages, Person $person): Idea {
    $there = array_filter(Toolbar::all($person), static fn ($one) => $one->stands === 'foot' && $one->person === $person->id && $one->audience === 'everyone');
    $toolbar = current($there) ?: Idea::make('toolbar', ['title' => t('About this network'), 'stands' => 'foot', 'style' => 'words', 'entries' => [], 'audience' => 'everyone', 'state' => 'public'], $person);
    $has = array_column((array) $toolbar->entries, 'what');
    foreach ($pages as $page) { if (! in_array("idea:$page->id", $has, true)) { $toolbar->entries = [...(array) $toolbar->entries, ['what' => "idea:$page->id"]]; } }
    $toolbar->save();
    return $toolbar;
};
