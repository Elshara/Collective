<?php
namespace Collective;

/**
 * Returns where somebody adds one of a kind, in general or in a place, or null if they may not. Visitors may begin what has been opened for them.
 *
 *     [Kind::adds(Kinds::get('event'), null, ada()), Kind::adds(Kinds::get('news'), null, ada()), Kind::adds(Kinds::get('event'), null, Person::guest())]  →  ['/do/publish?kind=event', null, null]
 *     $album = make('album', ['title' => 'Summer'], ada());
 *     [Kind::adds(Kinds::get('photo'), $album, ada()), Kind::adds(Kinds::get('photo'), $album, ben())]  →  ["/do/publish?kind=photo&place=$album->id", null]
 */
return function (Word $kind, ?Idea $place = null, ?Person $person = null, array $given = []): ?string {
    $person ??= Person::current();
    if (Kind::isFormat($kind) && ! Kind::isOn($kind)) { return null; }
    if (! $person->id) { $may = Action::begins(Actions::get('publish'), $kind->name); }
    else { $may = $person->may('publish', Idea::make($kind->name, ['place' => (int) $place?->id], $person)) && (! $place || $place->takes($kind->name) && $person->may('fill', $place)); }
    return $may ? '/do/publish?' . http_build_query(array_filter(['kind' => $kind->name, 'place' => $place?->id]) + $given, '', '&', PHP_QUERY_RFC3986) : null;
};
