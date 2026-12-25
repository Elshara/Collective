<?php
namespace Collective;

/** Does an action with many things, a hundred at a time, and says how it went when everything is done. */
return ['title' => 'Actions with many things', 'do' => static function (array $data): void {
    $person = Thing::get((int) $data['person']);
    $action = Actions::find((string) $data['action']);
    if (! $person instanceof Person || ! $action) { return; }
    $things = array_map('intval', (array) $data['things']);
    $most = (int) ($action->portion ?? 100);
    $outcome = Action::run($action->name, array_slice($things, 0, $most), (array) $data['values'], $person, 'bulk');
    $data['done'] = (int) ($data['done'] ?? 0) + count($outcome->done);
    $data['refused'] = (int) ($data['refused'] ?? 0) + count($outcome->refused);
    $data['things'] = array_slice($things, $most);
    if ($data['things']) { Job::add('act', $data); return; }
    Notice::send($person, 'bulk', null, null, ['action' => $action->name, 'done' => $data['done'], 'refused' => $data['refused']]);
}];
