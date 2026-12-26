<?php
namespace Collective;

/**
 * Shows who has made something, when, where, and who can see it.
 *
 *     $post = make('post', [], ada());
 *     $html = (string) Idea::by($post);
 *     [str_contains($html, '>Ada</a>'), str_contains($html, $post->url()), str_contains($html, '<time ')]  →  [true, true, true]
 */
return function (Idea $idea, bool $hasMenu = true): Html {
    $author = $idea->author();
    $place = $idea->place ? Idea::get($idea->place) : null;
    $audience = ['members' => ['users', 'Members can see it'], 'followers' => ['user-check', 'Followers can see it'], 'friends' => ['heart', 'Friends can see it'], 'place' => ['lock', 'Only the space can see it'], 'people' => ['at-sign', 'Only chosen people can see it'], 'buyers' => ['shopping-bag', 'For people who have paid'], 'me' => ['lock', 'Only you can see it']][$idea->audience] ?? null;
    $time = $idea->published ?: $idea->created;
    return Html::div(['class' => 'by'], Idea::avatar($author), Html::div(['class' => 'grow'],
        Html::div(Html::a($author->title, ['href' => $author->id ? $author->url() : null, 'class' => 'name']), $author->verified ? [' ', Html::span(['class' => 'verified'], Icon::show('badge-check', t('Verified')))] : null,
            $place && $place->id !== $author->id && Page::current()?->idea?->id !== $place->id ? [Html::span(' › ', ['class' => 'muted', 'aria-hidden' => 'true']), Html::a($place->headline(60), ['href' => $place->url(), 'class' => 'name'])] : null),
        Html::div(['class' => 'muted'], Html::a(['href' => $idea->url()], Time::show($time)), $idea->edited ? [' · ', Html::span(t('edited'), ['title' => Time::date((int) $idea->edited)])] : null, $idea->pinned ? [' · ', Icon::show('pin'), ' ', t('Pinned')] : null,
            $audience ? [' · ', Icon::show($audience[0], t($audience[1]))] : null, $idea->state === 'public' ? null : [' · ', Html::b(View::nameOf('state', $idea->state) . ($idea->state === 'scheduled' ? ': ' . Time::date($idea->published) : ''))])),
        $hasMenu ? Idea::menu($idea) : null);
};
