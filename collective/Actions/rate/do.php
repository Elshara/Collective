<?php
namespace Collective;

/**
 * Gives a thing one to five stars.
 *
 *     $product = make('product', [], ada());
 *     Action::run('rate', $product, ['stars' => '5'], ben()); Action::run('rate', $product, ['stars' => '4'], cora());
 *     $product->rating  →  4.5
 */
return function (Thing $thing, array $values, Person $person): void {
    Link::add($person->id, 'rates', $thing->id, '', (float) $values['stars']);
    $thing->recount();
};
