<?php
namespace Collective;

/**
 * Returns whether search engines should know about a thing: everyone can see it, it was made here, and there is something
 * in it.
 *
 *     Thing::isFindable(make('article', ['title' => 'Roses']))  →  true
 *     Thing::isFindable(make('article', ['title' => 'Roses', 'audience' => 'members']))  →  false
 *     Thing::isFindable(make('post', ['title' => '', 'text' => '<p>Yes!</p>']))  →  false
 */
return function (Thing $thing): bool {
    return $thing->audience === 'everyone' && $thing->state === 'public' && $thing->origin === '' && ! $thing->parent && ! $thing->hidden
        && ($thing->kind === 'person' ? $thing->text !== '' || $thing->picture !== '' || $thing->followers > 0 : ($thing->kind === 'tag' ? $thing->members >= 2 : $thing->title !== '' || $thing->picture !== '' || mb_strlen(Text::plain($thing->text)) > 40));
};
