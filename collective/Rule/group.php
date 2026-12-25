<?php
namespace Collective;

/**
 * Returns the title of a group of actions.
 *
 *     Rule::group('react')  →  'React'
 *     Rule::group('something_new')  →  'Something new'
 */
return function (string $group): string {
    return ['make' => 'Make', 'react' => 'React', 'use' => 'Use', 'manage' => 'Change', 'moderate' => 'Moderate', 'people' => 'People', 'members' => 'Members of spaces', 'safety' => 'Safety', 'account' => 'Account', 'network' => 'The network'][$group] ?? ucfirst(strtr($group, '_', ' ')) ?: 'Other';
};
