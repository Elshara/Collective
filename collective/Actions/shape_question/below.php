<?php
namespace Collective;

/**
 * Stands below the sentences about a question that holds others: what is asked in it.
 *
 *     Action::run('shape_question', null, ['kind' => 'photo', 'type' => 'rows', 'ask' => 'What did you use?'], olivia())->isGood()  →  true
 *     $below = static fn ($question) => (string) Actions::get('shape_question')->below([], ['kind' => 'photo', 'question' => $question]);
 *     [str_contains($below('what_did_you_use'), 'question=what_did_you_use.what'), $below('image')]  →  [true, '']
 */
return function (array $ideas, array $given): ?Html {
    [$kind, , $row] = Actions::get('shape_question')->row($given);
    return isset($row['fields']) ? Kind::questions($kind, (string) $given['question']) : null;
};
