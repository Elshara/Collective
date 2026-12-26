<?php
namespace Collective;

/**
 * Divides what is in an idea into the parts in which its page shows it. The kind says with "shows" which there are: the name
 * of a kind, "attached" for albums, folders and the like, or * for everything that belongs to no other part. Only those with
 * something in them are returned, each with its kinds and how many there are.
 *
 *     $folder = make('folder'); make('post', ['place' => $folder->id]); make('album', ['place' => $folder->id]); make('photo', ['place' => $folder->id]);
 *     $folder->parts()  →  ['attached' => ['album' => 1], '*' => ['post' => 1, 'photo' => 1]]
 *     $post = make('post'); make('project', ['place' => $post->id]);
 *     [$post->parts(), make('folder')->parts()]  →  [['attached' => ['project' => 1]], []]
 */
return function (Idea $idea): array {
    $left = $idea->tally();
    $names = array_keys((array) $idea->word()->shows);
    $parts = array_fill_keys($names, []);
    foreach (array_diff($names, ['*']) as $part) {
        $parts[$part] = array_filter($left, static fn ($name) => $part === 'attached' ? (bool) Kinds::get($name)->attaches : Kinds::get($name)->is($part), ARRAY_FILTER_USE_KEY);
        $left = array_diff_key($left, $parts[$part]);
    }
    if (isset($parts['*'])) { $parts['*'] = $left; }
    return array_filter($parts);
};
