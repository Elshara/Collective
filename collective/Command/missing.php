<?php
namespace Collective;

/**
 * Returns the questions of an action that still need an answer: name => Field. Everything else has a good answer already.
 *
 *     array_keys(Command::missing(Actions::get('publish'), [], ['kind' => 'event', 'title' => 'Picnic']))  →  ['time']
 *     array_keys(Command::missing(Actions::get('publish'), [], ['kind' => 'post']))  →  ['text']
 *     Command::missing(Actions::get('publish'), [], ['kind' => 'post', 'text' => 'Hello'])  →  []
 */
return function (Word $action, array $ideas, array $values): array {
    $fields = Action::fields($action, $ideas, $values);
    $has = $values + ($action->can('before') ? (array) $action->before(array_values($ideas), $values) : []) + array_map(static fn ($field) => $field->default, $fields);
    $isGiven = static fn ($name) => ! in_array($has[$name] ?? null, [null, '', []], true);
    return array_filter($fields, static fn ($field) => ! $field->computed && $field->applies($has) && ! $isGiven($field->name)
        && ($field->required || $field->needs && ! array_filter((array) $field->needs, $isGiven)));
};
