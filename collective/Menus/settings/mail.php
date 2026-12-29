<?php
namespace Collective;

/**
 * How e-mail is sent, and whether it arrives.
 *
 *     Person::current(olivia());
 *     array_column(Menu::at('/')->holds('settings/mail'), 'address')  →  ['/do/set_mail', '/do/test_mail']
 */
return fn (Menu $menu): array => ['do:set_mail', 'do:test_mail'];
