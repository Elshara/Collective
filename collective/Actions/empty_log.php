<?php
namespace Collective;

return ['title' => 'Empty the list of errors', 'said' => 'Emptied', 'icon' => 'trash', 'isFinal' => true, 'group' => 'network', 'on' => 'nothing', 'who' => ['administrator'], 'inner' => true, 'isNetwork' => true,
    'do' => static function (mixed $nothing, array $values, Person $person, Outcome $outcome): void { @file_put_contents(Errors::logPath(), ''); $outcome->go = '/manage/system'; }];
