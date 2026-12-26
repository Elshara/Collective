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
return function (Idea $idea, array $values, Person $person, Outcome $outcome): Idea {
    $reply = Idea::make('comment', ['parent' => $idea->id], $person)->set($values);
    if (! $person->may('publish_directly', $reply)) { $reply->state = 'waiting'; $outcome->message = t('Thank you. It appears as soon as somebody has looked at it.'); }
    $reply->save();
    $reply->mentions();
    $idea->liven();
    if ($reply->root !== $idea->id) { Idea::get($reply->root)?->liven(); }
    $outcome->go = $reply->url();
    return $reply;
};
