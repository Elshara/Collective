<?php
namespace Collective;

/**
 * Counts the right answers and remembers them for the person. A question counts if exactly the right answers were chosen.
 *
 *     $quiz = make('quiz', ['quiz' => [['question' => 'Red?', 'answers' => ['*Roses', 'Grass']], ['question' => 'Green?', 'answers' => ['Roses', '*Grass']]]]);
 *     $outcome = Action::run('check', $quiz, ['q1' => '1', 'q2' => '1'], ben());
 *     [$outcome->message, Link::value(ben()->id, 'solved', $quiz->id)]  →  ['You have 1 of 2 right.', '1']
 */
return function (Thing $thing, array $values, Person $person, Outcome $outcome): void {
    $points = 0;
    $given = [];
    $questions = $thing->questions();
    foreach ($questions as $n => $one) {
        $given[$n] = array_values(array_map('intval', array_filter((array) ($values['q' . ($n + 1)] ?? []))));
        $right = $one['right'];
        sort($given[$n]); sort($right);
        if ($given[$n] === $right) { $points++; }
    }
    Link::add($person->id, 'solved', $thing->id, (string) $points, 100 * $points / max(1, count($questions)), ['answers' => $given]);
    $outcome->message = t('You have {n} of {all} right.', ['n' => $points, 'all' => count($questions)]);
};
