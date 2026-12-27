<?php
namespace Collective;

return ['title' => 'Give somebody a task', 'said' => 'Appointed', 'icon' => 'user-cog', 'on' => 'nothing', 'who' => ['member'], 'inner' => true, 'silent' => true, 'takes' => ['place'],
    'fields' => ['person' => ['type' => 'person', 'title' => 'Whom?', 'required' => true], 'as' => ['type' => 'choice', 'title' => 'As what?', 'options' => ['' => 'Member', 'guide' => 'Guide: looks after what is posted', 'host' => 'Host: can change everything in the space'], 'default' => 'guide']],
    'do' => static function (mixed $nothing, array $values, Person $person, Outcome $outcome): void {
        $result = Action::run('appoint', [(int) $values['person']], ['place' => (int) ($values['place'] ?? 0), 'as' => $values['as'] ?? ''], $person);
        if (! $result->isGood()) { throw new Problem($result->message, 'person'); }
        $outcome->message = $result->message;
        $outcome->step = $result->step;
    }];
