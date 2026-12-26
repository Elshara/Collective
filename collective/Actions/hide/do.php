<?php
namespace Collective;

/**
 * Hides an idea.
 *
 *     $post = make('post', [], ada());
 *     Action::run('hide', $post, ['why' => 'Advertising'], cora());
 *     [$post->state, $post->why]  →  ['hidden', 'Advertising']
 */
return function (Idea $idea, array $values): void {
    $idea->state = 'hidden';
    $idea->why = $values['why'] ?? null;
    Db::update('link', ['value' => 'settled'], ['relation' => 'reports', 'target' => $idea->id]);
};
