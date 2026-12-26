<?php
namespace Collective;

/**
 * Whoever has asked decides, and those who look after the place.
 *
 *     $question = make('question', [], ada()); $answer = make('comment', ['parent' => $question->id], ben());
 *     [Action::fits(Actions::get('solved'), $answer, ada()), Action::fits(Actions::get('solved'), $answer, ben()), Action::fits(Actions::get('solved'), $answer, cora())]  →  [true, false, true]
 *     Action::fits(Actions::get('solved'), make('comment', ['parent' => make('photo')->id]), ada())  →  false
 */
return function (Thing $answer, Person $person): bool {
    $question = $answer->root ? Thing::get($answer->root) : null;
    return $question && in_array($question->kind, ['question', 'topic'], true) && $person->id && ($question->person === $person->id || $person->may('edit', $question));
};
