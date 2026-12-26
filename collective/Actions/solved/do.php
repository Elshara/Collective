<?php
namespace Collective;

/**
 * Marks an answer as the solution, or takes the mark away again.
 *
 *     $question = make('question', [], ada()); $one = make('comment', ['parent' => $question->id], ben()); $two = make('comment', ['parent' => $question->id], cora());
 *     Action::run('solved', $one, [], ada()); Action::run('solved', $two, [], ada());
 *     [Idea::get($question->id)->solution, (bool) Idea::get($one->id)->accepted, (bool) Idea::get($two->id)->accepted]  →  [$two->id, false, true]
 *     Action::run('solved', $two, [], ada());
 *     Idea::get($question->id)->solution  →  null
 */
return function (Idea $answer, array $values, Person $person, Outcome $outcome): void {
    $question = Idea::get($answer->root);
    $was = $question->solution ? Idea::get((int) $question->solution) : null;
    if ($was) { Idea::keep($was, 'accepted', null); }
    if ($was?->id === $answer->id) { Idea::keep($question, 'solution', null); $outcome->message = t('No longer marked as the solution'); return; }
    Idea::keep($answer, 'accepted', time());
    Idea::keep($question, 'solution', $answer->id);
};
