<?php
namespace Collective;

/**
 * Shows who has made something, when, where, and who can see it.
 *
 *     $post = make('post', [], ada());
 *     $html = (string) Thing::by($post);
 *     [str_contains($html, '>Ada</a>'), str_contains($html, $post->url()), str_contains($html, '<time ')]  →  [true, true, true]
 */
return function (Thing $thing, bool $hasMenu = true): Html {
    $author = $thing->author();
    $place = $thing->place ? Thing::get($thing->place) : null;
    $audience = ['members' => ['users', 'Members can see it'], 'followers' => ['user-check', 'Followers can see it'], 'friends' => ['heart', 'Friends can see it'], 'place' => ['lock', 'Only the space can see it'], 'people' => ['at-sign', 'Only chosen people can see it'], 'buyers' => ['shopping-bag', 'For people who have paid'], 'me' => ['lock', 'Only you can see it']][$thing->audience] ?? null;
    $time = $thing->published ?: $thing->created;
    return Html::div(['class' => 'by'], Thing::avatar($author), Html::div(['class' => 'grow'],
        Html::div(Html::a($author->title, ['href' => $author->id ? $author->url() : null, 'class' => 'name']), $author->verified ? [' ', Html::span(['class' => 'verified'], Icon::show('badge-check', t('Verified')))] : null,
            $place && $place->id !== $author->id && Page::current()?->thing?->id !== $place->id ? [Html::span(' › ', ['class' => 'muted', 'aria-hidden' => 'true']), Html::a($place->headline(60), ['href' => $place->url(), 'class' => 'name'])] : null),
        Html::div(['class' => 'muted'], Html::a(['href' => $thing->url()], Time::show($time)), $thing->edited ? [' · ', Html::span(t('edited'), ['title' => Time::date((int) $thing->edited)])] : null, $thing->pinned ? [' · ', Icon::show('pin'), ' ', t('Pinned')] : null,
            $audience ? [' · ', Icon::show($audience[0], t($audience[1]))] : null, $thing->state === 'public' ? null : [' · ', Html::b(View::nameOf('state', $thing->state) . ($thing->state === 'scheduled' ? ': ' . Time::date($thing->published) : ''))])),
        $hasMenu ? Thing::menu($thing) : null);
};
