<?php
namespace Collective;

/**
 * Goes on with the action that has been chosen, for all ideas that have been chosen.
 *
 *     $photo = make('photo', [], ada()); $other = make('photo', [], ada());
 *     Action::run('several', null, ['of' => '/photos', 'which' => [$photo->id, $other->id], 'what' => 'delete'], ada())->go === "/do/delete?about=$photo->id%2C$other->id&go=%2Fphotos"  →  true
 */
return function (mixed $nothing, array $values, Person $person, Outcome $outcome): void {
    $view = View::at((string) ($values['of'] ?? '')) ?? throw new Problem(t('This page does not exist.'), '', 404);
    $which = array_map('strval', (array) $values['which']);
    $outcome->go = '/do/' . $values['what'] . '?' . http_build_query((in_array('all', $which, true) ? ['all' => $view->sealed()] : ['about' => implode(',', $which)]) + ['go' => $view->address()]);
};
