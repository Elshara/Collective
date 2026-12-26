<?php
namespace Collective;

/**
 * Changes one field.
 *
 *     $a = make('quote', ['text' => 'A'], ada()); $b = make('quote', ['text' => 'B'], ada());
 *     Action::run('change', [$a, $b], ['field' => 'by', 'by' => 'Goethe'], ada())->message  →  'Changed: 2 ideas.'
 *     [$a->by, $b->by, $a->text]  →  ['Goethe', 'Goethe', 'A']
 */
return function (Idea $idea, array $values): void {
    $name = (string) $values['field'];
    if (isset(Field::asked($idea->kind)[$name])) { $idea->set([$name => $values[$name] ?? null]); }
};
