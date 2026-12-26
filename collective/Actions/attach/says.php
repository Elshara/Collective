<?php
namespace Collective;

/**
 * An album is filled, a post has something attached to it.
 *
 *     [Actions::get('attach')->says(make('post'), []), Actions::get('attach')->says(make('album'), [])]  →  ['Attach something', 'Add something you have']
 */
return function (Idea $idea, array $values): string {
    return $idea->word()->attaches ? t('Add something you have') : Actions::get('attach')->called('Do', [], $idea);
};
