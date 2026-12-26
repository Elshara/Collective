<?php
namespace Collective;

/**
 * Makes a thing of a row of the table: a Person, a Space or a Chat if it is one. A thing that has been read before stays the same
 * object, so that a change is seen everywhere.
 *
 *     get_class(Thing::from(['id' => 9001, 'kind' => 'person']))  →  'Collective\Person'
 *     Thing::from(['id' => 9002, 'kind' => 'post', 'data' => '{"colour":"red"}'])->colour  →  'red'
 */
return function (array $row): Thing {
    $id = (int) ($row['id'] ?? 0);
    if ($id && ($known = Thing::known($id)) && $known->revision >= (int) ($row['revision'] ?? 0)) { return $known; }
    // The kind says which class its things have. Kinds that people have made inherit it, but may not name any other class
    $name = ($row['kind'] ?? '') === 'person' ? 'Person' : (string) (Kinds::find((string) ($row['kind'] ?? ''))?->class ?? '');
    $class = $name !== '' && is_subclass_of($name = __NAMESPACE__ . "\\$name", Thing::class) ? $name : Thing::class;
    $thing = new $class($row);
    if ($id) { Thing::known($id, $thing); }
    return $thing;
};
