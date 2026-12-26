<?php
namespace Collective;

/**
 * The collections of the person, or the name of a new one.
 *
 *     Person::current(ada()); $collection = make('collection', ['title' => 'Best roses'], ada());
 *     Action::fields(Actions::get('collect'))['collection']->options[$collection->id]  →  'Best roses'
 */
return function (array $ideas, array $values): array {
    $own = [];
    foreach (Find::kind('collection', ['person' => Person::current()->id, 'sort' => 'active'])->ideas(200) as $id => $idea) { $own[$id] = $idea->title; }
    return Field::list(['collection' => ['type' => 'choice', 'title' => 'Which one?', 'options' => $own, 'needs' => ['new'], 'literal' => true], 'new' => ['type' => 'line', 'title' => 'Or a new one, with this name', 'most' => 100]]);
};
