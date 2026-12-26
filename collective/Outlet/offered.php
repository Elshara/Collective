<?php
namespace Collective;

/**
 * Returns the places that people are offered for a thing, without those that the owner has switched off.
 *
 *     array_slice(array_keys(Outlet::offered(make('article'))), 0, 3)  →  ['mastodon', 'bluesky', 'threads']
 *     isset(Outlet::offered(make('article'))['pinterest'])  →  false
 *     Setting::set('outlets_off', ['mastodon']);
 *     array_key_first(Outlet::offered(make('article')))  →  'bluesky'
 */
return function (Thing $thing): array {
    $off = (array) Setting::get('outlets_off');
    $outlets = array_filter(Outlets::all(), static fn ($outlet) => ! in_array($outlet->name, $off, true) && ($outlet->needs !== 'picture' || $thing->picture !== ''));
    uasort($outlets, static fn ($a, $b) => $a->order <=> $b->order ?: strcasecmp((string) $a->title, (string) $b->title));
    return $outlets;
};
