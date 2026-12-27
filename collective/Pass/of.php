<?php
namespace Collective;

/**
 * Returns the keys of a person, the newest first, also those that do not work any more: the history names them.
 *
 *     Pass::make(ada(), 'One'); Pass::make(ada(), 'Two'); Pass::make(ben(), 'Three');
 *     array_map(fn ($pass) => $pass->title, Pass::of(ada()))  →  ['Two', 'One']
 */
return function (Person $person): array {
    return array_map(static fn ($row) => new Pass($row), Db::all('SELECT * FROM {pass} WHERE person = ? AND type = \'key\' ORDER BY id DESC', [$person->id]));
};
