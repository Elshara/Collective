<?php
namespace Collective;

/**
 * Goes on with imports when nobody has their page open, and asks addresses regularly for new entries.
 */
return ['title' => 'Imports', 'every' => 600, 'do' => static function (array $data): void {
    $now = (int) ($data['now'] ?? time());
    if (! empty($data['import'])) {
        $import = Thing::get((int) $data['import']);
        if (! $import instanceof Import || $import->state === 'deleted') { return; }
        $import->refresh();
        // The page is open and does the work already
        if ($import->stage === 'running' && $import->worked < $now - 15) { $import->work(15); }
        if ($import->stage === 'running') { Job::add('import', ['import' => $import->id], $import->worked < time() - 5 ? 1 : 20); }
        return;
    }
    // Those that were interrupted, perhaps because the server was restarted
    foreach (Db::column('SELECT t.id FROM {thing} t JOIN {thing_value} v ON v.thing = t.id AND v.field = \'stage\' AND v.text = \'running\' WHERE t.kind = \'import\' AND t.state = \'public\' LIMIT 20') as $id) {
        $import = Thing::get((int) $id);
        if ($import->worked < $now - 300) { Job::add('import', ['import' => $import->id]); }
    }
    foreach (Db::column('SELECT t.id FROM {thing} t JOIN {thing_value} v ON v.thing = t.id AND v.field = \'next\' AND v.number <= ? WHERE t.kind = \'import\' AND t.state = \'public\' ORDER BY v.number LIMIT 5', [$now]) as $id) { Thing::get((int) $id)->again(8); }
}];
