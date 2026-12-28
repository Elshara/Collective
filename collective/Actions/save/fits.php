<?php
namespace Collective;

/**
 * Everything can be kept for later, except where whoever has built the format does not want it.
 *
 *     Action::fits(Actions::get('save'), make('post'), ben())  →  true
 *     make('kind', ['name' => 'wish', 'title' => 'Wish', 'plural' => 'Wishes', 'saving' => false], olivia());
 *     Action::fits(Actions::get('save'), make('wish'), ben())  →  false
 */
return function (Idea $idea, Person $person): bool {
    return $idea->word()->saving !== false;
};
