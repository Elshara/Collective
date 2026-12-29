<?php
namespace Collective;

/**
 * What belongs to one's own account: the profile, and the pages with everything that can be set about it.
 *
 *     Person::current(ada());
 *     $all = array_column(array_filter(Menu::at('/')->holds('settings/mine'), 'is_array'), 'title');
 *     [$all[0], in_array('What I hear about', $all, true), end($all)]  →  ['My profile', true, 'Sign out']
 */
return fn (Menu $menu): array => $menu->person->id ? [$menu->entry('do:shape_me', ['title' => t('My profile'), 'icon' => 'user']), ...$menu->pages('settings/mine'), '-', 'do:sign_out'] : [];
