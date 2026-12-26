<?php
namespace Collective;

/**
 * Returns whether something that was to be done is done. What cannot be done never is.
 *
 *     $step = make('step');
 *     [$step->isDone(), make('step', ['done' => 3600])->isDone(), make('post', ['done' => 3600])->isDone()]  →  [false, true, false]
 *     [make('project')->isDone(), make('project', ['stage' => 'done'])->isDone()]  →  [false, true]
 */
return function (Idea $idea): bool {
    $field = Kind::tick($idea->word());
    return $field && ($field->tick === true ? (bool) $idea->{$field->name} : $idea->{$field->name} === $field->tick);
};
