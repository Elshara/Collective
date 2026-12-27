<?php
namespace Collective;

return ['title' => 'Accept the invitation', 'inPerson' => true, 'said' => 'Welcome', 'icon' => 'mail-check', 'on' => 'nothing', 'isFinal' => true, 'who' => ['member'], 'inner' => true, 'takes' => ['invitation'],
    'do' => static function (mixed $nothing, array $values, Person $person, Outcome $outcome): void {
        $read = Invitation::read((string) ($values['invitation'] ?? '')) ?? throw new Problem(t('This invitation does not work any more.'), '', 410);
        Invitation::accept($read, $person);
        $outcome->go = Idea::get($read['place'] ?: $read['person'])->url();
    }];
