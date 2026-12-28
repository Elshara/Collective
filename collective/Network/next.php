<?php
namespace Collective;

/**
 * Returns the wizard with which building a network goes on: what has not been decided about it yet, then its first format.
 *
 *     Person::current(olivia()); Setting::set('privacy', null);
 *     Network::next()->action->name  →  'shape_network'
 *     Kind::blank(); foreach (['description', 'privacy', 'joining'] as $name) { Setting::set($name, 'everyone'); }
 *     [Network::next()->action->name, Network::next()->given]  →  ['shape', ['kind' => 'person']]
 *     Action::run('shape', null, ['kind' => 'person', 'parts' => []], olivia());
 *     Network::next()->given  →  []
 *     Kind::take(Kinds::get('event'), olivia());
 *     Network::next()  →  null
 */
return function (array $look = []): ?Wizard {
    $open = Network::open(null, $look);
    return $open ? $open[0]['wizard'] : (Kind::used() || ! Person::current()->may('shape') ? null : Wizard::of(Actions::get('shape')));
};
