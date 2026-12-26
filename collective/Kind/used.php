<?php
namespace Collective;

/**
 * Returns the kinds of content that are switched on, in their order: name => Word. A space can offer fewer, and an album, a
 * folder or another thing takes only what is made for it.
 *
 *     isset(Kind::used()['photo'])  →  true
 *     isset(Kind::used()['job'])  →  false
 *     isset(Kind::used()['comment'])  →  false
 *     array_keys(Kind::used(make('album')))  →  ['photo', 'album', 'video', 'song', 'project', 'folder', 'collection']
 */
return function (?Thing $place = null): array {
    $switches = (array) Setting::get('kinds', []);
    $around = Space::around($place);
    $offers = $place instanceof Space ? (array) $place->offers : [];
    $takes = $place && ! $place instanceof Space && ! $place instanceof Person ? Kind::holds($place->word()) : null;
    $used = array_filter(Kinds::all(), static fn ($kind) => in_array($kind->group, ['content', 'moment'], true) && ($switches[$kind->name] ?? $kind->on) && (! $kind->places || $place && in_array($place->kind, $kind->places, true))
            && (! $offers || in_array($kind->name, $offers, true)) && ($takes === null || in_array($kind->name, $takes, true)) && (! $kind->place || $around && $kind->place === $around->id));
    uasort($used, static fn ($a, $b) => [$a->order, $a->name] <=> [$b->order, $b->name]);
    return $used;
};
