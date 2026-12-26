<?php
namespace Collective;

/**
 * Adds and removes tags.
 *
 *     $post = make('post', ['tags' => ['roses', 'red']], ada());
 *     Action::run('tag', $post, ['add' => 'garden, roses', 'remove' => 'RED'], ada());
 *     $post->tags  →  ['roses', 'garden']
 */
return function (Idea $idea, array $values): void {
    $tags = [];
    foreach (array_merge((array) $idea->tags, (array) ($values['add'] ?? [])) as $tag) { $tags[mb_strtolower($tag)] ??= $tag; }
    foreach ((array) ($values['remove'] ?? []) as $tag) { unset($tags[mb_strtolower($tag)]); }
    $idea->tags = array_values($tags);
};
