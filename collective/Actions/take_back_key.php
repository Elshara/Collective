<?php
namespace Collective;

return ['title' => 'Take back a key', 'said' => 'The key does not work any more', 'about' => 'Programs that use it can do nothing from now on. That cannot be undone, but you can make a new key at any time.', 'button' => 'Take it back', 'icon' => 'key', 'group' => 'account', 'on' => 'nothing', 'who' => ['member'], 'inner' => true, 'inPerson' => true, 'isPrivate' => true, 'isFinal' => true, 'isDangerous' => true, 'takes' => ['key'],
    'fields' => [],
    'do' => static function (mixed $nothing, array $values, Person $person, Outcome $outcome): void {
        foreach (Pass::of($person) as $pass) { if ($pass->id === (int) ($values['key'] ?? 0)) { $pass->end(); $outcome->go = '/settings/keys'; return; } }
        throw new Problem(t('There is no such key.'), '', 404);
    }];
