<?php
namespace Collective;

return ['title' => 'Sign out everywhere else', 'inPerson' => true, 'said' => 'Signed out everywhere else', 'icon' => 'log-out', 'on' => 'nothing', 'who' => ['member'], 'inner' => true, 'silent' => true, 'quick' => true,
    'do' => static function (mixed $nothing, array $values, Person $person, Outcome $outcome): void { Session::endOthers($person->name); $outcome->go = '/settings/account'; }];
