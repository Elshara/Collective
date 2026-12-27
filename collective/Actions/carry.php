<?php
namespace Collective;

/** Goes on with an import or an export: the page that is open asks for this again and again, a few seconds at a time. */
return ['title' => 'Go on', 'inPerson' => true, 'icon' => 'play', 'on' => 'idea', 'kinds' => ['import', 'export'], 'inner' => true, 'silent' => true, 'group' => 'account', 'who' => ['author'], 'do' => static function (Idea $work, array $values, Person $person, Outcome $outcome): void {
    if (in_array($work->stage, ['paused', 'failed'], true)) { $work->stage = 'running'; $work->error = null; $work->save(); Job::add('work', ['work' => $work->id], 20); }
    $work->isWatched = true;
    $work->work(5);
    $outcome->result = $work->stage;
    $outcome->message = $work->stage === 'finished' ? t('Everything is here.') : ($work->error ?: t('Work goes on.'));
}];
