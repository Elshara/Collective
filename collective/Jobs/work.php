<?php
namespace Collective;

/**
 * Carries on with imports and exports whose page is not open any more, and begins those that are due once more. Without
 * a number, it looks for all of them.
 */
return ['title' => 'Imports, exports and other long work', 'every' => 600, 'do' => static function (array $data): void {
    $now = (int) ($data['now'] ?? time());
    if (! empty($data['work'])) {
        $work = Thing::get((int) $data['work']);
        if (! $work instanceof Work || $work->state === 'deleted') { return; }
        // The page is open and does the work already
        if ($work->stage === 'running' && $work->worked < $now - 15) { $work->work(15); }
        if ($work->stage === 'running') { Job::add('work', ['work' => $work->id], $work->worked < time() - 5 ? 1 : 20); }
        return;
    }
    // Those that were interrupted, perhaps because the server was restarted
    foreach (Db::column('SELECT t.id FROM {thing} t JOIN {thing_value} v ON v.thing = t.id AND v.field = \'stage\' AND v.text = \'running\' WHERE t.kind IN (\'import\', \'export\') AND t.state = \'public\' LIMIT 20') as $id) {
        $work = Thing::get((int) $id);
        if ($work instanceof Work && $work->worked < $now - 300) { Job::add('work', ['work' => $work->id]); }
    }
    foreach (Db::column('SELECT t.id FROM {thing} t JOIN {thing_value} v ON v.thing = t.id AND v.field = \'next\' AND v.number <= ? WHERE t.kind IN (\'import\', \'export\') AND t.state = \'public\' ORDER BY v.number LIMIT 5', [$now]) as $id) {
        $work = Thing::get((int) $id);
        if ($work instanceof Work) { $work->again(8); }
        if ($work instanceof Work && $work->stage === 'running') { Job::add('work', ['work' => $work->id]); }
    }
}];
