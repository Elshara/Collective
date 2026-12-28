<?php
namespace Collective;

return ['title' => 'Sign out', 'inPerson' => true, 'said' => 'You have signed out', 'icon' => 'log-out', 'door' => 11, 'group' => 'account', 'on' => 'nothing', 'who' => ['visitor'], 'inner' => true, 'silent' => true, 'quick' => true,
    'do' => static function (mixed $nothing, array $values, Person $person, Outcome $outcome): void { Session::end(); Person::current(false); $outcome->go = '/'; }];
