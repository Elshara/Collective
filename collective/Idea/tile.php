<?php
namespace Collective;

/**
 * Shows an idea as a small card with a picture, a title and a few words.
 *
 *     $html = (string) Idea::tile(make('article', ['title' => 'Winter', 'text' => '<p>It snows.</p>'], ada()));
 *     [str_contains($html, '>Winter</a></h3>'), str_contains($html, 'It snows.'), str_contains($html, 'Ada')]  →  [true, true, true]
 */
return function (Idea $idea): Html {
    if ($idea->kind === 'person' || $idea->kind === 'space') { return $idea->portrait(); }
    $kind = $idea->word();
    $facts = $idea->facts(['time', 'price', 'deal', 'spot', 'artist', 'company', 'city']);
    $text = Text::excerpt($idea->summary !== '' ? htmlspecialchars($idea->summary, ENT_NOQUOTES) : $idea->text, 160);
    return Html::article(['class' => 'tile', 'data-idea' => $idea->id], Html::div(['class' => 'tile-picture', 'aria-hidden' => 'true'], $idea->picture === '' ? Icon::show($kind->icon) : Html::img(['src' => File::resized($idea->picture, 480, '16:10'), 'alt' => '', 'loading' => 'lazy', 'decoding' => 'async'])),
        Html::div(['class' => 'tile-body'], Html::h3(Html::a($idea->headline(90), ['href' => $idea->url()])), $facts->isEmpty() ? null : Html::p($facts), $text === '' || $idea->title === '' ? null : Html::p($text),
            Html::p(['class' => 'small'], $idea->author()->title, ' · ', Time::show($idea->published ?: $idea->created), $idea->rating ? [' · ', t('{n} of 5 stars', ['n' => Text::number($idea->rating, 1)])] : null)));
};
