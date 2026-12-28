<?php
namespace Collective;

/**
 * Returns the kinds of content that are switched on, in their order: name => Word. A space can offer fewer, and an album, a
 * folder or another idea takes only what is made for it: this comes first, and what can be attached to everything last. Spaces hold
 * content, but are none; see Kind::offered().
 *
 *     isset(Kind::used()['photo'])  →  true
 *     isset(Kind::used()['job'])  →  false
 *     [isset(Kind::used()['comment']), isset(Kind::used()['space'])]  →  [false, false]
 *     array_keys(Kind::used(make('album')))  →  ['photo', 'video', 'song', 'album', 'project', 'folder', 'collection']
 *     array_key_first(Kind::used(make('project')))  →  'step'
 */
return function (?Idea $place = null): array {
    $around = Space::around($place);
    $offers = $place instanceof Space ? (array) $place->offers : [];
    $takes = $place && ! $place instanceof Space && ! $place instanceof Person ? Kind::holds($place->word()) : null;
    $used = array_filter(Kinds::all(), static fn ($kind) => in_array($kind->group, ['content', 'moment'], true) && Kind::isOn($kind) && (! $kind->places || $place && array_filter((array) $kind->places, static fn ($name) => $place->word()->is($name)))
            && (! $offers || in_array($kind->name, $offers, true)) && ($takes === null || in_array($kind->name, $takes, true)) && (! $kind->place || $around && $kind->place === $around->id));
    $rank = static fn (Word $kind) => [$takes === null ? 0 : ($kind->places ? 0 : ($kind->attaches ? 2 : 1)), $kind->order, $kind->name];
    uasort($used, static fn ($a, $b) => $rank($a) <=> $rank($b));
    return $used;
};
