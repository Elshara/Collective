<?php
namespace Collective;

/**
 * Takes a ready-made format from the shelf, if somebody may do that. Returns whether it can be used now.
 *
 *     Kind::blank();
 *     [Kind::take(Kinds::get('event'), ada()), Kind::take(Kinds::get('event'), olivia()), array_keys(Kind::used())]  →  [false, true, ['event']]
 */
return function (Word $kind, ?Person $person = null): bool {
    if (Kind::isOn($kind)) { return true; }
    $person ??= Person::current();
    return isset(Kind::library()[$kind->name]) && $person->may('switch_kind') && Action::run('switch_kind', null, ['kind' => $kind->name, 'state' => 'on'], $person)->isGood();
};
