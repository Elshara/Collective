<?php
namespace Collective;

/**
 * Ticks something off that was to be done, or opens it again.
 *
 *     $project = make('project', [], ada()); $step = make('step', ['place' => $project->id], ada());
 *     Action::run('tick', $step, [], ada())->message  →  'Done.'
 *     [$step->isDone(), $project->howFar()]  →  [true, [1, 1]]
 *     Action::run('tick', $step, [], ada())->message  →  'Open again.'
 *     [$step->done, $project->howFar()]  →  [null, [0, 1]]
 *
 * Whoever helps can do it as well, and whoever may add something to the project. Nobody else can.
 *
 *     $step->helpers = [ben()->id]; $step->save();
 *     Action::run('tick', $step, [], ben())->isGood()  →  true
 *     Action::run('tick', $step, [], person_called('dan'))->isGood()  →  false
 *     $project->open = 'members'; $project->save();
 *     Action::run('tick', $step, [], person_called('dan'))->isGood()  →  true
 *
 * Several at once are all done afterwards, whatever they were before.
 *
 *     $other = make('step', ['place' => $project->id, 'done' => 3600], ada());
 *     Action::run('tick', [$step->id, $other->id], [], ada());
 *     [$step->isDone(), $other->done]  →  [true, 3600]
 *
 * A project is done when its answer to "How far is it?" says so.
 *
 *     Action::run('tick', $project, [], ada());
 *     $project->stage  →  'done'
 *     Action::run('tick', $project, [], ada());
 *     $project->stage  →  'running'
 */
return function (Idea $idea, array $values): void {
    $field = Kind::tick($idea->word());
    $isDone = $idea->isDone();
    $becomes = match ($values['state'] ?? '') { 'on' => true, 'off' => false, default => ! $isDone };
    if ($becomes === $isDone) { return; }
    $idea->{$field->name} = $field->tick === true ? $field->read($becomes ? '1' : '') : ($becomes ? $field->tick : $field->default);
};
