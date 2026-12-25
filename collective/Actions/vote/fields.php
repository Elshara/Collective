<?php
namespace Collective;

/**
 * The answers of the poll.
 *
 *     Action::fields(Actions::get('vote'), [make('poll', ['options' => ['Red', 'Blue']])])['choice']->options  →  [1 => 'Red', 2 => 'Blue']
 */
return function (array $things, array $values): array {
    $poll = $things[0] ?? null;
    $options = [];
    foreach ((array) $poll?->options as $n => $option) { $options[$n + 1] = $option; }
    return Field::list(['choice' => ['type' => $poll?->many ? 'choices' : 'choice', 'title' => $poll?->title ?: 'Your answer', 'options' => $options, 'required' => true, 'widget' => 'buttons', 'literal' => true]]
        + ($poll?->own ? ['other' => ['type' => 'line', 'title' => 'Another answer', 'most' => 200]] : []));
};
