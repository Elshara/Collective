<?php
namespace Collective;

/**
 * Makes a post that shows the shared thing. What others share of a shared thing leads to the original.
 *
 *     $post = make('post', ['title' => 'Roses'], ada());
 *     $made = Action::run('share', $post, ['text' => '<p>Look!</p>'], ben())->made;
 *     [$made->shared === $post->id, $post->shares, $made->text]  →  [true, 1, '<p>Look!</p>']
 */
return function (Thing $thing, array $values, Person $person, Outcome $outcome): Thing {
    if ($thing->shared && $thing->text === '' && ($original = Thing::get((int) $thing->shared))) { $thing = $original; }
    $post = Thing::make('post', ['shared' => $thing->id, 'audience' => $thing->audience], $person)->set($values);
    $post->save();
    Link::add($post->id, 'shares', $thing->id);
    $post->mentions();
    $thing->recount();
    $outcome->go = $post->url();
    return $post;
};
