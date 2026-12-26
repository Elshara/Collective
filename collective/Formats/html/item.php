<?php
namespace Collective;

/**
 * Writes one thing as part of a page. Comments stand a little to the side.
 *
 *     $post = make('post', ['title' => 'Roses', 'text' => '<p>Red</p>', 'published' => 86400], ada());
 *     $html = Formats::get('html')->item($post, []);
 *     [str_contains($html, '<h2><a href="' . $post->url(true) . '">Roses</a></h2>'), str_contains($html, '<p>Red</p>')]  →  [true, true]
 */
return function (Thing $thing, array $about): string {
    $time = $thing->published ?: $thing->created;
    $when = Html::time(['datetime' => Time::iso($time)], Time::date($time, t('j F Y, H:i')));
    $isUntitled = $thing->title === '';
    $root = $thing->parent && empty($about['isAnswer']) ? Thing::get($thing->root) : null;
    // Tags that stand in the text already need no line of their own
    $tags = array_filter($thing->tags(), static fn ($tag) => mb_stripos($thing->text, "#$tag") === false);
    return Html::article(['id' => "thing-$thing->id", 'class' => empty($about['isAnswer']) ? null : 'answer'], $isUntitled ? null : Html::h2(Html::a($thing->headline(200), ['href' => $thing->url(true)])),
        Html::p(['class' => 'when'], $thing->kind === 'person' ? "@$thing->name" : $thing->author()->title, ' · ', $isUntitled ? Html::a($when, ['href' => $thing->url(true)]) : $when, $root ? [' · ', t('About: {title}', ['title' => $root->headline(80)])] : null, $thing->state === 'public' ? null : [' · ', t(View::nameOf('state', $thing->state, [$thing->kind]) ?: $thing->state)]),
        Html::raw($thing->abroad()), $tags ? Html::p(implode(' ', array_map(static fn ($tag) => "#$tag", $tags)), ['class' => 'tags']) : null) . "\n";
};
