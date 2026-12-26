<?php
namespace Collective;

/**
 * Carries on with an import for some seconds. The page that is open, the jobs and other people cannot do it at the same time.
 *
 *     $import = make('import')->bring([[archive(['a.md' => "# A\nSee [B](b.md)", 'b.md' => '# B'])->path, 'x.zip']])->look()->start(['kinds' => ['article' => 'article']]);
 *     $import->work(5);
 *     [$import->stage, $import->counts, $import->error]  →  ['finished', ['made' => 2], null]
 *     Thing::written('A')->text === '<p>See <a href="' . Thing::written('B')->url() . '">B</a></p>'  →  true
 *     [(int) Db::value('SELECT COUNT(*) FROM {notice}'), is_dir(Config::volatilePath("imports/$import->id"))]  →  [1, true]
 */
return function (Import $import, float $seconds = 15): Import {
    if (! Db::lock("import $import->id", 0)) { return $import->refresh(); }
    $before = Person::current();
    try {
        $import->refresh();
        if ($import->stage !== 'running') { return $import; }
        @set_time_limit((int) $seconds + 120);
        ignore_user_abort(true);
        Person::current($import->author());
        $end = microtime(true) + $seconds;
        $list = $import->folder() . '/files';
        $import->taken = is_file($list) ? (array) json_decode((string) file_get_contents($list), true) : [];
        $count = count($import->taken);
        do {
            if (! $import->{$import->pass}($end)) { break; }
            $next = Import::PASSES[1 + array_search($import->pass, Import::PASSES, true)] ?? null;
            [$import->at, $import->pass] = [null, $next];
            if (! $next) { $import->finish(); }
        } while ($import->stage === 'running' && microtime(true) < $end);
        if (count($import->taken) !== $count) { file_put_contents($list, json_encode($import->taken, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)); }
        foreach (array_keys($import->touched) as $id) { Thing::get($id)?->recount(); }
        $import->touched = [];
    } catch (Problem $problem) {
        $import->stage = 'failed';
        $import->error = $problem->getMessage();
    } finally {
        // Somebody may have asked to pause while this slice was at work
        if (is_file($stop = $import->folder() . '/stop')) { @unlink($stop); if ($import->stage === 'running') { $import->stage = 'paused'; } }
        $import->worked = time();
        foreach (['next', 'stage'] as $name) { Thing::keep($import, $name, $import->$name); }
        Person::current($before);
        Db::unlock("import $import->id");
    }
    Pulse::beat($import);
    return $import;
};
