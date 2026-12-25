<?php
namespace Collective;

/**
 * Hides a thing.
 *
 *     $post = make('post', [], ada());
 *     Action::run('hide', $post, ['why' => 'Advertising'], cora());
 *     [$post->state, $post->why]  →  ['hidden', 'Advertising']
 */
return function (Thing $thing, array $values): void {
    $thing->state = 'hidden';
    $thing->why = $values['why'] ?? null;
    Db::update('link', ['value' => 'settled'], ['relation' => 'reports', 'target' => $thing->id]);
};
