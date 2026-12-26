<?php
namespace Collective;

/**
 * Carries on with the work for some seconds, with the rights of the person it is done for. The page that is open, the jobs
 * and other people cannot do it at the same time.
 *
 *     $import = make('import')->bring([[archive(['a.md' => "# A\nSee [B](b.md)", 'b.md' => '# B'])->path, 'x.zip']])->look()->start(['kinds' => ['article' => 'article']]);
 *     $import->work(5);
 *     [$import->stage, $import->counts, $import->error]  →  ['finished', ['made' => 2], null]
 *     Thing::written('A')->text === '<p>See <a href="' . Thing::written('B')->url() . '">B</a></p>'  →  true
 *     [(int) Db::value('SELECT COUNT(*) FROM {notice}'), is_dir(Config::volatilePath("work/$import->id"))]  →  [1, true]
 */
return function (Work $work, float $seconds = 15): Work {
    if (! Db::lock("work $work->id", 0)) { return $work->refresh(); }
    $before = Person::current();
    try {
        $work->refresh();
        if ($work->stage !== 'running') { return $work; }
        @set_time_limit((int) $seconds + 120);
        ignore_user_abort(true);
        Person::current($work->author());
        $end = microtime(true) + $seconds;
        $work->wake();
        do {
            if (! $work->{$work->pass}($end)) { break; }
            $next = $work::PASSES[1 + array_search($work->pass, $work::PASSES, true)] ?? null;
            [$work->at, $work->pass] = [null, $next];
            if (! $next) { $work->finish(); }
        } while ($work->stage === 'running' && microtime(true) < $end);
    } catch (Problem $problem) {
        $work->stage = 'failed';
        $work->error = $problem->getMessage();
    } finally {
        $work->rest();
        // Somebody may have asked to pause while this slice was at work
        if (is_file($stop = Config::volatilePath("work/$work->id/stop"))) { @unlink($stop); if ($work->stage === 'running') { $work->stage = 'paused'; } }
        $work->worked = time();
        foreach (['next', 'stage'] as $name) { Thing::keep($work, $name, $work->$name); }
        Person::current($before);
        Db::unlock("work $work->id");
    }
    Pulse::beat($work);
    return $work;
};
