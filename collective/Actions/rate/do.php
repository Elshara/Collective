<?php
namespace Collective;

/**
 * Gives an idea one to five stars.
 *
 *     $product = make('product', [], ada());
 *     Action::run('rate', $product, ['stars' => '5'], ben()); Action::run('rate', $product, ['stars' => '4'], cora());
 *     $product->rating  →  4.5
 */
return function (Idea $idea, array $values, Person $person): void {
    Link::add($person->id, 'rates', $idea->id, '', (float) $values['stars']);
    $idea->recount();
};
