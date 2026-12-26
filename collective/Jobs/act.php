<?php
namespace Collective;

/** Does an action with many ideas, a hundred at a time, and says how it went when everything is done. */
return ['title' => 'Actions with many ideas', 'do' => static function (array $data): void {
    $person = Idea::get((int) $data['person']);
    $action = Actions::find((string) $data['action']);
    if (! $person instanceof Person || ! $action) { return; }
    $ideas = array_map('intval', (array) $data['ideas']);
    $most = (int) ($action->portion ?? 100);
    $outcome = Action::run($action->name, array_slice($ideas, 0, $most), (array) $data['values'], $person, 'bulk');
    $data['done'] = (int) ($data['done'] ?? 0) + count($outcome->done);
    $data['refused'] = (int) ($data['refused'] ?? 0) + count($outcome->refused);
    $data['ideas'] = array_slice($ideas, $most);
    if ($data['ideas']) { Job::add('act', $data); return; }
    Notice::send($person, 'bulk', null, null, ['action' => $action->name, 'done' => $data['done'], 'refused' => $data['refused']]);
}];
