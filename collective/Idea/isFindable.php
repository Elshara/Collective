<?php
namespace Collective;

/**
 * Returns whether search engines should know about an idea: everyone can see it, it was made here, and there is something
 * in it.
 *
 *     Idea::isFindable(make('article', ['title' => 'Roses']))  →  true
 *     Idea::isFindable(make('article', ['title' => 'Roses', 'audience' => 'members']))  →  false
 *     Idea::isFindable(make('post', ['title' => '', 'text' => '<p>Yes!</p>']))  →  false
 */
return function (Idea $idea): bool {
    return $idea->audience === 'everyone' && $idea->state === 'public' && $idea->origin === '' && ! $idea->parent && ! $idea->hidden
        && ($idea->kind === 'person' ? $idea->text !== '' || $idea->picture !== '' || $idea->followers > 0 : ($idea->kind === 'tag' ? $idea->members >= 2 : $idea->title !== '' || $idea->picture !== '' || mb_strlen(Text::plain($idea->text)) > 40));
};
