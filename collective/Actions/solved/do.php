<?php
namespace Collective;

/**
 * Marks an answer as the solution, or takes the mark away again.
 *
 *     $question = make('question', [], ada()); $one = make('comment', ['parent' => $question->id], ben()); $two = make('comment', ['parent' => $question->id], cora());
 *     Action::run('solved', $one, [], ada()); Action::run('solved', $two, [], ada());
 *     [Thing::get($question->id)->solution, (bool) Thing::get($one->id)->accepted, (bool) Thing::get($two->id)->accepted]  →  [$two->id, false, true]
 *     Action::run('solved', $two, [], ada());
 *     Thing::get($question->id)->solution  →  null
 */
return function (Thing $answer, array $values, Person $person, Outcome $outcome): void {
    $question = Thing::get($answer->root);
    $was = $question->solution ? Thing::get((int) $question->solution) : null;
    if ($was) { Thing::keep($was, 'accepted', null); }
    if ($was?->id === $answer->id) { Thing::keep($question, 'solution', null); $outcome->message = t('No longer marked as the solution'); return; }
    Thing::keep($answer, 'accepted', time());
    Thing::keep($question, 'solution', $answer->id);
};
