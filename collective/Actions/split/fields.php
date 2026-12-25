<?php
namespace Collective;

/**
 * What the new conversation is called, and what it is.
 *
 *     array_keys(Action::fields(Actions::get('split')))  →  ['title', 'kind']
 */
return function (array $things, array $values): array {
    return Field::list(['title' => ['type' => 'line', 'title' => 'Title', 'required' => true, 'most' => 250], 'kind' => ['type' => 'choice', 'title' => 'What should it be?', 'options' => array_map(static fn ($kind) => $kind->title, Kind::used()), 'default' => 'topic']]);
};
