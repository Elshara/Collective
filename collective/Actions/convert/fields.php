<?php
namespace Collective;

/**
 * The kinds that are possible.
 *
 *     isset(Action::fields(Actions::get('convert'), [make('post')])['kind']->options['article'])  →  true
 */
return function (array $ideas, array $values): array {
    return Field::list(['kind' => ['type' => 'choice', 'title' => 'What should it be?', 'required' => true, 'options' => array_map(static fn ($kind) => $kind->called('One'), Kind::used())]]);
};
