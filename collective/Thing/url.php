<?php
namespace Collective;

/**
 * Returns the address of the page of a thing.
 *
 *     Thing::make('photo', ['id' => 25, 'title' => 'Roses at dawn'])->url()  →  '/photos/25-roses-at-dawn'
 *     Thing::make('person', ['id' => 3, 'name' => 'ada'])->url()  →  '/@ada'
 *     Thing::make('space', ['id' => 4, 'name' => 'gardeners'])->url()  →  '/gardeners'
 *     Thing::make('comment', ['id' => 6, 'root' => 0])->url()  →  '/comments/6'
 */
return function (Thing $thing, bool $isFull = false): string {
    $origin = $isFull ? Request::origin() : '';
    if ($thing->kind === 'person') { return "$origin/@$thing->name"; }
    if ($thing->parent && ($root = Thing::get($thing->root ?: $thing->parent)) && $root->id !== $thing->id) { return $root->url($isFull) . "#thing-$thing->id"; }
    if ($thing->name !== '' && $thing->word()->named) { return $origin . rtrim('/' . $thing->word()->prefix, '/') . "/$thing->name"; }
    $slug = Text::slug($thing->title);
    return "$origin/{$thing->word()->address}/$thing->id" . ($slug === '' ? '' : "-$slug");
};
