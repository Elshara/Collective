<?php
namespace Collective;

/**
 * What those decide who look after the network: whether something appears, and what a person may do.
 *
 *     Person::current(olivia());
 *     in_array('Suspend', array_column(Menu::at('/')->with(ada())->holds('local/moderate'), 'title'), true)  →  true
 *     Person::current(ben());
 *     Menu::at('/')->with(ada())->holds('local/moderate')  →  []
 */
return fn (Menu $menu): array => $menu->deeds(['moderate', 'people']);
