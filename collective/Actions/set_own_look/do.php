<?php
namespace Collective;

/**
 * Changes how the page of a person or a space looks.
 *
 *     Action::run('set_own_look', ada(), ['theme' => 'berry'], ada());
 *     ada()->look  →  ['theme' => 'berry']
 *     Action::run('set_own_look', ada(), ['theme' => 'berry'], ben())->isGood()  →  false
 */
return function (Thing $thing, array $values, Person $person, Outcome $outcome): void {
    $thing->look = array_filter(array_intersect_key($values, Action::fields(Actions::get('set_look'), [$thing])), static fn ($value) => $value !== null && $value !== '') ?: null;
    $outcome->go = $thing->url();
};
