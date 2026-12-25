<?php
namespace Collective;

return ['title' => 'Undo', 'said' => 'Taken back', 'icon' => 'undo', 'on' => 'nothing', 'who' => ['member'], 'inner' => true, 'silent' => true, 'takes' => ['step'],
    'do' => static function (mixed $nothing, array $values, Person $person, Outcome $outcome): void {
        if (! History::undo((int) ($values['step'] ?? 0), $person)) { throw new Problem(t('This cannot be taken back any more.')); }
        $thing = Thing::get((int) Db::value('SELECT thing FROM {history} WHERE id = ?', [(int) $values['step']]));
        if ($thing && $thing->state !== 'deleted') { $outcome->go = $thing->url(); }
    }];
