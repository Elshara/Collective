<?php
namespace Collective;

/**
 * Returns the questions that an action asks, as fields. They can depend on the ideas and on answers given so far.
 *
 *     array_keys(Action::fields(Actions::get('report')))  →  ['why', 'text']
 *     isset(Action::fields(Actions::get('publish'), [], ['kind' => 'event'])['time'])  →  true
 *     Action::fields(Actions::get('save'))  →  []
 */
return function (Word $action, array $ideas = [], array $values = []): array {
    $fields = $action->fields instanceof \Closure || $action->can('fields') ? $action->fields(array_values($ideas), $values) : (array) ($action->fields ?? $action->asks);
    foreach ($fields as $name => $field) { if (! $field instanceof Field) { return Field::list($fields); } }
    return $fields;
};
