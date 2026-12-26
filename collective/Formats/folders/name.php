<?php
namespace Collective;

/**
 * Returns where the text of a thing stands: articles/2024-05-01-roses.md
 *
 *     Formats::get('folders')->name(Thing::make('article', ['title' => 'Red roses', 'published' => 86400 * 200], ada()))  →  'articles/1970-07-20-red-roses.md'
 */
return function (Thing $thing): string {
    $time = $thing->published ?: $thing->created;
    $title = $thing->name ?: mb_substr(Text::slug($thing->headline(60)), 0, 60);
    return Export::page($thing->word()) . '/' . ($thing->name !== '' || ! $time ? '' : Time::date($time, 'Y-m-d') . '-') . trim($title ?: $thing->kind, '-') . ($title === '' || $thing->title === '' && $thing->name === '' ? "-$thing->id" : '') . '.md';
};
