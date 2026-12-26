<?php
namespace Collective;

/**
 * Says in one line what matters about an idea in a list, besides its title: who has written it and when, how much is in it,
 * how many have answered. Of something that is to be done it says who does it and until when.
 *
 *     $post = make('post', ['title' => 'Roses', 'published' => 3600, 'active' => 3600], ada());
 *     (string) $post->brief()  →  'Ada · ' . Time::show(3600)
 *     make('post', ['place' => $folder = make('folder')->id]);
 *     str_ends_with(Idea::get($folder)->brief(), ' · 1 post')  →  true
 *     (string) ada()->brief()  →  '@ada'
 *     str_starts_with(make('song', ['artist' => 'The Ponds'], ada())->brief(), 'The Ponds · Ada · ')  →  true
 *     $step = make('step', ['title' => 'Dig', 'helpers' => [ben()->id], 'ends' => 3600], ada());
 *     [str_starts_with(Text::plain($step->brief()), 'Ben · by 1 January 1970'), str_ends_with($step->brief(), '<span class="late">late</span>')]  →  [true, true]
 *     $step->done = 7200;
 *     str_contains($step->brief(), 'late')  →  false
 *     make('step', ['place' => make('project', ['title' => 'Pond'])->id])->brief()->isEmpty()  →  false
 */
return function (Idea $idea): Html {
    if ($idea->kind === 'person') { return Html::join(["@$idea->name"]); }
    if ($idea->kind === 'space') { return Html::join([$idea->summary ?: Text::count($idea->members, 'One member', '{n} members')]); }
    $tick = Kind::tick($idea->word());
    $isDone = $idea->isDone();
    $isLate = ! $isDone && $idea->ends && $idea->ends < time();
    $many = $idea->word()->attaches ? $idea->amount() : '';
    // Away from the page of its project, a step says to what it belongs
    $holder = $idea->word()->places && $idea->place && Page::current()?->idea?->id !== $idea->place ? Idea::get($idea->place) : null;
    return Html::join([$holder && Person::current()->sees($holder) ? $holder->headline(60) : null, $idea->facts(),
        ...($tick?->tick === true ? [$isLate ? Html::span(t('late'), ['class' => 'late']) : null] : [$idea->author()->title, Time::show($idea->active ?: $idea->published ?: $idea->created)]),
        $many !== '' ? $many : null, $idea->replies ? Actions::get('reply')->called('count', ['n' => $idea->replies], $idea) : null], ' · ');
};
