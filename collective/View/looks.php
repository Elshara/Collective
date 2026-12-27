<?php
namespace Collective;

/**
 * Returns what a question about the display offers, for the facts of a field: the names of these displays, their icons, and what each is like.
 *
 *     $facts = View::looks(['list' => Displays::get('list')]);
 *     [$facts['options'], $facts['icons'], $facts['explains']]  →  [['list' => 'List'], ['list' => 'list'], ['list' => 'One line for each']]
 */
return function (array $displays): array {
    return ['type' => 'choice', 'literal' => true, 'options' => array_map(static fn ($word) => t((string) $word->title), $displays),
        'icons' => array_map(static fn ($word) => $word->icon ?? 'eye', $displays), 'explains' => array_map(static fn ($word) => (string) $word->about, $displays)];
};
