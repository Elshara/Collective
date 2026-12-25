<?php
namespace Collective;

/**
 * Returns who can be chosen to see something.
 *
 *     array_keys((new Field('audience', ['type' => 'audience']))->options())  →  ['everyone', 'members', 'followers', 'friends', 'place', 'people', 'buyers', 'me']
 */
return function (Field $field): array {
    $all = ['everyone' => t('Everyone'), 'members' => t('Everyone who has signed in'), 'followers' => t('My followers'), 'friends' => t('My friends'), 'place' => t('Members of the space'), 'people' => t('People whom I mention'), 'buyers' => t('People who pay for it'), 'me' => t('Only me')];
    if (! Setting::get('money')) { unset($all['buyers']); }
    if (Setting::get('privacy') === 'members') { unset($all['everyone']); }
    return $field->options ? array_intersect_key($all, array_flip((array) $field->options)) : $all;
};
