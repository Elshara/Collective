<?php
namespace Collective;

/**
 * People are not deleted like posts: they leave the network, or are suspended.
 *
 *     [Action::fits(Actions::get('delete'), make('post'), ada()), Action::fits(Actions::get('delete'), ada(), cora())]  →  [true, false]
 */
return function (Idea $idea, Person $person): bool {
    return $idea->kind !== 'person';
};
