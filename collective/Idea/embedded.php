<?php
namespace Collective;

/**
 * Shows an idea as a part of another website: who made it, what it is, and a way here. It is the same for everybody,
 * because the other website must not learn anything about who looks at it.
 *
 *     $photo = make('photo', ['title' => 'Roses', 'text' => '<p>Red</p>'], ada());
 *     $html = (string) Idea::embedded($photo);
 *     [str_contains($html, 'Roses'), str_contains($html, 'Ada'), str_contains($html, '<form'), str_contains($html, 'href="' . $photo->url())]  →  [true, true, false, true]
 */
return function (Idea $idea): Html {
    $author = $idea->author();
    $locked = $idea->word()->can('closed') ? $idea->word()->closed($idea, Person::current()) : null;
    return Html::article(['class' => 'card idea embedded', 'data-idea' => $idea->id],
        $idea->kind === 'person' ? null : Html::div(['class' => 'by'], Idea::avatar($author), Html::div(['class' => 'grow'], Html::div(Html::a($author->title, ['href' => $author->leads(), 'class' => 'name'])), Html::div(['class' => 'muted'], Html::a(['href' => $idea->url()], Html::time(['datetime' => Time::iso($idea->published ?: $idea->created)], Time::date($idea->published ?: $idea->created, t('j F Y'))))))),
        $idea->title === '' ? null : Html::h1(['class' => 'title'], Html::a($idea->title, ['href' => $idea->url()])),
        $locked ? Html::p(['class' => 'note'], Icon::show('lock'), (string) $locked) : [$idea->contents('head'), $idea->summary === '' ? null : Html::p($idea->summary, ['class' => 'summary']), $idea->contents($idea->kind === 'person' ? 'about' : 'body'), $idea->contents('facts')],
        Html::p(['class' => 'row embedded-foot'], Html::a(['href' => $idea->url(), 'class' => 'button small-button'], Icon::show('external-link'), t('Open')), $idea->reactions ? Html::span(['class' => 'muted'], Text::count($idea->reactions, 'One reaction', '{n} reactions')) : null, $idea->replies ? Html::span(['class' => 'muted'], Actions::get('reply')->called('count', ['n' => $idea->replies], $idea)) : null,
            Html::a(['href' => '/', 'class' => 'muted end'], (string) Setting::get('name'))));
};
