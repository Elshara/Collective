<?php
namespace Collective;

/**
 * Writes one idea as part of a page. Comments stand a little to the side.
 *
 *     $post = make('post', ['title' => 'Roses', 'text' => '<p>Red</p>', 'published' => 86400], ada());
 *     $html = Formats::get('html')->item($post, []);
 *     [str_contains($html, '<h2><a href="' . $post->url(true) . '">Roses</a></h2>'), str_contains($html, '<p>Red</p>')]  →  [true, true]
 */
return function (Idea $idea, array $about): string {
    $time = $idea->published ?: $idea->created;
    $when = Html::time(['datetime' => Time::iso($time)], Time::date($time, t('j F Y, H:i')));
    $isUntitled = $idea->title === '';
    $root = $idea->parent && empty($about['isAnswer']) ? Idea::get($idea->root) : null;
    // Tags that stand in the text already need no line of their own
    $tags = array_filter($idea->tags(), static fn ($tag) => mb_stripos($idea->text, "#$tag") === false);
    return Html::article(['id' => "idea-$idea->id", 'class' => empty($about['isAnswer']) ? null : 'answer'], $isUntitled ? null : Html::h2(Html::a($idea->headline(200), ['href' => $idea->url(true)])),
        Html::p(['class' => 'when'], $idea->kind === 'person' ? "@$idea->name" : $idea->author()->title, ' · ', $isUntitled ? Html::a($when, ['href' => $idea->url(true)]) : $when, $root ? [' · ', t('About: {title}', ['title' => $root->headline(80)])] : null, $idea->state === 'public' ? null : [' · ', t(View::nameOf('state', $idea->state, [$idea->kind]) ?: $idea->state)]),
        Html::raw($idea->abroad()), $tags ? Html::p(implode(' ', array_map(static fn ($tag) => "#$tag", $tags)), ['class' => 'tags']) : null) . "\n";
};
