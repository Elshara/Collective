<?php
namespace Collective;

/**
 * Returns the space in which an answer appears if nobody chooses another: that of the sentence, if the person may post there.
 *
 *     $space = make('space', ['title' => 'Garden'], ada());
 *     $sentence = make('sentence', ['text' => 'I grow ___', 'place' => $space->id], ada());
 *     [Sentence::home($sentence, ada())->id === $space->id, Sentence::home($sentence, ben()), Sentence::home(make('sentence', ['text' => '___!']), ben())]  →  [true, null, null]
 */
return function (Idea $sentence, Person $person): ?Space {
    $space = Space::around($sentence);
    return $space && $person->may('fill', $space) ? $space : null;
};
