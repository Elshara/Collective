<?php
namespace Collective;

/**
 * Returns the person who has made a thing. If the person is gone, it is a guest called "Somebody".
 *
 *     make('post', ['title' => 'Roses'], ben())->author()->title  →  'Ben'
 *     Thing::make('post', ['person' => 99999999])->author()->title  →  'Somebody'
 */
return function (Thing $thing): Person {
    $person = $thing->kind === 'person' ? $thing : Thing::get($thing->person);
    return $person instanceof Person ? $person : new Person(['kind' => 'person', 'title' => t('Somebody')]);
};
