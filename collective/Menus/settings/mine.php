<?php
namespace Collective;

/**
 * The pages on which somebody decides about their own account: what is read out to them, what they are told, who may write to them.
 *
 *     Person::current(ada());
 *     in_array('/settings/account', array_column(Menu::at('/')->holds('settings/mine'), 'address'), true)  →  true
 */
return fn (Menu $menu): array => $menu->pages('mine');
