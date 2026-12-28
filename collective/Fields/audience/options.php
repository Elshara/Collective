<?php
namespace Collective;

/**
 * Returns who can be chosen to see something. In a space it is nobody whom the space keeps out; what stands outside of any space (the
 * fact "isLoose") cannot be for the members of one.
 *
 *     array_keys((new Field('audience', ['type' => 'audience']))->options())  →  ['everyone', 'members', 'followers', 'friends', 'place', 'people', 'me']
 *     in_array('place', array_keys((new Field('audience', ['type' => 'audience', 'isLoose' => true]))->options()), true)  →  false
 *     Setting::set('money', true);
 *     $secret = make('space', ['title' => 'Secret', 'contents' => 'insiders']);
 *     (new Field('audience', ['type' => 'audience', 'space' => $secret->id]))->options()  →  ['place' => 'Members of “Secret”', 'people' => 'People whom I mention', 'buyers' => 'People who pay for it', 'me' => 'Only me']
 */
return function (Field $field): array {
    $all = ['everyone' => t('Everyone'), 'members' => t('Everyone who has signed in'), 'followers' => t('My followers'), 'friends' => t('My friends'), 'place' => t('Members of the space'), 'people' => t('People whom I mention'), 'buyers' => t('People who pay for it'), 'me' => t('Only me')];
    if (! Setting::get('money')) { unset($all['buyers']); }
    if (Network::isClosed()) { unset($all['everyone']); }
    if ($field->isLoose) { unset($all['place']); }
    if ($field->options) { return array_intersect_key($all, array_flip((array) $field->options)); }
    $space = $field->space ? Idea::get((int) $field->space) : null;
    if ($space instanceof Space) {
        $all['place'] = t('Members of “{title}”', ['title' => $space->headline(50)]);
        if ($space->limit() !== 'everyone') { unset($all['everyone']); }
        if ($space->limit() === 'place') { unset($all['members'], $all['followers'], $all['friends']); }
    }
    return $all;
};
