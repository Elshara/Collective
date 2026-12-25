<?php
namespace Collective;

/**
 * Adds and removes tags.
 *
 *     $post = make('post', ['tags' => ['roses', 'red']], ada());
 *     Action::run('tag', $post, ['add' => 'garden, roses', 'remove' => 'RED'], ada());
 *     $post->tags  →  ['roses', 'garden']
 */
return function (Thing $thing, array $values): void {
    $tags = [];
    foreach (array_merge((array) $thing->tags, (array) ($values['add'] ?? [])) as $tag) { $tags[mb_strtolower($tag)] ??= $tag; }
    foreach ((array) ($values['remove'] ?? []) as $tag) { unset($tags[mb_strtolower($tag)]); }
    $thing->tags = array_values($tags);
};
