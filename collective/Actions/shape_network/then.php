<?php
namespace Collective;

/**
 * Says what is asked when everything about the network has been decided: what people are asked who join, then the first format.
 *
 *     Person::current(olivia());
 *     foreach (['description', 'privacy', 'joining'] as $name) { Setting::set($name, 'everyone'); }
 *     Actions::get('shape_network')->then()->given  →  ['kind' => 'person']
 */
return function (): ?Wizard {
    return Network::next();
};
