<?php
namespace Collective;

/**
 * Shows a thing as a part of another website: who made it, what it is, and a way here. It is the same for everybody,
 * because the other website must not learn anything about who looks at it.
 *
 *     $photo = make('photo', ['title' => 'Roses', 'text' => '<p>Red</p>'], ada());
 *     $html = (string) Thing::embedded($photo);
 *     [str_contains($html, 'Roses'), str_contains($html, 'Ada'), str_contains($html, '<form'), str_contains($html, 'href="' . $photo->url())]  →  [true, true, false, true]
 */
return function (Thing $thing): Html {
    $author = $thing->author();
    $locked = $thing->word()->can('closed') ? $thing->word()->closed($thing, Person::current()) : null;
    return Html::article(['class' => 'card thing embedded', 'data-thing' => $thing->id],
        $thing->kind === 'person' ? null : Html::div(['class' => 'by'], Thing::avatar($author), Html::div(['class' => 'grow'], Html::div(Html::a($author->title, ['href' => $author->url(), 'class' => 'name'])), Html::div(['class' => 'muted'], Html::a(['href' => $thing->url()], Html::time(['datetime' => Time::iso($thing->published ?: $thing->created)], Time::date($thing->published ?: $thing->created, t('j F Y'))))))),
        $thing->title === '' ? null : Html::h1(['class' => 'title'], Html::a($thing->title, ['href' => $thing->url()])),
        $locked ? Html::p(['class' => 'note'], Icon::show('lock'), (string) $locked) : [$thing->contents('head'), $thing->summary === '' ? null : Html::p($thing->summary, ['class' => 'summary']), $thing->contents($thing->kind === 'person' ? 'about' : 'body'), $thing->contents('facts')],
        Html::p(['class' => 'row embedded-foot'], Html::a(['href' => $thing->url(), 'class' => 'button small-button'], Icon::show('external-link'), t('Open')), $thing->reactions ? Html::span(['class' => 'muted'], Text::count($thing->reactions, 'One reaction', '{n} reactions')) : null, $thing->replies ? Html::span(['class' => 'muted'], Text::count($thing->replies, 'One comment', '{n} comments')) : null,
            Html::a(['href' => '/', 'class' => 'muted end'], (string) Setting::get('name'))));
};
