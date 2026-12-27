<?php
namespace Collective;

/**
 * Returns what can be done with many of the ideas in a list at once: ['Change' => ['move' => Move, …], …].
 *
 *     $deeds = (new View(['kinds' => ['photo']]))->deeds();
 *     [isset($deeds['Change']['delete']), isset($deeds['React']['like']), isset($deeds['People']['suspend'])]  →  [true, true, false]
 *     isset((new View(['kinds' => ['person']]))->deeds()['People']['suspend'])  →  true
 */
return function (View $view): array {
    $kinds = (array) ($view->find->view['kinds'] ?? []) ?: array_keys(Kind::used());
    $in = (int) ($view->find->view['in'] ?? 0);
    $titles = ['manage' => 'Change', 'moderate' => 'Moderate', 'people' => 'People', 'react' => 'React', 'use' => 'Use', 'members' => 'Members', 'safety' => 'Safety'];
    $groups = [];
    foreach (Actions::all() as $name => $action) {
        if ($action->inner || $action->on === 'kind' || $action->on === 'nothing' && ! $action->page || in_array($name, ['reply', 'report', 'block', 'attend', 'vote', 'join', 'leave', 'attach'], true)) { continue; }
        if (! $in && in_array('in', (array) $action->takes, true)) { continue; }
        if (! array_filter($kinds, static fn ($kind) => array_intersect(['*', $kind, Kinds::find($kind)?->group], (array) $action->kinds))) { continue; }
        $groups[$titles[$action->group] ?? 'Other'][$name] = $action;
    }
    foreach ($groups as &$actions) { uasort($actions, static fn ($a, $b) => $a->order <=> $b->order); }
    return $groups;
};
