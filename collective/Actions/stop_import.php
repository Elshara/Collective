<?php
namespace Collective;

/** Pauses an import, or stops looking at an address for new entries. A slice that is at work right now ends first. */
return ['title' => 'Pause', 'said' => 'Paused', 'icon' => 'pause', 'on' => 'thing', 'kinds' => ['import'], 'inner' => true, 'silent' => true, 'group' => 'account', 'who' => ['author', 'administrator'], 'do' => static function (Thing $import, array $values, Person $person, Outcome $outcome): void {
    file_put_contents($import->folder() . '/stop', '1');
    if (! Db::lock("import $import->id", 8)) { return; }
    $import->refresh();
    @unlink($import->folder() . '/stop');
    if ($import->stage === 'running') { $import->stage = 'paused'; }
    if ($import->every) { $import->every = $import->next = null; }
    $import->save();
    Db::unlock("import $import->id");
}];
