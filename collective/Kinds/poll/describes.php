<?php
namespace Collective;

/**
 * Adds the answers for search engines.
 *
 *     Thing::described(make('poll', ['options' => ['Red', 'Blue']]))['suggestedAnswer'][1]['text']  →  'Blue'
 */
return function (Thing $poll, \Closure $full): array {
    $votes = $poll->votes();
    return ['answerCount' => count($votes), 'suggestedAnswer' => array_map(static fn ($option, $n) => ['@type' => 'Answer', 'text' => $option, 'upvoteCount' => $votes[$n + 1]], array_values((array) $poll->options), array_keys(array_values((array) $poll->options)))];
};
