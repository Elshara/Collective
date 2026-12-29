<?php
namespace Collective;

/**
 * Puts the groups of a list in order: where people choose from several answers, in the order in which these are asked; otherwise the largest first.
 *
 *     $view = new View(['kinds' => ['project'], 'group' => 'stage'], [], '/projects');
 *     View::inOrder($view, 'stage', ['running' => 5, 'planned' => 3, 'idea' => 1])  →  ['idea' => 1, 'planned' => 3, 'running' => 5]
 *     View::inOrder($view, 'person', ['5' => 3, '2' => 1])  →  [5 => 3, 2 => 1]
 */
return function (View $view, string $field, array $groups): array {
    foreach ((array) ($view->find->view['kinds'] ?? []) as $kind) {
        $of = Field::all((string) $kind)[$field] ?? null;
        if ($of && $of->type()->is('choice') && ! $of->grows) { return array_replace(array_intersect_key($of->options(), $groups), $groups); }
    }
    return $groups;
};
