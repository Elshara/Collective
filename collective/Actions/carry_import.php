<?php
namespace Collective;

/** Goes on with an import: the page that is open asks for this again and again, a few seconds at a time. */
return ['title' => 'Go on', 'icon' => 'play', 'on' => 'thing', 'kinds' => ['import'], 'inner' => true, 'silent' => true, 'group' => 'account', 'who' => ['author'], 'do' => static function (Thing $import, array $values, Person $person, Outcome $outcome): void {
    if (in_array($import->stage, ['paused', 'failed'], true)) { $import->stage = 'running'; $import->error = null; $import->save(); Job::add('import', ['import' => $import->id], 20); }
    $import->isWatched = true;
    $import->work(5);
    $outcome->result = $import->stage;
    $outcome->message = $import->stage === 'finished' ? t('Everything is here.') : ($import->error ?: t('Work goes on.'));
}];
