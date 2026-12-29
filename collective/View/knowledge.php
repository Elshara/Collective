<?php
namespace Collective;

/**
 * Returns what is known about a list, one thing after the other: how much is in it, what that is, and the address under which programs subscribe to it.
 *
 *     make('photo', [], ada()); make('photo', [], ben());
 *     $known = (new View(['kinds' => ['photo', 'album']], ['sort' => 'best'], '/photos'))->knowledge();
 *     [array_column($known, 'title'), $known[0]['is'], array_column($known[1]['holds'], 'address', 'title')]  →  [['How many', 'What is in it', 'Address for feed readers'], '2', ['Photos' => '/photos', 'Albums' => '/albums']]
 *     $known[2]['with']  →  Request::origin() . '/photos/feed?sort=best'
 */
return function (View $view): array {
    $kinds = array_filter(array_map(Kinds::find(...), array_filter((array) ($view->facts['kinds'] ?? []), static fn ($kind) => $kind !== 'any')));
    $lists = array_values(array_filter(array_map(static fn ($kind) => ($address = Kind::leads($kind)) ? ['title' => $kind->called('Section'), 'icon' => (string) $kind->icon, 'address' => $address] : null, $kinds)));
    $query = (string) parse_url($view->address(['page' => null, 'display' => null, 'size' => null]), PHP_URL_QUERY);
    $feed = rtrim((string) strtok($view->path, '?'), '/') . '/feed';
    return array_values(array_filter([
        ['title' => t('How many'), 'is' => Text::number($view->count()), 'icon' => 'hash'],
        count($lists) > 1 && count($lists) <= 12 ? ['title' => t('What is in it'), 'is' => Text::together(array_slice(array_column($lists, 'title'), 0, 4)), 'icon' => 'layers', 'holds' => $lists] : null,
        $view->path[0] === '/' && Page::opens($feed) ? ['title' => t('Address for feed readers'), 'is' => $feed, 'icon' => 'rss', 'with' => Request::origin() . $feed . ($query === '' ? '' : "?$query")] : null,
    ]));
};
