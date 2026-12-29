<?php
namespace Collective;

/**
 * The values of one page of settings, with how each is now.
 *
 *     Person::current(olivia());
 *     array_column(Menu::at('/')->holds('settings/page/money'), 'title')[0]  →  'Currency'
 *     Menu::at('/')->holds('settings/page/nothing')  →  []
 */
return fn (Menu $menu, string $page): array => $menu->person->may('configure') && isset(Setting::pages()[$page]) ? array_values(Action::values(Actions::get('configure'), null, ['page' => $page])) : [];
