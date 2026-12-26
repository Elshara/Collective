<?php
namespace Collective;

/**
 * One field for each question.
 *
 *     $quiz = make('quiz', ['quiz' => [['question' => 'Which are red?', 'answers' => ['*Roses', 'Grass', '*Poppies']]]]);
 *     $field = Action::fields(Actions::get('check'), [$quiz])['q1'];
 *     [$field->title, $field->type, $field->options[2]]  →  ['Which are red?', 'choices', 'Grass']
 */
return function (array $things, array $values): array {
    $fields = [];
    foreach (($things[0] ?? null)?->questions() ?? [] as $n => $one) { $fields['q' . ($n + 1)] = ['type' => count($one['right']) > 1 ? 'choices' : 'pick', 'title' => $one['question'], 'options' => $one['answers'], 'literal' => true]; }
    return Field::list($fields);
};
