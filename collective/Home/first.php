<?php
namespace Collective;

/**
 * Returns what somebody sees first in the network: what they have chosen for themselves, or else what the network has chosen, or the page with
 * the address "front". It is a page or a list that somebody has built, or any other list. Where there is none, or none that they may see, the first page is blank.
 *
 *     Home::first(ada())  →  null
 *     $front = make('page', ['title' => 'Welcome', 'name' => 'front'], olivia()); $mine = make('page', ['title' => 'My corner'], ada());
 *     Home::first(ada())->title  →  'Welcome'
 *     ada()->starts = $mine->url();
 *     [Home::first(ada())->title, Home::first(ben())->title]  →  ['My corner', 'Welcome']
 *     Setting::set('start', '/photos');
 *     [Home::first(ben()) instanceof View, Home::first(Person::guest())->facts['title']]  →  [true, 'Photos']
 *     $front->audience = 'members'; $front->save(); Setting::set('start', '');
 *     Home::first(Person::guest())  →  null
 *
 * Whoever is still building it sees it there already.
 *
 *     $new = make('page', ['title' => 'Soon', 'state' => 'draft'], olivia()); Setting::set('start', $new->url());
 *     [Home::first(olivia())->title, Home::first(ada())->title]  →  ['Soon', 'My corner']
 *     ada()->starts = '';
 *     Home::first(ada())->title  →  'Welcome'
 */
return function (Person $person): Idea|View|null {
    foreach (array_filter([(string) $person->starts, (string) Setting::get('start')]) as $address) {
        $page = Page::find(rawurldecode((string) parse_url($address, PHP_URL_PATH)));
        $idea = in_array($page?->idea?->kind, ['page', 'view'], true) ? $page->idea : null;
        if ($idea) { if (in_array($idea->state, ['public', 'draft'], true) && $person->sees($idea)) { return $idea; } continue; }
        if ($view = View::at($address)) { return $view; }
    }
    $front = Idea::called('page', 'front');
    return $front && $front->state === 'public' && $person->sees($front) ? $front : null;
};
