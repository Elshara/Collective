<?php
namespace Collective;

/**
 * Returns the steps of a guide, and whether each has been done: name => [title, about, icon, address, isDone].
 *
 *     $steps = Guide::steps(Guides::get('start'));
 *     [$steps['post']['isDone'], $steps['invite']['title']]  →  [false, 'Invite somebody']
 *     make('post', [], ada()); ben();
 *     $steps = Guide::steps(Guides::get('start'));
 *     [$steps['post']['isDone'], $steps['invite']['isDone']]  →  [true, true]
 */
return function (Word $guide): array {
    return array_map(static fn ($step) => ['isDone' => ($step['isDone'])(), 'title' => t($step['title']), 'about' => t($step['about'] ?? '')] + $step, $guide->steps);
};
