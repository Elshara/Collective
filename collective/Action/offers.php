<?php
namespace Collective;

/**
 * Returns the actions that a person can do with a thing, in their order: name => Word.
 *
 *     $post = make('post', [], ada());
 *     $offers = Action::offers($post, ada());
 *     [isset($offers['edit']), isset($offers['report'])]  →  [true, false]
 *     $offers = Action::offers($post, ben());
 *     [isset($offers['edit']), isset($offers['report'])]  →  [false, true]
 */
return function (Thing $thing, ?Person $person = null, ?string $group = null): array {
    $offers = [];
    foreach (Actions::all() as $name => $action) {
        if (! $action->inner && ! in_array($action->on, ['kind', 'nothing'], true) && ($group === null || $action->group === $group) && Action::fits($action, $thing, $person ?? Person::current())) { $offers[$name] = $action; }
    }
    uasort($offers, static fn ($a, $b) => [$a->order, $a->name] <=> [$b->order, $b->name]);
    return $offers;
};
