<?php
namespace Collective;

/**
 * Says how much is in a collection, and shows the first pictures.
 *
 *     $collection = make('collection'); Link::add($collection->id, 'holds', make('post')->id);
 *     str_contains($collection->word()->inside($collection), 'One idea')  →  true
 */
return function (Idea $collection, bool $isWhole = false): Html {
    $ids = Link::targets($collection->id, 'holds');
    if ($isWhole || ! $ids) { return Html::raw(''); }
    $ideas = array_slice(array_filter(Find::kind(['content', 'person', 'space'], ['ids' => array_slice($ids, 0, 40), 'sort' => 'given', 'kinds' => array_keys(Kinds::all())])->ideas(40), static fn ($idea) => $idea->picture !== ''), 0, 5);
    return Html::a(['href' => $collection->url(), 'class' => $ideas ? 'album-pictures' : 'button small-button'], $ideas ? array_map(static fn ($idea) => Html::span(Html::img(['src' => File::resized($idea->picture, 300, '1:1'), 'alt' => '', 'loading' => 'lazy'])), array_values($ideas)) : null, $ideas ? Html::span(Text::count(count($ids), 'One idea', '{n} ideas'), ['class' => 'album-count']) : Text::count(count($ids), 'One idea', '{n} ideas'));
};
