<?php
namespace Collective;

/**
 * Returns the page that somebody has begun for the beginning of the network, as long as it is not finished.
 *
 *     Home::begun()  →  null
 *     $page = make('page', ['title' => 'Welcome', 'state' => 'draft'], olivia()); Setting::set('start', $page->url());
 *     Home::begun() === $page  →  true
 *     $page->state = 'public'; $page->save();
 *     Home::begun()  →  null
 */
return function (): ?Idea {
    $address = (string) Setting::get('start');
    $idea = $address === '' ? null : Page::find(rawurldecode((string) parse_url($address, PHP_URL_PATH)))?->idea;
    return $idea?->state === 'draft' ? $idea : null;
};
