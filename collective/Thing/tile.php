<?php
namespace Collective;

/**
 * Shows a thing as a small card with a picture, a title and a few words.
 *
 *     $html = (string) Thing::tile(make('article', ['title' => 'Winter', 'text' => '<p>It snows.</p>'], ada()));
 *     [str_contains($html, '>Winter</a></h3>'), str_contains($html, 'It snows.'), str_contains($html, 'Ada')]  →  [true, true, true]
 */
return function (Thing $thing): Html {
    if ($thing->kind === 'person' || $thing->kind === 'space') { return $thing->portrait(); }
    $kind = $thing->word();
    $facts = $thing->facts(['time', 'price', 'deal', 'spot', 'artist', 'company', 'city']);
    $text = Text::excerpt($thing->summary !== '' ? htmlspecialchars($thing->summary, ENT_NOQUOTES) : $thing->text, 160);
    return Html::article(['class' => 'tile', 'data-thing' => $thing->id], Html::div(['class' => 'tile-picture', 'aria-hidden' => 'true'], $thing->picture === '' ? Icon::show($kind->icon) : Html::img(['src' => File::resized($thing->picture, 480, '16:10'), 'alt' => '', 'loading' => 'lazy', 'decoding' => 'async'])),
        Html::div(['class' => 'tile-body'], Html::h3(Html::a($thing->headline(90), ['href' => $thing->url()])), $facts->isEmpty() ? null : Html::p($facts), $text === '' || $thing->title === '' ? null : Html::p($text),
            Html::p(['class' => 'small'], $thing->author()->title, ' · ', Time::show($thing->published ?: $thing->created), $thing->rating ? [' · ', t('{n} of 5 stars', ['n' => Text::number($thing->rating, 1)])] : null)));
};
