<?php
namespace Collective;

/**
 * Returns how a question is now, so that what has been chosen from its answers is not lost when one of them is written differently.
 *
 *     Actions::get('shape_question')->before([], ['kind' => 'photo'])  →  []
 *     Actions::get('shape_question')->before([], ['kind' => 'photo', 'question' => 'spot'])  →  []
 */
return function (array $ideas, array $values = []): array {
    return array_intersect_key((array) Actions::get('shape_question')->row($values)[2], ['options' => 1]);
};
