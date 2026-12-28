<?php
namespace Collective;

/**
 * Returns the formats that can be offered to somebody who wants to add something: name => Word. These are the ones that are in use, and
 * spaces, which hold all the others and stand in none of them.
 *
 *     [isset(Kind::offered()['photo']), isset(Kind::offered()['space']), isset(Kind::offered(make('album'))['space'])]  →  [true, true, false]
 *     Db::exec('DELETE FROM {idea} WHERE kind = ?', ['album']); Kind::blank();
 *     Kind::offered()  →  []
 */
return function (?Idea $place = null): array {
    return Kind::used($place) + ($place ? [] : array_filter(Kinds::all(), static fn ($kind) => ! in_array($kind->group, ['content', 'moment'], true) && Kind::isOn($kind)));
};
