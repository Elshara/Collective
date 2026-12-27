<?php
namespace Collective;

/**
 * Says what is asked when everything about the network has been decided: as long as nothing can be added to it, the first format.
 *
 *     Person::current(olivia());
 *     Reader::find('Actions/shape_network', 'then')()  →  null
 *     Kind::blank();
 *     Reader::find('Actions/shape_network', 'then')()->action->name  →  'shape'
 */
return function (): ?Wizard {
    return Kind::used() || ! Person::current()->may('shape') ? null : Wizard::of(Actions::get('shape'));
};
