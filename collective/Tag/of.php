<?php
namespace Collective;

/**
 * Returns the idea for a tag. If there is none yet, one is made; with $isKept = false it exists only for this page.
 *
 *     $tag = Tag::of('Wild Roses');
 *     [$tag->name, $tag->title, Tag::of('wild roses')->id === $tag->id]  →  ['wild roses', 'Wild Roses', true]
 *     Tag::of('nothing', false)->id  →  0
 */
return function (string $name, bool $isKept = true): Idea {
    $title = mb_substr(Input::clean(ltrim($name, '#')), 0, 100);
    $name = mb_strtolower($title);
    $tag = Idea::called('tag', $name) ?? Idea::make('tag', ['name' => $name, 'title' => $title], Person::guest());
    return $tag->id || ! $isKept || $name === '' ? $tag : $tag->save();
};
