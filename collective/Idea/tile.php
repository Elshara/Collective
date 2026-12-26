<?php
namespace Collective;

/**
 * Shows an idea as a small card with a picture, a title and a few words. Without a picture the words get its place.
 *
 *     $html = (string) Idea::tile(make('article', ['title' => 'Winter', 'text' => '<p>It snows.</p>'], ada()));
 *     [str_contains($html, '>Winter</a></h3>'), str_contains($html, 'It snows.'), str_contains($html, 'Ada')]  →  [true, true, true]
 *     str_contains($html, 'tile-picture')  →  false
 *     str_contains((string) Idea::tile(make('photo', ['image' => File::add(picture(), 'a.png', ada())], ada())), 'tile-picture')  →  true
 *
 * An album, a folder and the like say how much is in them.
 *
 *     $folder = make('folder'); make('post', ['place' => $folder->id]);
 *     str_contains(Idea::tile($folder), '1 post')  →  true
 */
return function (Idea $idea, ?Html $menu = null): Html {
    if ($idea->kind === 'person' || $idea->kind === 'space') { return $idea->portrait($menu); }
    $kind = $idea->word();
    $facts = $idea->facts(['time', 'price', 'deal', 'spot', 'artist', 'company', 'city']);
    $hasPicture = $idea->picture !== '';
    $length = $idea->length();
    $many = $kind->attaches ? Kind::amount($idea->tally()) : '';
    $text = Text::excerpt($idea->summary !== '' ? htmlspecialchars($idea->summary, ENT_NOQUOTES) : $idea->text, $hasPicture ? 160 : 400);
    return Html::article(['class' => ['tile', $hasPicture ? null : 'is-text'], 'data-idea' => $idea->id], $hasPicture ? Html::div(['class' => 'tile-picture', 'aria-hidden' => 'true'], Html::img(['src' => File::resized($idea->picture, 480, '16:10'), 'alt' => '', 'loading' => 'lazy', 'decoding' => 'async']), $many !== '' ? Html::span(Icon::show($kind->icon), $many, ['class' => 'tile-length is-many']) : ($length || $kind->is('video') ? Html::span(Icon::show('play'), $length ? Time::long($length) : null, ['class' => 'tile-length']) : null)) : null,
        Html::div(['class' => 'tile-body'], $hasPicture ? null : Icon::show($kind->icon), Html::h3(Html::a($idea->headline($hasPicture ? 90 : 220), ['href' => $idea->url(), 'rel' => 'bookmark'])), $facts->isEmpty() ? null : Html::p($facts), $text === '' || $idea->title === '' ? null : Html::p($text),
            Html::div(['class' => 'tile-foot'], Html::p(['class' => 'small'], $idea->author()->title, ' · ', Time::show($idea->published ?: $idea->created), $length ? Html::span(' · ', Time::long($length), ['class' => $hasPicture ? 'only-heard' : null]) : null, $many !== '' ? Html::span(' · ', $many, ['class' => $hasPicture ? 'only-heard' : null]) : null, $idea->rating ? [' · ', t('{n} of 5 stars', ['n' => Text::number($idea->rating, 1)])] : null), $menu)));
};
