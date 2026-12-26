<?php
namespace Collective;

/**
 * Returns the numbers of all things that are taken along, the oldest first; those of a list ("view") in its own order.
 *
 *     $a = make('post', ['published' => 2000], ada()); $b = make('post', ['published' => 1000], ada()); ben();
 *     Export::ids(ada(), ['what' => 'mine', 'kinds' => ['post']]) === [$b->id, $a->id]  →  true
 *     Export::ids(ben(), ['view' => ['kinds' => ['post'], 'sort' => 'newest']]) === [$a->id, $b->id]  →  true
 */
return static function (Person $person, array $choice): array {
    if (isset($choice['view'])) {
        $before = Person::current();
        Person::current($person);
        try { return (new Find((array) $choice['view']))->ids(2000000); } finally { Person::current($before); }
    }
    [$where, $values] = Export::where($person, $choice);
    // What other things need comes first: the people, then the kinds and roles that they have made, then the spaces
    $first = "'" . implode("', '", Words::KINDS) . "'";
    return array_map('intval', Db::column("SELECT t.id FROM {thing} t WHERE $where ORDER BY CASE WHEN t.kind = 'person' THEN 0 WHEN t.kind IN ($first) THEN 1 WHEN t.kind = 'space' THEN 2 ELSE 3 END, CASE WHEN t.published > 0 THEN t.published ELSE t.created END, t.id", $values));
};
