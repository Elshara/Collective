<?php
namespace Collective;

/**
 * Returns the kinds of content that are switched on, in their order: name => Word. A space can offer fewer.
 *
 *     isset(Kind::used()['photo'])  →  true
 *     isset(Kind::used()['job'])  →  false
 *     isset(Kind::used()['comment'])  →  false
 */
return function (?Thing $place = null): array {
    $switches = (array) Setting::get('kinds', []);
    $space = Space::around($place);
    $used = array_filter(Kinds::all(), static fn ($kind) => in_array($kind->group, ['content', 'moment'], true) && ($switches[$kind->name] ?? $kind->on) && (! $kind->places || $place && in_array($place->kind, $kind->places, true))
            && (! $space || ! $space->offers || in_array($kind->name, $space->offers, true)) && (! $kind->place || $space && $kind->place === $space->id));
    uasort($used, static fn ($a, $b) => [$a->order, $a->name] <=> [$b->order, $b->name]);
    return $used;
};
