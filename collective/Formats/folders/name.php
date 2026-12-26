<?php
namespace Collective;

/**
 * Returns where the text of an idea stands: articles/2024-05-01-roses.md
 *
 *     Formats::get('folders')->name(Idea::make('article', ['title' => 'Red roses', 'published' => 86400 * 200], ada()))  →  'articles/1970-07-20-red-roses.md'
 */
return function (Idea $idea): string {
    $time = $idea->published ?: $idea->created;
    $title = $idea->name ?: mb_substr(Text::slug($idea->headline(60)), 0, 60);
    return Export::page($idea->word()) . '/' . ($idea->name !== '' || ! $time ? '' : Time::date($time, 'Y-m-d') . '-') . trim($title ?: $idea->kind, '-') . ($title === '' || $idea->title === '' && $idea->name === '' ? "-$idea->id" : '') . '.md';
};
