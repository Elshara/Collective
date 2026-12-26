<?php
namespace Collective;

/**
 * Returns the field that says of the ideas of a kind whether they are done, or null. A field of the type "done" is one: it
 * gives them a box in every list. A choice can be one as well: its fact "tick" is the answer that means done.
 *
 *     $step = Kind::tick(Kinds::get('step')); $project = Kind::tick(Kinds::get('project'));
 *     [$step->name, $step->tick, $project->name, $project->tick, Kind::tick(Kinds::get('post'))]  →  ['done', true, 'stage', 'done', null]
 */
return function (Word $kind): ?Field {
    foreach (Field::all($kind->name) as $field) { if ($field->tick) { return $field; } }
    return null;
};
