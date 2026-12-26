<?php
namespace Collective;

/**
 * There is something that can point to it.
 *
 *     [Action::fits(Actions::get('collect'), make('post'), ben()), Action::fits(Actions::get('collect'), ada(), ben())]  →  [true, true]
 *     Setting::set('kinds', ['folder' => false, 'collection' => false, 'project' => false]);
 *     [Action::fits(Actions::get('collect'), make('post'), ben()), Action::fits(Actions::get('collect'), make('photo'), ben())]  →  [false, true]
 */
return function (Idea $idea): bool {
    return (bool) Kind::shelves([$idea->kind]);
};
