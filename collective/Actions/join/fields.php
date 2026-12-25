<?php
namespace Collective;

/**
 * The questions of the space, if people have to ask before they join.
 *
 *     count(Action::fields(Actions::get('join'), [make('space', ['joining' => 'ask', 'questions' => ['Why?', 'Who?']])]))  →  2
 *     count(Action::fields(Actions::get('join'), [make('space')]))  →  0
 */
return function (array $things, array $values): array {
    $space = $things[0] ?? null;
    $fields = [];
    foreach ($space?->joining === 'ask' ? (array) $space->questions : [] as $n => $question) { $fields['answer' . ($n + 1)] = ['type' => 'plain', 'title' => $question, 'most' => 2000, 'required' => true, 'literal' => true]; }
    return Field::list($fields);
};
