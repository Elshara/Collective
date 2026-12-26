<?php
namespace Collective;

/**
 * The answers of the poll.
 *
 *     Action::fields(Actions::get('vote'), [make('poll', ['options' => ['Red', 'Blue']])])['choice']->options  →  [1 => 'Red', 2 => 'Blue']
 */
return function (array $ideas, array $values): array {
    $poll = $ideas[0] ?? null;
    $options = [];
    foreach ((array) $poll?->options as $n => $option) { $options[$n + 1] = $option; }
    $mine = $poll && Person::current()->id ? array_filter(explode(',', (string) Link::value(Person::current()->id, 'voted', $poll->id))) : [];
    return Field::list(['choice' => ['type' => $poll?->many ? 'choices' : 'pick', 'title' => $poll?->title ?: 'Your answer', 'literal' => true, 'options' => $options, 'required' => ! $poll?->own, 'default' => $poll?->many ? $mine : ($mine[0] ?? null), 'literal' => true]]
        + ($poll?->own ? ['other' => ['type' => 'line', 'title' => 'Another answer', 'most' => 200]] : []));
};
