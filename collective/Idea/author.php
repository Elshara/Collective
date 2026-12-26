<?php
namespace Collective;

/**
 * Returns the person who has made an idea. If the person is gone, it is a guest called "Somebody".
 *
 *     make('post', ['title' => 'Roses'], ben())->author()->title  →  'Ben'
 *     Idea::make('post', ['person' => 99999999])->author()->title  →  'Somebody'
 */
return function (Idea $idea): Person {
    $person = $idea->kind === 'person' ? $idea : Idea::get($idea->person);
    return $person instanceof Person ? $person : new Person(['kind' => 'person', 'title' => t('Somebody')]);
};
