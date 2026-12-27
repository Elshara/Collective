<?php
namespace Collective;

/** Does an action with many ideas, a hundred at a time, and says how it went when everything is done. */
return ['title' => 'Actions with many ideas', 'do' => static function (array $data): void {
    $person = Idea::get((int) $data['person']);
    $action = Actions::find((string) $data['action']);
    if (! $person instanceof Person || ! $action) { return; }
    $via = (string) ($data['via'] ?? 'page');
    // Whoever has taken back the first ones does not want the others either, see History/undoAll.php
    $isTakenBack = static fn (): bool => (bool) Db::value('SELECT id FROM {history} WHERE person = ? AND idea = 0 AND action = \'undo\' AND via = ?', [$person->id, $via]);
    if ($isTakenBack()) { return; }
    // What a program has begun goes on with the same limits
    if (preg_match('/^api([0-9a-z]+)(?: |$)/D', $via, $match) && ($row = Db::row('SELECT * FROM {pass} WHERE id = ? AND type = \'key\'', [(int) base_convert($match[1], 36, 10)]))) { Pass::current(new Pass($row)); }
    $ideas = array_map('intval', (array) $data['ideas']);
    $most = (int) ($action->portion ?? 100);
    try { $outcome = Action::run($action->name, array_slice($ideas, 0, $most), (array) $data['values'], $person, $via, true); } finally { Pass::current(false); }
    if ($isTakenBack()) { History::undoAll($via, $person, new Outcome(Actions::get('undo'))); return; } // meanwhile
    $data['done'] = (int) ($data['done'] ?? 0) + count($outcome->done);
    $data['refused'] = (int) ($data['refused'] ?? 0) + count($outcome->refused);
    $data['ideas'] = array_slice($ideas, $most);
    if ($data['ideas']) { Job::add('act', $data); return; }
    Notice::send($person, 'bulk', null, null, ['action' => $action->name, 'done' => $data['done'], 'refused' => $data['refused']]);
}];
