<?php
namespace Collective;

/**
 * Shows what only this kind of idea has: the answers of a poll, the guests of an event, the pictures of an album. A script
 * replaces it after an action.
 *
 *     $poll = make('poll', ['options' => ['Red', 'Blue']]);
 *     str_starts_with(Idea::inside($poll), "<div class=\"inside\" data-inside=\"$poll->id\">")  →  true
 *     Idea::inside(make('post'))->isEmpty()  →  true
 */
return function (Idea $idea, bool $isWhole = false): Html {
    if (! $idea->word()->can('inside')) { return Html::raw(''); }
    $html = $idea->word()->inside($idea, $isWhole);
    return $html->isEmpty() ? $html : Html::div(['class' => 'inside', 'data-inside' => $idea->id], $html);
};
