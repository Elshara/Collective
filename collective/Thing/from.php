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
    $class = match (true) {
        ($row['kind'] ?? '') === 'person' => Person::class,
        ($row['kind'] ?? '') === 'chat' => Chat::class,
        ($row['kind'] ?? '') === 'import' => Import::class,
        (bool) Kinds::find((string) ($row['kind'] ?? ''))?->is('space') => Space::class,
        default => Thing::class,
    };
    $thing = new $class($row);
    if ($id) { Thing::known($id, $thing); }
    return $thing;
};
