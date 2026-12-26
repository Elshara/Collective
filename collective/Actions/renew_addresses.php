<?php
namespace Collective;

return ['title' => 'Make new private addresses', 'button' => 'Make new addresses', 'said' => 'The old addresses of your feeds and calendars no longer work', 'about' => 'For the case that somebody else knows an address that contains your key. Programs that use it need the new one.', 'icon' => 'key', 'group' => 'account', 'on' => 'nothing', 'who' => ['member'], 'silent' => true,
    'do' => static function (mixed $nothing, array $values, Person $person, Outcome $outcome): void { $person->keep('passes', ['feed' => time()]); $outcome->go = '/connect'; }];
