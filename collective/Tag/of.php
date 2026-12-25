<?php
namespace Collective;

/**
 * Returns the thing for a tag. If there is none yet, one is made; with $isKept = false it exists only for this page.
 *
 *     $tag = Tag::of('Wild Roses');
 *     [$tag->name, $tag->title, Tag::of('wild roses')->id === $tag->id]  →  ['wild roses', 'Wild Roses', true]
 *     Tag::of('nothing', false)->id  →  0
 */
return function (string $name, bool $isKept = true): Thing {
    $title = mb_substr(Input::clean(ltrim($name, '#')), 0, 100);
    $name = mb_strtolower($title);
    $tag = Thing::called('tag', $name) ?? Thing::make('tag', ['name' => $name, 'title' => $title], Person::guest());
    return $tag->id || ! $isKept || $name === '' ? $tag : $tag->save();
};
