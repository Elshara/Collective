<?php
namespace Collective;

/**
 * Shows in a few lines who has said something, and what. A note can stand below it.
 *
 *     $post = make('post', ['title' => '', 'text' => '<p>Roses <b>need</b> sun</p>'], ada());
 *     $html = (string) Idea::voice($post);
 *     [str_contains($html, '>Ada</a>'), str_contains($html, 'Roses need sun'), substr_count($html, "href=\"{$post->url()}\"")]  →  [true, true, 1]
 */
return function (Idea $idea, string $note = ''): Html {
    $author = $idea->author();
    $time = $idea->published ?: $idea->created;
    $text = $idea->said && mb_strlen(Text::plain($idea->text)) < 400 ? Html::raw(strip_tags(preg_replace('@</p>\s*<p[^>]*>@i', ' ', Sentence::shown($idea->text, null)), '<span>')) : $idea->headline(280);
    return Html::li(['class' => 'line', 'data-idea' => $idea->id], Idea::avatar($author, '', false), Html::div(['class' => 'grow'],
        Html::div(Html::a($author->title, ['href' => $author->id ? $author->url() : null, 'class' => 'name']), Html::span(' · ', ['class' => 'muted']), Html::a(['href' => $idea->url(), 'rel' => 'bookmark', 'class' => 'muted small', 'aria-label' => $idea->label(Time::ago($time))], Time::show($time))),
        Html::div(['class' => 'voice'], $text), $note !== '' ? Html::div($note, ['class' => 'muted small']) : null));
};
