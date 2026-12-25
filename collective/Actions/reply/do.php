<?php
namespace Collective;

/**
 * Adds an answer.
 *
 *     $post = make('post', [], ada());
 *     $outcome = Action::run('reply', $post, ['text' => 'Nice!'], ben());
 *     [$outcome->made->parent === $post->id, $outcome->made->text, $post->replies]  →  [true, '<p>Nice!</p>', 1]
 *     $second = Action::run('reply', $outcome->made, ['text' => 'Thank you'], ada())->made;
 *     [$second->root === $post->id, $post->replies, $outcome->made->replies]  →  [true, 2, 1]
 */
return function (Thing $thing, array $values, Person $person, Outcome $outcome): Thing {
    $reply = Thing::make('comment', ['parent' => $thing->id], $person)->set($values);
    if (! $person->may('publish_directly', $reply)) { $reply->state = 'waiting'; $outcome->message = t('Thank you. It appears as soon as somebody has looked at it.'); }
    $reply->save();
    $reply->mentions();
    $thing->liven();
    if ($reply->root !== $thing->id) { Thing::get($reply->root)?->liven(); }
    $outcome->go = $reply->url();
    return $reply;
};
