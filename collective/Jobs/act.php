<?php
namespace Collective;

return ['title' => 'Actions with many things', 'do' => static function (array $data): void {
    $person = Thing::get((int) $data['person']);
    if (! $person instanceof Person) { return; }
    $outcome = Action::run((string) $data['action'], (array) $data['things'], (array) $data['values'], $person, 'bulk');
    $done = (int) ($data['done'] ?? 0) + count($outcome->done);
    if ($outcome->later) { Db::exec('UPDATE {job} SET body = body WHERE 1 = 0'); return; } // the next part has been planned by the action itself
    Notice::send($person, 'bulk', null, null, ['action' => $data['action'], 'done' => $done, 'refused' => count($outcome->refused)]);
}];
