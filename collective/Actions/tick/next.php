<?php
namespace Collective;

/**
 * Says what could come next: when the last step has been ticked off, the project itself can be marked as done.
 *
 *     $project = make('project', ['title' => 'Pond'], ada()); $one = make('step', ['place' => $project->id], ada()); $two = make('step', ['place' => $project->id], ada());
 *     Person::current(ada());
 *     array_column(Action::ways(Action::run('tick', $one)), 'title')  →  ['Undo']
 *     Action::ways(Action::run('tick', $two))[0]['title']  →  'Mark as done: Pond'
 */
return function (Idea $idea): ?array {
    $holder = $idea->isDone() ? $idea->belongsTo() : null;
    if (! $holder || $holder->isDone()) { return null; }
    [$done, $all] = $holder->howFar();
    return $done === $all ? ['tick', $holder] : null;
};
