<?php
namespace Collective;

/**
 * Makes a post that shows the shared idea. What others share of a shared idea leads to the original.
 *
 *     $post = make('post', ['title' => 'Roses'], ada());
 *     $made = Action::run('share', $post, ['text' => '<p>Look!</p>'], ben())->made;
 *     [$made->shared === $post->id, $post->shares, $made->text]  →  [true, 1, '<p>Look!</p>']
 */
return function (Idea $idea, array $values, Person $person, Outcome $outcome): Idea {
    if ($idea->shared && $idea->text === '' && ($original = Idea::get((int) $idea->shared))) { $idea = $original; }
    $post = Idea::make('post', ['shared' => $idea->id, 'audience' => $idea->audience], $person)->set($values);
    $post->save();
    Link::add($post->id, 'shares', $idea->id);
    $post->mentions();
    $idea->recount();
    $outcome->go = $post->url();
    return $post;
};
