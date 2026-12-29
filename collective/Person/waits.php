<?php
namespace Collective;

/**
 * Counts what is new for a person, by the page on which it stands: notices, messages and, for those who look after the network, what waits for a decision. These are the
 * numbers in the menus.
 *
 *     make('post', ['state' => 'waiting'], ada());
 *     [olivia()->waits(), ada()->waits()]  →  [['notices' => 0, 'messages' => 0, 'manage_reports' => 1], ['notices' => 0, 'messages' => 0]]
 *     Person::guest()->waits()  →  []
 */
return function (Person $person): array {
    if (! $person->id) { return []; }
    return ['notices' => Notice::count($person), 'messages' => Chat::unread($person)] + (in_array('moderator', $person->rank(), true) ? ['manage_reports' => array_sum(Network::waiting())] : []);
};
