<?php
namespace Collective;

return ['title' => 'I have seen all notices', 'said' => 'Done', 'icon' => 'check', 'on' => 'nothing', 'who' => ['member'], 'inner' => true, 'silent' => true, 'quick' => true,
    'do' => static function (mixed $nothing, array $values, Person $person, Outcome $outcome): void { Notice::seen($person); $outcome->go = '/notices'; }];
