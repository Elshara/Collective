<?php
namespace Collective;

/**
 * Shows the answers: as buttons for whoever can still vote, with the results for everybody else.
 *
 *     $poll = make('poll', ['title' => 'Colour?', 'options' => ['Red', 'Blue']], ada()); Person::current(ben());
 *     str_contains($poll->word()->inside($poll), '<button name="choice" value="1"')  →  true
 *     Link::add(ben()->id, 'voted', $poll->id, '2');
 *     str_contains($poll->word()->inside($poll), '<b>100 %</b>')  →  true
 *     $poll = make('poll', ['options' => ['Red', 'Blue'], 'many' => true]);
 *     str_contains($poll->word()->inside($poll), '<input type="checkbox" name="choice[]" value="2">')  →  true
 */
return function (Idea $poll, bool $isWhole = false): Html {
    $person = Person::current();
    $options = array_values((array) $poll->options);
    $mine = $person->id ? array_filter(array_map('intval', explode(',', (string) Link::value($person->id, 'voted', $poll->id)))) : [];
    $votes = $poll->votes();
    $voters = array_sum(Link::count($poll->id, 'voted'));
    $isOpen = ! $poll->ends || $poll->ends > time();
    $mayVote = $isOpen && (Action::fits(Actions::get('vote'), $poll) || Action::begins(Actions::get('vote'), $poll));
    $results = Html::ol(['class' => 'bars'], array_map(static function ($option, $n) use ($votes, $voters, $mine) {
        $part = $voters ? (int) round(100 * $votes[$n + 1] / $voters) : 0;
        $isMine = in_array($n + 1, $mine, true);
        return Html::li(['class' => $isMine ? 'bar mine' : 'bar', 'style' => "--part:$part%"], Html::span($option, $isMine ? [' ', Icon::show('circle-check'), Html::span(t('Your answer'), ['class' => 'only-heard'])] : null), Html::b(t('{n} %', ['n' => $part])), Html::span(Text::count($votes[$n + 1], 'One vote', '{n} votes'), ['class' => 'only-heard']));
    }, $options, array_keys($options)));
    $about = Html::p(['class' => 'muted small'], Text::count($voters, 'One person has voted', '{n} people have voted'), $poll->ends ? ' · ' . ($isOpen ? t('open until {date}', ['date' => Time::date($poll->ends, t('j F Y, H:i'))]) : t('ended on {date}', ['date' => Time::date($poll->ends, t('j F Y'))])) : null,
        $mine && $mayVote ? [' · ', Html::a(t('Change my vote'), ['href' => "/do/vote?about=$poll->id", 'data-does' => 'ask', 'rel' => 'nofollow', 'aria-label' => $poll->label(t('Change my vote'))])] : null);
    if (! $mayVote || $mine) { return Html::join([$results, $about]); }
    if ($isWhole) { Wizard::$isAsking = true; } // this is what the page asks
    $other = $poll->own ? Html::div(['class' => 'poll-other row'], Html::input(['type' => 'text', 'name' => 'other', 'maxlength' => 200, 'aria-label' => t('Another answer'), 'placeholder' => t('Another answer')]), $poll->many ? null : Html::button(t('Choose this'), ['class' => 'small-button'])) : null;
    $form = Html::form(['method' => 'post', 'action' => '/do/vote', 'data-does' => 'act', 'class' => 'poll'], Html::input(['type' => 'hidden', 'name' => 'about', 'value' => $poll->id]),
        array_map(static fn ($option, $n) => $poll->many ? Html::label(['class' => 'poll-answer'], Html::input(['type' => 'checkbox', 'name' => 'choice[]', 'value' => $n + 1]), Html::span($option)) : Html::button($option, ['name' => 'choice', 'value' => $n + 1, 'class' => 'poll-answer']), $options, array_keys($options)),
        $other, $poll->many ? Html::button(t('Vote'), ['class' => 'main-button small-button']) : null);
    return Html::join([$form, $voters ? Html::details(['class' => 'more'], Html::summary(t('Show the results')), $results) : null, $about]);
};
