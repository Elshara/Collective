<?php
namespace Collective;

/**
 * Makes an idea of a row of the table: a Person, a Space or a Chat if it is one. An idea that has been read before stays the same
 * object, so that a change is seen everywhere.
 *
 *     get_class(Idea::from(['id' => 9001, 'kind' => 'person']))  →  'Collective\Person'
 *     Idea::from(['id' => 9002, 'kind' => 'post', 'data' => '{"colour":"red"}'])->colour  →  'red'
 */
return function (array $row): Idea {
    $id = (int) ($row['id'] ?? 0);
    if ($id && ($known = Idea::known($id)) && $known->revision >= (int) ($row['revision'] ?? 0)) { return $known; }
    // The kind says which class its ideas have. Kinds that people have made inherit it, but may not name any other class
    $name = ($row['kind'] ?? '') === 'person' ? 'Person' : (string) (Kinds::find((string) ($row['kind'] ?? ''))?->class ?? '');
    $class = $name !== '' && is_subclass_of($name = __NAMESPACE__ . "\\$name", Idea::class) ? $name : Idea::class;
    $idea = new $class($row);
    if ($id) { Idea::known($id, $idea); }
    return $idea;
};
