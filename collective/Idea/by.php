<?php
namespace Collective;

/**
 * Shows who has posted an idea, what it is, where, when, and for whom. An idea without a title has its heading here: the
 * name of the author, and for people who listen, the first words.
 *
 *     $post = make('post', ['text' => 'Hello', 'title' => ''], ada());
 *     str_contains($post->by(), 'Ada')  →  true
 *     str_contains($post->by(true, 2), '<h2')  →  true
 *
 * The time leads to the page of the idea, unless its title does so already.
 *
 *     [str_contains($post->by(), $post->url()), str_contains(make('album', ['title' => 'Summer'])->by(false), 'href="/albums')]  →  [true, false]
 */
return function (Idea $idea, bool $hasMenu = true, int $level = 0): Html {
    $author = $idea->author();
    $place = $idea->place ? Idea::get($idea->place) : null;
    $audience = ['members' => ['users', 'Members can see it'], 'followers' => ['user-check', 'Followers can see it'], 'friends' => ['heart', 'Friends can see it'], 'place' => ['lock', 'Only the space can see it'], 'people' => ['at-sign', 'Only chosen people can see it'], 'buyers' => ['shopping-bag', 'For people who have paid'], 'me' => ['lock', 'Only you can see it']][$idea->audience] ?? null;
    $time = $idea->published ?: $idea->created;
    $name = [Html::a($author->title, ['href' => $author->id ? $author->url() : null, 'class' => 'name']), $author->verified ? [' ', Html::span(['class' => 'verified'], Icon::show('badge-check', t('Verified')))] : null];
    $hasTitle = $idea->title !== '';
    if ($level && ! $hasTitle) { $heading = $level === 1 ? 'h1' : 'h2'; $name = Html::$heading(['class' => 'by-name'], $name, Html::span(': ' . $idea->headline(70), ['class' => 'only-heard'])); }
    return Html::div(['class' => 'by'], Idea::avatar($author), Html::div(['class' => 'grow'],
        Html::div($name, $place && $place->id !== $author->id && Page::current()?->idea?->id !== $place->id ? [Html::span(' › ', ['class' => 'muted', 'aria-hidden' => 'true']), Html::a($place->headline(60), ['href' => $place->url(), 'class' => 'name'])] : null),
        Html::div(['class' => 'muted'], $idea->kind === 'post' ? null : [$idea->word()->called('One'), ' · '], $hasTitle || $level === 1 ? Time::show($time) : Html::a(['href' => $idea->url(), 'rel' => 'bookmark', 'aria-label' => $idea->label(Time::ago($time))], Time::show($time)),
            $idea->edited ? [' · ', Html::span(t('edited'), ['title' => Time::date((int) $idea->edited)])] : null, $idea->pinned ? [' · ', Icon::show('pin'), ' ', t('Pinned')] : null,
            $audience ? [' · ', Icon::show($audience[0], t($audience[1]))] : null, $idea->state === 'public' ? null : [' · ', Html::b(View::nameOf('state', $idea->state) . ($idea->state === 'scheduled' ? ': ' . Time::date($idea->published) : ''))])),
        $hasMenu ? Idea::menu($idea) : null);
};
