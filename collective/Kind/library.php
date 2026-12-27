<?php
namespace Collective;

/**
 * Returns the ready-made formats that are not in use here: name => Word. A new network begins with all of them on this shelf, and
 * whoever may do so takes one when it is needed.
 *
 *     [isset(Kind::library()['event']), count(Kind::used()) > 10]  →  [false, true]
 *     Kind::blank();
 *     [isset(Kind::library()['event']), isset(Kind::library()['post']), isset(Kind::library()['step']), Kind::used()]  →  [true, true, false, []]
 */
return function (): array {
    $shelf = array_filter(Kinds::all(), static fn ($kind) => in_array($kind->group, ['content', 'moment'], true) && ! $kind->idea && ! $kind->places && ! Kind::isOn($kind));
    uasort($shelf, static fn ($a, $b) => [$a->order, $a->name] <=> [$b->order, $b->name]);
    return $shelf;
};
