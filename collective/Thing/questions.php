<?php
namespace Collective;

/**
 * Returns the questions of a quiz or a lesson. An answer with a star in front of it is right.
 *
 *     $quiz = make('quiz', ['quiz' => [['question' => 'Which are red?', 'answers' => ['* Roses', 'Grass', '*Poppies']]]]);
 *     Thing::questions($quiz)  →  [['question' => 'Which are red?', 'answers' => [1 => 'Roses', 2 => 'Grass', 3 => 'Poppies'], 'right' => [1, 3]]]
 */
return function (Thing $thing): array {
    $questions = [];
    foreach ((array) $thing->quiz as $entry) {
        $answers = $right = [];
        foreach (array_values((array) ($entry['answers'] ?? [])) as $n => $answer) {
            if (str_starts_with($answer, '*')) { $right[] = $n + 1; }
            $answers[$n + 1] = ltrim($answer, "* \t");
        }
        if ($answers) { $questions[] = ['question' => (string) ($entry['question'] ?? ''), 'answers' => $answers, 'right' => $right]; }
    }
    return $questions;
};
