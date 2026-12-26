<?php
namespace Collective;

/**
 * Says how much is in a collection, and shows the first pictures.
 *
 *     $collection = make('collection'); Link::add($collection->id, 'holds', make('post')->id);
 *     str_contains($collection->word()->inside($collection), 'One thing')  →  true
 */
return function (Thing $collection, bool $isWhole = false): Html {
    $ids = Link::targets($collection->id, 'holds');
    if ($isWhole || ! $ids) { return Html::raw(''); }
    $things = array_slice(array_filter(Find::kind(['content', 'person', 'space'], ['ids' => array_slice($ids, 0, 40), 'sort' => 'given', 'kinds' => array_keys(Kinds::all())])->things(40), static fn ($thing) => $thing->picture !== ''), 0, 5);
    return Html::a(['href' => $collection->url(), 'class' => $things ? 'album-pictures' : 'button small-button'], $things ? array_map(static fn ($thing) => Html::span(Html::img(['src' => File::resized($thing->picture, 300, '1:1'), 'alt' => '', 'loading' => 'lazy'])), array_values($things)) : null, $things ? Html::span(Text::count(count($ids), 'One thing', '{n} things'), ['class' => 'album-count']) : Text::count(count($ids), 'One thing', '{n} things'));
};
