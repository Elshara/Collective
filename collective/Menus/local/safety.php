<?php
namespace Collective;

/**
 * What protects somebody: not to see a person or an idea any more, and to tell those who look after the network about it.
 *
 *     Person::current(ben());
 *     array_column(Menu::at('/')->with(ada())->holds('local/safety'), 'title')  →  ['Report', 'Mute', 'Block']
 *     Menu::at('/')->with(ben())->holds('local/safety')  →  []
 */
return fn (Menu $menu): array => $menu->deeds(['safety']);
