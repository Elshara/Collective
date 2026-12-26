<?php
namespace Collective;

/**
 * Lists the answers of a poll for readers elsewhere, with a way to vote.
 *
 *     $poll = make('poll', ['title' => 'Colour?', 'options' => ['Red', 'Blue']]); Link::add(ben()->id, 'voted', $poll->id, '2');
 *     str_contains($poll->abroad(), '<li>Blue: 1 vote</li>')  →  true
 */
return function (Thing $poll): Html {
    $votes = $poll->votes();
    return Html::join([Html::ol(array_map(static fn ($option, $n) => Html::li($option, $votes[$n + 1] ? ': ' . Text::count($votes[$n + 1], '1 vote', '{n} votes') : null), array_values((array) $poll->options), array_keys(array_values((array) $poll->options)))),
        ! $poll->ends || $poll->ends > time() ? Html::p(Html::a(t('Vote'), ['href' => $poll->url()])) : null]);
};
