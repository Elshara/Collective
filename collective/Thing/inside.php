<?php
namespace Collective;

/**
 * Shows what only this kind of thing has: the answers of a poll, the guests of an event, the pictures of an album. A script
 * replaces it after an action.
 *
 *     $poll = make('poll', ['options' => ['Red', 'Blue']]);
 *     str_starts_with(Thing::inside($poll), "<div class=\"inside\" data-inside=\"$poll->id\">")  →  true
 *     Thing::inside(make('post'))->isEmpty()  →  true
 */
return function (Thing $thing, bool $isWhole = false): Html {
    if (! $thing->word()->can('inside')) { return Html::raw(''); }
    $html = $thing->word()->inside($thing, $isWhole);
    return $html->isEmpty() ? $html : Html::div(['class' => 'inside', 'data-inside' => $thing->id], $html);
};
