<?php
namespace Collective;

/**
 * Connects something with the people who are named in it as helpers: in every field with the fact "helps". They hear of it,
 * and can tick it off. Returns the numbers of those who are new.
 *
 *     $step = make('step', ['helpers' => [ben()->id]], ada());
 *     [Link::exists(ben()->id, 'helps', $step->id), $step->involve()]  →  [true, []]
 *     $step->helpers = [cora()->id, ben()->id];
 *     $step->involve()  →  [cora()->id]
 *     $step->helpers = null; $step->save();
 *     Link::sources($step->id, 'helps')  →  []
 */
return function (Idea $idea): array {
    $fields = array_filter(Field::all($idea->kind), static fn ($field) => (bool) $field->helps);
    if (! $fields) { return []; }
    $people = array_unique(array_filter(array_map('intval', array_merge(...array_map(static fn ($name) => (array) $idea->$name, array_keys($fields))))));
    $had = Link::sources($idea->id, 'helps');
    foreach (array_diff($had, $people) as $id) { Link::remove($id, 'helps', $idea->id); }
    $new = array_values(array_diff($people, $had));
    foreach ($new as $id) { Link::add($id, 'helps', $idea->id); }
    return $new;
};
