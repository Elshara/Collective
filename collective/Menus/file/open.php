<?php
namespace Collective;

/**
 * What somebody opens again: what they have begun and not finished, what they have made last, and what they have saved, liked or answered; and the search for everything.
 *
 *     $tea = make('post', ['title' => 'Tea'], ada());
 *     make('post', ['title' => 'Not yet', 'state' => 'draft'], ada());
 *     Person::current(ada());
 *     $menu = Menu::at('/');
 *     array_slice(array_column($menu->holds('file/open'), 'title'), 0, 3)  →  ['Not finished yet', 'Made last', 'What I have made']
 *     array_column($menu->holds('file/open')[1]['holds'], 'title')  →  ['Tea']
 *     array_column(Menu::at($tea->url())->holds('file/open'), 'title')[1]  →  'What I have made'
 */
return function (Menu $menu): array {
    $person = $menu->person;
    if (! $person->id) { return View::places(1) ? ['page:search'] : []; }
    // What is open already does not have to be opened, and pages and lists stand in the menu "View"
    $here = ($menu->part ?? $menu->idea)?->id;
    $made = array_filter((new Find(['person' => $person->id, 'loose' => true, 'sort' => 'newest'], $person))->ideas(12), static fn ($idea) => $idea->id !== $here && $idea->word()->group !== 'building');
    return [
        ['title' => t('Not finished yet'), 'icon' => 'circle-dashed', 'holds' => $menu->begun(8)],
        ['title' => t('Made last'), 'icon' => 'clock', 'holds' => array_map(static fn ($idea) => "idea:$idea->id", array_values($made))],
        '-', 'page:me', 'page:me?tab=saved', 'page:me?tab=liked', 'page:me?tab=answers', 'page:me?tab=built', '-', 'page:search',
    ];
};
