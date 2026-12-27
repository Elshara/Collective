<?php
namespace Collective;

/**
 * Keeps what somebody has said about oneself.
 *
 *     Action::run('shape', null, ['kind' => 'person', 'parts' => ['city']], olivia());
 *     Action::run('introduce', null, ['city' => 'Leeds', 'web' => 'https://example.com'], ada())->go  →  '/welcome?step=2'
 *     [ada()->city, ada()->web]  →  ['Leeds', null]
 */
return function (mixed $nothing, array $values, Person $person, Outcome $outcome): void {
    $person->set(array_intersect_key($values, Actions::get('introduce')->fields([], $values)));
    $person->save();
    $outcome->go = ($values['only'] ?? '') === 'missing' ? '/' : '/welcome?step=2';
    $outcome->message = t('Thank you.');
};
