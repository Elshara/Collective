<?php
namespace Collective;

/**
 * Adds to each answer that is missing or wrong what the question was and what can be answered, for whoever cannot be asked: a command
 * that runs by itself.
 *
 *     $said = Action::run('publish', null, ['kind' => 'event', 'title' => 'Picnic'], ada());
 *     Command::explain($said, Action::fields(Actions::get('publish'), [], ['kind' => 'event']))->problems  →  ['time' => 'This is needed. When? For example 2030-05-01 14:00 – 18:00.']
 */
return function (Outcome $outcome, array $fields): Outcome {
    foreach (array_intersect_key($fields, $outcome->problems) as $name => $field) {
        $outcome->problems[$name] .= ' ' . Field::explained(new Field($name, array_diff_key($field->facts, ['required' => 0])));
    }
    return $outcome;
};
