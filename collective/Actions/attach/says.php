<?php
namespace Collective;

/**
 * An album is filled, a post has something attached to it, and a person has a shelf.
 *
 *     [Actions::get('attach')->says(make('post'), []), Actions::get('attach')->says(make('album'), []), Actions::get('attach')->says(ada(), [])]  →  ['Attach something', 'Add something you have', 'Put something on the shelf']
 */
return function (Idea $idea, array $values): string {
    if ($idea instanceof Person || $idea instanceof Space) { return t('Put something on the shelf'); }
    return $idea->word()->attaches ? t('Add something you have') : Actions::get('attach')->called('Do', [], $idea);
};
