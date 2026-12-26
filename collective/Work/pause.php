<?php
namespace Collective;

/**
 * Pauses the work, and does not repeat it any more. A slice that is being done right now ends first.
 *
 *     $import = make('import', ['stage' => 'running', 'every' => 'day']);
 *     [$import->pause()->stage, $import->every]  →  ['paused', null]
 */
return function (Work $work): Work {
    file_put_contents($stop = $work->folder() . '/stop', '1');
    if (! Db::lock("work $work->id", 8)) { return $work; } // the slice finds the note when it is through
    $work->refresh();
    @unlink($stop);
    if ($work->stage === 'running') { $work->stage = 'paused'; }
    if ($work->every) { $work->every = $work->next = null; }
    $work->save();
    Db::unlock("work $work->id");
    return $work;
};
